<?php

declare(strict_types=1);

namespace App\Tenant\UI\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class BrandingRequest
{
    public function __construct(
        #[Assert\NotBlank]
        public string $preset = '',
        #[Assert\Regex('/^#[0-9a-fA-F]{6}$/', message: 'validation.colour.hex')]
        public ?string $accentColour = null,
    ) {
    }
}
