<?php

declare(strict_types=1);

namespace App\Tests\Unit\Tenant\Branding;

use App\Tenant\Domain\Branding\ThemePreset;
use PHPUnit\Framework\TestCase;

final class ThemePresetTest extends TestCase
{
    public function testMatchesThePresetsOfTheDesignTokens(): void
    {
        /** @var array{preset: array<string, mixed>} $tokens */
        $tokens = json_decode((string) file_get_contents(\dirname(__DIR__, 4).'/frontend/src/styles/tokens/tokens.json'), true, flags: \JSON_THROW_ON_ERROR);
        $presets = array_values(array_filter(array_keys($tokens['preset']), static fn (string $key): bool => !str_starts_with($key, '$')));

        self::assertSame($presets, array_map(static fn (ThemePreset $preset): string => $preset->value, ThemePreset::cases()));
    }
}
