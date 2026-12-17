<?php

declare(strict_types=1);

namespace App\Audit\Domain;

use UnexpectedValueException;

/** Typed access to a raw database row; a wrong type means a damaged row. */
final class AuditRow
{
    /**
     * @param array<string, mixed> $row
     */
    public static function int(array $row, string $key): int
    {
        $value = $row[$key] ?? null;
        if (\is_int($value)) {
            return $value;
        }

        if (\is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }

        throw new UnexpectedValueException(\sprintf('Audit column "%s" is not an integer.', $key));
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function string(array $row, string $key): string
    {
        $value = $row[$key] ?? null;
        if (!\is_string($value)) {
            throw new UnexpectedValueException(\sprintf('Audit column "%s" is not a string.', $key));
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function nullableString(array $row, string $key): ?string
    {
        return null === ($row[$key] ?? null) ? null : self::string($row, $key);
    }
}
