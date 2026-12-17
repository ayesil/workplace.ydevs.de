<?php

declare(strict_types=1);

namespace App\Audit\Domain;

/**
 * `hash = SHA-256(prev_hash ‖ canonical JSON)` (S01-B29). Canonical means
 * sorted keys, no escaped slashes or Unicode, so the same entry always gives
 * the same bytes.
 */
final class AuditHash
{
    public const string GENESIS = '0000000000000000000000000000000000000000000000000000000000000000';

    /**
     * @param array<string, mixed> $fields
     */
    public static function compute(string $previousHash, array $fields): string
    {
        return hash('sha256', $previousHash.self::canonicalJson($fields));
    }

    /**
     * @param array<array-key, mixed> $value
     */
    public static function canonicalJson(array $value): string
    {
        return json_encode(self::sortKeys($value), \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_PRESERVE_ZERO_FRACTION | \JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<array-key, mixed> $value
     *
     * @return array<array-key, mixed>
     */
    private static function sortKeys(array $value): array
    {
        if (!array_is_list($value)) {
            ksort($value, \SORT_STRING);
        }

        foreach ($value as $key => $item) {
            if (\is_array($item)) {
                $value[$key] = self::sortKeys($item);
            }
        }

        return $value;
    }
}
