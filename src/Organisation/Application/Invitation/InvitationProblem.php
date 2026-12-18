<?php

declare(strict_types=1);

namespace App\Organisation\Application\Invitation;

use App\Shared\Application\Problem\ProblemAware;
use RuntimeException;

final class InvitationProblem extends RuntimeException implements ProblemAware
{
    private function __construct(private readonly int $status, private readonly string $slug, string $title)
    {
        parent::__construct($title);
    }

    public static function emailRequired(): self
    {
        return new self(422, 'invitation-email-required', 'An e-mail invitation needs an e-mail address');
    }

    public static function pendingForEmail(): self
    {
        return new self(409, 'invitation-pending', 'This address has an open invitation already; send it again instead');
    }

    public static function closed(): self
    {
        return new self(409, 'invitation-closed', 'The invitation was accepted, revoked or has expired');
    }

    public static function tooManyCards(): self
    {
        return new self(422, 'too-many-cards', 'At most 200 cards per print');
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
