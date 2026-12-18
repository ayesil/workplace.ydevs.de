<?php

declare(strict_types=1);

namespace App\Shared\Domain\Event;

use DateTimeImmutable;
use UnexpectedValueException;

/**
 * Typed access to an event payload read back from the outbox.
 */
final class Payload
{
    /**
     * @param array<string, mixed> $payload
     */
    public static function string(array $payload, string $key): string
    {
        $value = $payload[$key] ?? null;
        if (!\is_string($value)) {
            throw new UnexpectedValueException(\sprintf('Event payload field "%s" must be a string.', $key));
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function dateTime(array $payload, string $key): DateTimeImmutable
    {
        $value = DateTimeImmutable::createFromFormat(\DATE_ATOM, self::string($payload, $key));
        if (false === $value) {
            throw new UnexpectedValueException(\sprintf('Event payload field "%s" must be an ATOM date.', $key));
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function int(array $payload, string $key): int
    {
        $value = $payload[$key] ?? null;
        if (!\is_int($value)) {
            throw new UnexpectedValueException(\sprintf('Event payload field "%s" must be an integer.', $key));
        }

        return $value;
    }
}
