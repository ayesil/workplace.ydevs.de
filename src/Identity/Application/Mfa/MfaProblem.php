<?php

declare(strict_types=1);

namespace App\Identity\Application\Mfa;

use App\Shared\Application\Problem\ProblemAware;
use RuntimeException;

final class MfaProblem extends RuntimeException implements ProblemAware
{
    private function __construct(private readonly int $status, private readonly string $slug, string $title)
    {
        parent::__construct($title);
    }

    public static function alreadyEnabled(): self
    {
        return new self(409, 'mfa-already-enabled', 'MFA is already enabled');
    }

    public static function notEnabled(): self
    {
        return new self(409, 'mfa-not-enabled', 'MFA is not enabled');
    }

    public static function noPendingEnrolment(): self
    {
        return new self(409, 'mfa-no-pending-enrolment', 'No MFA enrolment to confirm');
    }

    public static function invalidCode(): self
    {
        return new self(422, 'mfa-invalid-code', 'The code is not valid');
    }

    public static function attemptsExceeded(): self
    {
        return new self(401, 'mfa-attempts-exceeded', 'Too many wrong codes; sign in again');
    }

    public static function invalidPassword(): self
    {
        return new self(401, 'invalid-credentials', 'Invalid credentials');
    }

    public static function reauthenticationRequired(): self
    {
        return new self(403, 'reauthentication-required', 'Confirm your password first');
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
