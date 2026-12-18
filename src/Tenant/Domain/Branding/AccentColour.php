<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Branding;

use InvalidArgumentException;

/**
 * A tenant accent colour (S02-B02). The colour itself is the light-theme
 * accent; the dark-theme accent keeps hue and chroma at a fixed lightness.
 * A colour is accepted when white text on it reaches 4.5:1 and the derived
 * dark accent reaches 3:1 against the dark background and 4.5:1 with dark
 * text on it. The frontend runs the same algorithm
 * (frontend/src/lib/theme/accent.ts); tests/Fixtures/Branding/accent-colours.json
 * keeps both in line (S02-T09).
 */
final readonly class AccentColour
{
    public const string WHITE = '#FFFFFF';

    public const string LIGHT_BACKGROUND = '#F9FBFF';

    public const string DARK_BACKGROUND = '#0C0F11';

    public const string DARK_ON_ACCENT = '#07090C';

    public const float DARK_LIGHTNESS = 0.74;

    public const float DARK_MAX_CHROMA = 0.15;

    private function __construct(public string $hex)
    {
    }

    public static function fromHex(string $hex): self
    {
        if (1 !== preg_match('/^#[0-9a-fA-F]{6}$/', $hex)) {
            throw new InvalidArgumentException('An accent colour must look like #1A2B3C.');
        }

        return new self(strtoupper($hex));
    }

    public function isAccessible(): bool
    {
        $dark = $this->darkVariant();

        return self::contrast(self::WHITE, $this->hex) >= 4.5
            && self::contrast($this->hex, self::LIGHT_BACKGROUND) >= 3.0
            && self::contrast($dark, self::DARK_BACKGROUND) >= 3.0
            && self::contrast(self::DARK_ON_ACCENT, $dark) >= 4.5;
    }

    /** The nearest accessible colour of the same hue: darker in steps of 0.01 lightness. */
    public function suggestion(): self
    {
        [$lightness, $chroma, $hue] = self::toOklch($this->hex);
        for ($step = $lightness; $step >= 0.2; $step -= 0.01) {
            $candidate = new self(self::fromOklch($step, $chroma, $hue));
            if ($candidate->isAccessible()) {
                return $candidate;
            }
        }

        return new self(self::fromOklch(0.4, $chroma, $hue));
    }

    public function darkVariant(): string
    {
        [, $chroma, $hue] = self::toOklch($this->hex);

        return self::fromOklch(self::DARK_LIGHTNESS, min($chroma, self::DARK_MAX_CHROMA), $hue);
    }

    public static function contrast(string $first, string $second): float
    {
        $a = self::luminance($first);
        $b = self::luminance($second);

        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    private static function luminance(string $hex): float
    {
        [$red, $green, $blue] = array_map(self::linear(...), self::channels($hex));

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }

    /**
     * @return array{float, float, float}
     */
    private static function channels(string $hex): array
    {
        return [hexdec(substr($hex, 1, 2)) / 255, hexdec(substr($hex, 3, 2)) / 255, hexdec(substr($hex, 5, 2)) / 255];
    }

    private static function linear(float $value): float
    {
        return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    }

    private static function encode(float $value): float
    {
        $value = max(0.0, min(1.0, $value));

        return $value <= 0.0031308 ? 12.92 * $value : 1.055 * $value ** (1 / 2.4) - 0.055;
    }

    private static function cbrt(float $value): float
    {
        return $value < 0 ? -((-$value) ** (1 / 3)) : $value ** (1 / 3);
    }

    /**
     * OKLCH from sRGB (Björn Ottosson's OKLab).
     *
     * @return array{float, float, float}
     */
    public static function toOklch(string $hex): array
    {
        [$red, $green, $blue] = array_map(self::linear(...), self::channels($hex));
        $l = self::cbrt(0.4122214708 * $red + 0.5363325363 * $green + 0.0514459929 * $blue);
        $m = self::cbrt(0.2119034982 * $red + 0.6806995451 * $green + 0.1073969566 * $blue);
        $s = self::cbrt(0.0883024619 * $red + 0.2817188376 * $green + 0.6299787005 * $blue);
        $lightness = 0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s;
        $a = 1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s;
        $b = 0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s;
        $hue = rad2deg(atan2($b, $a));

        return [$lightness, sqrt($a * $a + $b * $b), $hue < 0 ? $hue + 360 : $hue];
    }

    public static function fromOklch(float $lightness, float $chroma, float $hue): string
    {
        $a = $chroma * cos(deg2rad($hue));
        $b = $chroma * sin(deg2rad($hue));
        $l = ($lightness + 0.3963377774 * $a + 0.2158037573 * $b) ** 3;
        $m = ($lightness - 0.1055613458 * $a - 0.0638541728 * $b) ** 3;
        $s = ($lightness - 0.0894841775 * $a - 1.2914855480 * $b) ** 3;
        $rgb = [
            4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
            -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
            -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
        ];

        return '#'.implode('', array_map(static fn (float $value): string => \sprintf('%02X', (int) round(self::encode($value) * 255)), $rgb));
    }
}
