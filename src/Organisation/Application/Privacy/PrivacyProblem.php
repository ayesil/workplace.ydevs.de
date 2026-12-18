<?php

declare(strict_types=1);

namespace App\Organisation\Application\Privacy;

use App\Shared\Application\Problem\ProblemAware;
use RuntimeException;

final class PrivacyProblem extends RuntimeException implements ProblemAware
{
    private function __construct(private readonly int $status, private readonly string $slug, string $title)
    {
        parent::__construct($title);
    }

    public static function needsDeactivation(): self
    {
        return new self(409, 'erasure-needs-deactivation', 'Deactivate the person before erasing the data');
    }

    public static function confirmationMismatch(): self
    {
        return new self(422, 'erasure-confirmation-mismatch', 'Type the name of the person exactly to confirm');
    }

    public static function ownMembership(): self
    {
        return new self(422, 'cannot-erase-self', 'You cannot erase your own data here');
    }

    public static function exportNotReady(): self
    {
        return new self(409, 'export-not-ready', 'The export is not ready yet');
    }

    public static function exportGone(): self
    {
        return new self(410, 'export-gone', 'The export was downloaded already or has expired');
    }

    public function problemStatus(): int
    {
        return $this->status;
    }

    public function problemSlug(): string
    {
        return $this->slug;
    }

    public function problemTitle(): string
    {
        return $this->getMessage();
    }
}
