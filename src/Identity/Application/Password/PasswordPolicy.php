<?php

declare(strict_types=1);

namespace App\Identity\Application\Password;

use SensitiveParameter;

/**
 * 12 to 128 characters, no composition rules (NIST SP 800-63B), plus the
 * optional breached-password check (S01-B18).
 */
final readonly class PasswordPolicy
{
    public const int MIN_LENGTH = 12;

    public const int MAX_LENGTH = 128;

    public function __construct(private BreachedPasswordChecker $breaches)
    {
    }

    /**
     * @return list<PasswordViolation>
     */
    public function violations(#[SensitiveParameter] string $plainPassword, bool $checkBreaches): array
    {
        $length = mb_strlen($plainPassword);
        if ($length < self::MIN_LENGTH) {
            return [PasswordViolation::TooShort];
        }

        if ($length > self::MAX_LENGTH) {
            return [PasswordViolation::TooLong];
        }

        if ($checkBreaches && true === $this->breaches->isBreached($plainPassword)) {
            return [PasswordViolation::Breached];
        }

        return [];
    }
}
