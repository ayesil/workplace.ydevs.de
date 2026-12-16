<?php

declare(strict_types=1);

namespace App\Identity\Domain\Session;

/**
 * A coarse browser and system label such as "Firefox on Windows", so that a
 * user can recognise a session without the full user-agent string being stored.
 */
final readonly class UserAgentFamily
{
    private const array BROWSERS = [
        'Edg/' => 'Edge',
        'OPR/' => 'Opera',
        'Firefox/' => 'Firefox',
        'Chrome/' => 'Chrome',
        'Safari/' => 'Safari',
    ];

    private const array SYSTEMS = [
        'iPhone' => 'iOS',
        'iPad' => 'iOS',
        'Android' => 'Android',
        'Windows' => 'Windows',
        'Mac OS X' => 'macOS',
        'Linux' => 'Linux',
    ];

    private function __construct(public string $value)
    {
    }

    public static function fromHeader(?string $userAgent): self
    {
        $userAgent ??= '';

        return new self(self::first(self::BROWSERS, $userAgent, 'Browser').' on '.self::first(self::SYSTEMS, $userAgent, 'unknown system'));
    }

    /**
     * @param array<string, string> $candidates
     */
    private static function first(array $candidates, string $userAgent, string $fallback): string
    {
        foreach ($candidates as $needle => $label) {
            if (str_contains($userAgent, $needle)) {
                return $label;
            }
        }

        return $fallback;
    }
}
