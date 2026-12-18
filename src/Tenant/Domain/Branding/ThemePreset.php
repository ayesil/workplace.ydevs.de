<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Branding;

/**
 * The theme presets of the design tokens (frontend tokens.json, S02-F25).
 * ThemePresetTest keeps both lists equal.
 */
enum ThemePreset: string
{
    case CalmTeal = 'calm-teal';
    case GraphiteIndigo = 'graphite-indigo';
    case WarmSage = 'warm-sage';
}
