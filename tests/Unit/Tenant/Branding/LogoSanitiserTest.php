<?php

declare(strict_types=1);

namespace App\Tests\Unit\Tenant\Branding;

use App\Tenant\Application\Branding\BrandingProblem;
use App\Tenant\Application\Branding\LogoSanitiser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** S02-B03, S02-S04: malicious SVGs are rejected or neutralised. */
final class LogoSanitiserTest extends TestCase
{
    public function testKeepsAPlainSvg(): void
    {
        $result = new LogoSanitiser()->sanitise('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><circle cx="5" cy="5" r="4" fill="url(#g)"/></svg>');

        self::assertSame('image/svg+xml', $result['mime']);
        self::assertStringContainsString('<circle', $result['content']);
        self::assertStringContainsString('url(#g)', $result['content']);
    }

    #[DataProvider('neutralised')]
    public function testRemovesActiveContent(string $svg, string $forbidden): void
    {
        $result = new LogoSanitiser()->sanitise($svg);

        self::assertStringNotContainsStringIgnoringCase($forbidden, $result['content']);
        self::assertStringStartsWith('<svg', $result['content']);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function neutralised(): iterable
    {
        $svg = static fn (string $body, string $attributes = ''): string => '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"'.$attributes.'>'.$body.'</svg>';

        yield 'script element' => [$svg('<script>alert(1)</script><rect width="1" height="1"/>'), 'script'];
        yield 'onload handler' => [$svg('<rect width="1" height="1"/>', ' onload="alert(1)"'), 'onload'];
        yield 'external href' => [$svg('<use href="https://evil.example/x.svg#a"/>'), 'evil.example'];
        yield 'xlink external' => [$svg('<use xlink:href="https://evil.example/x.svg#a"/>'), 'evil.example'];
        yield 'javascript url' => [$svg('<a href="javascript:alert(1)"><rect width="1" height="1"/></a>'), 'javascript'];
        yield 'foreignObject' => [$svg('<foreignObject><iframe src="https://evil.example"/></foreignObject>'), 'foreignObject'];
        yield 'style with url' => [$svg('<style>rect{fill:url(https://evil.example/x)}</style><rect style="fill:url(https://evil.example/y)" width="1" height="1"/>'), 'evil.example'];
        yield 'external image' => [$svg('<image href="https://evil.example/track.png" width="1" height="1"/>'), 'evil.example'];
        yield 'external fill' => [$svg('<rect fill="url(https://evil.example/p)" width="1" height="1"/>'), 'evil.example'];
    }

    public function testRejectsEntitiesAndDocumentTypes(): void
    {
        $this->expectException(BrandingProblem::class);
        new LogoSanitiser()->sanitise('<?xml version="1.0"?><!DOCTYPE svg [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><svg xmlns="http://www.w3.org/2000/svg"><text>&xxe;</text></svg>');
    }

    public function testRejectsOtherFileTypesAndLargeFiles(): void
    {
        try {
            new LogoSanitiser()->sanitise('GIF89a'.str_repeat("\0", 20));
            self::fail('GIF must be rejected.');
        } catch (BrandingProblem $problem) {
            self::assertSame('logo-invalid', $problem->problemSlug());
        }

        $this->expectExceptionObject(BrandingProblem::logoTooLarge());
        new LogoSanitiser()->sanitise(str_repeat('a', LogoSanitiser::MAX_BYTES + 1));
    }

    public function testChecksPngDimensions(): void
    {
        $image = imagecreatetruecolor(1100, 10);
        self::assertNotFalse($image);
        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();

        $this->expectExceptionObject(BrandingProblem::logoTooLarge());
        new LogoSanitiser()->sanitise($png);
    }
}
