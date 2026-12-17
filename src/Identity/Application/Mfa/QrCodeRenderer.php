<?php

declare(strict_types=1);

namespace App\Identity\Application\Mfa;

use SensitiveParameter;

interface QrCodeRenderer
{
    /** An SVG image as a `data:` URI. */
    public function svgDataUri(#[SensitiveParameter] string $content): string;
}
