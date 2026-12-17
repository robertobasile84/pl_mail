<?php

declare(strict_types=1);

namespace App\Twig;

use App\Entity\User\User;
use App\Service\Mail\ShownAsSent;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\RuntimeExtensionInterface;

final readonly class ShownAsSentRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private ShownAsSent $shownAsSent,
        private Security    $security,
    ) {}

    /** @return list<string> */
    public function entries(): array
    {
        $user = $this->security->getUser();

        return $user instanceof User ? $this->shownAsSent->entries($user) : [];
    }
}
