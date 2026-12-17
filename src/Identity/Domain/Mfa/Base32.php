<?php

declare(strict_types=1);

namespace App\Identity\Domain\Mfa;

use InvalidArgumentException;

/** RFC 4648 Base32 without padding, as authenticator apps expect it. */
final class Base32
{
    private const string ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function encode(string $binary): string
    {
        $encoded = '';
        $buffer = 0;
        $bits = 0;
        foreach (str_split($binary) as $byte) {
            $buffer = ($buffer << 8) | \ord($byte[0]);
            $bits += 8;
            while ($bits >= 5) {
                $bits -= 5;
                $encoded .= self::ALPHABET[($buffer >> $bits) & 31];
            }

            $buffer &= (1 << $bits) - 1;
        }

        if ($bits > 0) {
            $encoded .= self::ALPHABET[($buffer << (5 - $bits)) & 31];
        }

        return $encoded;
    }

    public static function decode(string $encoded): string
    {
        $encoded = strtoupper(str_replace([' ', '-', '='], '', $encoded));
        $binary = '';
        $buffer = 0;
        $bits = 0;
        foreach (str_split($encoded) as $character) {
            $value = strpos(self::ALPHABET, $character);
            if (false === $value) {
                throw new InvalidArgumentException('The value is not Base32.');
            }

            $buffer = ($buffer << 5) | $value;
            $bits += 5;
            if ($bits >= 8) {
                $bits -= 8;
                $binary .= \chr(($buffer >> $bits) & 255);
            }

            $buffer &= (1 << $bits) - 1;
        }

        return $binary;
    }
}
