<?php

declare(strict_types=1);

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** The "Shown as sent" list for its settings card; the reading half is ShownAsSentRuntime. */
final class ShownAsSentExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('shown_as_sent_entries', [ShownAsSentRuntime::class, 'entries']),
        ];
    }
}
