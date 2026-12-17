<?php

declare(strict_types=1);

namespace App\Tests\Service\Mail;

use App\Entity\User\User;
use App\Service\Mail\ShownAsSent;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * "Always show … as sent": the list in the settings bag, and which entry
 * covers a sender. The frame's half is tests/e2e/message-dark-reading.spec.ts.
 */
final class ShownAsSentTest extends TestCase
{
    private function service(): ShownAsSent
    {
        return new ShownAsSent($this->createStub(EntityManagerInterface::class));
    }

    public function testNothingIsShownAsSentToBeginWith(): void
    {
        self::assertNull($this->service()->entryMatching(new User(), 'news@example.com'));
    }

    public function testAnAddressCoversThatSenderAndNoOther(): void
    {
        $user = new User();
        self::assertTrue($this->service()->add($user, 'News@Example.COM'));

        self::assertSame('news@example.com', $this->service()->entryMatching($user, 'news@example.com'));
        self::assertNull($this->service()->entryMatching($user, 'other@example.com'));
    }

    public function testADomainCoversEveryoneThereButNotASubdomain(): void
    {
        $user = new User();
        self::assertTrue($this->service()->addDomain($user, 'news@example.com'));

        self::assertSame('*@example.com', $this->service()->entryMatching($user, 'anyone@example.com'));
        self::assertNull($this->service()->entryMatching($user, 'news@mail.example.com'));
    }

    public function testADomainEveryoneCanJoinIsNotOffered(): void
    {
        $user = new User();

        self::assertFalse($this->service()->addDomain($user, 'someone@gmail.com'));
        self::assertSame([], $user->shownAsSent);
    }

    public function testAPatternCoversTheAddressesItSpells(): void
    {
        $user = new User();
        $this->service()->add($user, 'news+*@example.com');

        self::assertSame('news+*@example.com', $this->service()->entryMatching($user, 'news+1234@example.com'));
        self::assertNull($this->service()->entryMatching($user, 'billing@example.com'));
    }

    public function testTheAddressWinsOverTheDomain(): void
    {
        $user = new User();
        $this->service()->add($user, '*@example.com');
        $this->service()->add($user, 'news@example.com');

        self::assertSame('news@example.com', $this->service()->entryMatching($user, 'news@example.com'));
    }

    public function testWhatIsNoEntryIsRefusedAndNothingIsStoredTwice(): void
    {
        $user = new User();

        self::assertFalse($this->service()->add($user, 'not an address'));
        self::assertFalse($this->service()->add($user, '*.example.com'));

        $this->service()->add($user, 'news@example.com');
        $this->service()->add($user, 'NEWS@example.com');

        self::assertSame(['news@example.com'], $user->shownAsSent);
    }

    public function testForgetRemovesTheEntryThatCoversTheSender(): void
    {
        $user = new User();
        $this->service()->add($user, '*@example.com');
        $this->service()->add($user, 'other@example.org');

        $this->service()->forget($user, 'news@example.com');

        self::assertSame(['other@example.org'], $user->shownAsSent);
    }

    public function testTheListReadsDomainsFirst(): void
    {
        $user = new User();
        $this->service()->add($user, 'b@example.org');
        $this->service()->add($user, '*@example.com');
        $this->service()->add($user, 'a@example.org');

        self::assertSame(['*@example.com', 'a@example.org', 'b@example.org'], $this->service()->entries($user));
    }

    public function testClearEmptiesTheList(): void
    {
        $user = new User();
        $this->service()->add($user, 'news@example.com');

        $this->service()->clear($user);

        self::assertSame([], $user->shownAsSent);
    }
}
