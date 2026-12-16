<?php

declare(strict_types=1);

namespace App\Identity\Application\Api;

use InvalidArgumentException;

/**
 * Session timeouts of a tenant (platform-kernel spec, security defaults).
 */
final readonly class SessionPolicy
{
    public const int DEFAULT_IDLE_MINUTES = 30;

    public const int DEFAULT_ABSOLUTE_MINUTES = 720;

    public const int MIN_MINUTES = 15;

    public const int MAX_MINUTES = 1440;

    public function __construct(
        public int $idleMinutes = self::DEFAULT_IDLE_MINUTES,
        public int $absoluteMinutes = self::DEFAULT_ABSOLUTE_MINUTES,
    ) {
        foreach ([$idleMinutes, $absoluteMinutes] as $minutes) {
            if ($minutes < self::MIN_MINUTES || $minutes > self::MAX_MINUTES) {
                throw new InvalidArgumentException(\sprintf('Session timeouts must be between %d and %d minutes.', self::MIN_MINUTES, self::MAX_MINUTES));
            }
        }

        if ($idleMinutes > $absoluteMinutes) {
            throw new InvalidArgumentException('The idle timeout cannot be longer than the absolute timeout.');
        }
    }

    public function idleSeconds(): int
    {
        return $this->idleMinutes * 60;
    }

    public function absoluteSeconds(): int
    {
        return $this->absoluteMinutes * 60;
    }
}
