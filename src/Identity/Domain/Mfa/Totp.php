<?php

declare(strict_types=1);

namespace App\Identity\Domain\Mfa;

use SensitiveParameter;

/**
 * Time-based one-time passwords (RFC 6238, HMAC-SHA1, 30-second steps), the
 * variant every common authenticator app supports.
 */
final class Totp
{
    public const int PERIOD = 30;

    public const int DIGITS = 6;

    /** Accepted clock drift in steps before and after the current one (S01-B20). */
    public const int WINDOW = 1;

    public static function step(int $timestamp): int
    {
        return intdiv($timestamp, self::PERIOD);
    }

    public static function code(#[SensitiveParameter] string $secret, int $step, int $digits = self::DIGITS): string
    {
        $hmac = hash_hmac('sha1', pack('J', $step), $secret, true);
        $offset = \ord($hmac[19]) & 0x0F;
        $value = ((\ord($hmac[$offset]) & 0x7F) << 24)
            | (\ord($hmac[$offset + 1]) << 16)
            | (\ord($hmac[$offset + 2]) << 8)
            | \ord($hmac[$offset + 3]);

        return str_pad((string) ($value % (10 ** $digits)), $digits, '0', \STR_PAD_LEFT);
    }

    /**
     * Returns the matching step, or null. A step at or before $lastUsedStep
     * is rejected, so a code cannot be used twice.
     */
    public static function verify(#[SensitiveParameter] string $secret, string $code, int $timestamp, ?int $lastUsedStep): ?int
    {
        if (1 !== preg_match('/^\d{'.self::DIGITS.'}$/', $code)) {
            return null;
        }

        $current = self::step($timestamp);
        $matched = null;
        for ($step = $current - self::WINDOW; $step <= $current + self::WINDOW; ++$step) {
            // Check every step so that the time does not depend on which one matches.
            if (hash_equals(self::code($secret, $step), $code) && null === $matched) {
                $matched = $step;
            }
        }

        if (null === $matched || (null !== $lastUsedStep && $matched <= $lastUsedStep)) {
            return null;
        }

        return $matched;
    }

    public static function provisioningUri(string $issuer, string $account, #[SensitiveParameter] string $secret): string
    {
        return \sprintf(
            'otpauth://totp/%s:%s?%s',
            rawurlencode($issuer),
            rawurlencode($account),
            http_build_query(['secret' => Base32::encode($secret), 'issuer' => $issuer, 'algorithm' => 'SHA1', 'digits' => self::DIGITS, 'period' => self::PERIOD], '', '&', \PHP_QUERY_RFC3986),
        );
    }
}
