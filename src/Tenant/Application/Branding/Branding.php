<?php

declare(strict_types=1);

namespace App\Tenant\Application\Branding;

use App\Tenant\Domain\Branding\AccentColour;
use App\Tenant\Domain\Branding\ThemePreset;

final readonly class Branding
{
    public function __construct(
        public ThemePreset $preset,
        public ?AccentColour $accentColour,
        public ?BrandingLogo $logo,
    ) {
    }

    /**
     * @return array{preset: string, accentColour: string|null, logoUrl: string|null}
     */
    public function toArray(string $logoPath): array
    {
        return [
            'preset' => $this->preset->value,
            'accentColour' => $this->accentColour?->hex,
            'logoUrl' => $this->logo instanceof BrandingLogo ? $logoPath.'?v='.$this->logo->version : null,
        ];
    }
}
