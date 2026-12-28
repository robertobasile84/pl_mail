<?php

declare(strict_types=1);

namespace App\Tests\Service\Appearance;

use App\Domain\Enum\Theme\BackgroundKind;
use App\Domain\Enum\Theme\BackgroundPreset;
use App\Entity\Embeddable\Appearance;
use App\Service\Appearance\AppearanceRenderer;
use App\Service\Appearance\BackgroundResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Asset\Package;
use Symfony\Component\Asset\Packages;
use Symfony\Component\Asset\VersionStrategy\EmptyVersionStrategy;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/** The main pane blurs a picture behind it, and spends nothing on blurring a colour. */
final class MainPaneBlurTest extends TestCase
{
    /** @return iterable<string, array{BackgroundKind, bool}> */
    public static function backgrounds(): iterable
    {
        yield 'theme' => [BackgroundKind::Theme, false];
        yield 'solid' => [BackgroundKind::Solid, false];
        yield 'preset picture' => [BackgroundKind::Preset, true];
        yield 'own picture' => [BackgroundKind::Custom, true];
    }

    #[DataProvider('backgrounds')]
    public function testOnlyAPictureIsBlurred(BackgroundKind $kind, bool $blurred): void
    {
        $appearance                   = new Appearance();
        $appearance->paneBlur         = 12;
        $appearance->backgroundKind   = $kind;
        $appearance->backgroundPreset = BackgroundPreset::cases()[0];
        $appearance->backgroundFile   = 'picture.jpg';

        $urls = self::createStub(UrlGeneratorInterface::class);
        $urls->method('generate')->willReturn('/picture.jpg');

        $renderer = new AppearanceRenderer(new BackgroundResolver(new Packages(new Package(new EmptyVersionStrategy())), $urls));
        $css      = explode(';', $renderer->cssVariables($appearance, 1));

        self::assertContains('--pane-blur:12px', $css);
        self::assertSame($blurred, in_array('--main-blur:var(--pane-blur)', $css, true));
    }
}
