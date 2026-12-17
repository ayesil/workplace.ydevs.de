<?php

declare(strict_types=1);

namespace App\Identity\Domain;

use InvalidArgumentException;
use Stringable;

/**
 * A normalised e-mail address (trimmed, lowercase). Used as a global login
 * identifier, so two spellings of the same address must compare equal.
 * Non-ASCII local parts are accepted; internationalised domains must be given
 * in Punycode (xn--…), because PHP's validator rejects Unicode domains.
 */
final readonly class EmailAddress implements Stringable
{
    public const int MAX_LENGTH = 254;

    private function __construct(public string $value)
    {
    }

    public static function fromString(string $value): self
    {
        $normalised = mb_strtolower(trim($value));
        if ('' === $normalised || mb_strlen($normalised) > self::MAX_LENGTH || false === filter_var($normalised, \FILTER_VALIDATE_EMAIL, \FILTER_FLAG_EMAIL_UNICODE)) {
            throw new InvalidArgumentException('The e-mail address is not valid.');
        }

        return new self($normalised);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
