<?php

declare(strict_types=1);

namespace App\Service\Mail;

use App\Domain\Helper\AddressHelper;
use App\Entity\Mail\TrustedImageSender;
use App\Entity\User\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * "Always show … as sent": the senders whose mail a dark reading pane leaves as
 * it was sent, on white, instead of adapting it (#230's per-message toggle,
 * remembered).
 *
 * The image allowlist's three forms and its matching, so the two lists read
 * alike: an address, a whole domain as `*@domain`, or a pattern with `*` before
 * the `@`. Exact address first, then the domain, then patterns.
 *
 * In the user's settings bag rather than a table of its own: this is a choice
 * about how mail looks, not a security decision, so a lost update between two
 * tabs costs a click, and it needs no migration.
 */
final readonly class ShownAsSent
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {}

    /**
     * Every entry, domains first, then by text.
     *
     * @return list<string>
     */
    public function entries(User $user): array
    {
        $entries = $user->shownAsSent;

        usort($entries, static fn (string $a, string $b): int => [!self::isDomain($a), $a] <=> [!self::isDomain($b), $b]);

        return $entries;
    }

    /** The entry that covers a sender, or null when none does. */
    public function entryMatching(User $user, ?string $address): ?string
    {
        $address = AddressHelper::email($address);
        $entries = $user->shownAsSent;

        if ('' === $address || [] === $entries) {
            return null;
        }

        if (true === in_array($address, $entries, true)) {
            return $address;
        }

        $domain = TrustedImageSender::domainEntryFor($address);

        if (null !== $domain && true === in_array($domain, $entries, true)) {
            return $domain;
        }

        foreach ($entries as $entry) {
            if (true === TrustedImageSender::isPatternEntry($entry) && true === TrustedImageSender::patternMatches($entry, $address)) {
                return $entry;
            }
        }

        return null;
    }

    /** Adds what someone typed or clicked; false when it is not an entry. */
    public function add(User $user, ?string $input): bool
    {
        $entry = TrustedImageSender::entryFor($input);

        if (null === $entry) {
            return false;
        }

        if (false === in_array($entry, $user->shownAsSent, true)) {
            $user->shownAsSent = [...$user->shownAsSent, $entry];
            $this->em->flush();
        }

        return true;
    }

    /**
     * The sender's whole domain. Refused where the domain is everyone
     * (gmail.com and the like), as the image bar refuses it.
     */
    public function addDomain(User $user, ?string $address): bool
    {
        $domain = MessageRenderer::trustableDomain($address);

        return null !== $domain && $this->add($user, TrustedImageSender::DOMAIN_PREFIX . $domain);
    }

    public function remove(User $user, string $entry): void
    {
        $entries = $user->shownAsSent;
        $kept    = array_values(array_filter($entries, static fn (string $kept): bool => $kept !== $entry));

        if (count($kept) !== count($entries)) {
            $user->shownAsSent = $kept;
            $this->em->flush();
        }
    }

    /** Removes whichever entry covers this sender, so its mail adapts again. */
    public function forget(User $user, ?string $address): void
    {
        $entry = $this->entryMatching($user, $address);

        if (null !== $entry) {
            $this->remove($user, $entry);
        }
    }

    public function clear(User $user): void
    {
        $user->shownAsSent = [];
        $this->em->flush();
    }

    public static function isDomain(string $entry): bool
    {
        return str_starts_with($entry, TrustedImageSender::DOMAIN_PREFIX);
    }
}
