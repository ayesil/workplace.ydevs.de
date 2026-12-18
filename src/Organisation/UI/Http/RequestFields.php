<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http;

use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\Request;

/** Which keys a JSON body contains: for PATCH, a missing key keeps the value and `null` clears it. */
final class RequestFields
{
    public static function has(Request $request, string $field): bool
    {
        try {
            $body = $request->toArray();
        } catch (JsonException) {
            return false;
        }

        return \array_key_exists($field, $body);
    }
}
