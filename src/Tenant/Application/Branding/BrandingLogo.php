<?php

declare(strict_types=1);

namespace App\Tenant\Application\Branding;

final readonly class BrandingLogo
{
    public function __construct(
        public string $mime,
        /** Content hash; part of the logo URL, so a new logo is never served from cache. */
        public string $version,
    ) {
    }
}
