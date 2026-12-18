<?php

declare(strict_types=1);

namespace App\Tenant\Application\Branding;

use App\Shared\Application\Problem\ProblemAware;
use App\Shared\Application\Problem\ProblemExtensions;
use App\Tenant\Domain\Branding\AccentColour;
use RuntimeException;

final class BrandingProblem extends RuntimeException implements ProblemAware, ProblemExtensions
{
    public const array SLUGS = ['accent-contrast-insufficient', 'unknown-preset', 'logo-invalid', 'logo-too-large'];

    private function __construct(private readonly string $slug, string $title, public readonly ?string $suggestion = null)
    {
        parent::__construct($title);
    }

    public static function contrast(AccentColour $suggestion): self
    {
        return new self('accent-contrast-insufficient', 'The accent colour does not reach the required contrast', $suggestion->hex);
    }

    public static function unknownPreset(): self
    {
        return new self('unknown-preset', 'The theme preset is not known');
    }

    public static function invalidLogo(): self
    {
        return new self('logo-invalid', 'The logo must be a PNG or SVG file without scripts or external references');
    }

    public static function logoTooLarge(): self
    {
        return new self('logo-too-large', 'The logo may have at most 200 KB and 1024 × 1024 pixels');
    }

    public function problemStatus(): int
    {
        return 422;
    }

    public function problemSlug(): string
    {
        return $this->slug;
    }

    public function problemExtensions(): array
    {
        return null === $this->suggestion ? [] : ['suggestion' => $this->suggestion];
    }

    public function problemTitle(): string
    {
        return $this->getMessage();
    }
}
