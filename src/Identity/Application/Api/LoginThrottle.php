<?php

declare(strict_types=1);

namespace App\Identity\Application\Api;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * The per-account sign-in limits (S01-B33). An admin or HR unlocks an
 * account by issuing a start password (S03-P05), which resets them.
 */
final readonly class LoginThrottle
{
    public function __construct(
        #[Autowire(service: 'limiter.login_identifier')]
        private RateLimiterFactoryInterface $identifierLimiter,
        #[Autowire(service: 'limiter.login_identifier_hourly')]
        private RateLimiterFactoryInterface $identifierHourlyLimiter,
    ) {
    }

    /** The limiter key: a hash, so the limiter storage holds no identifiers. */
    public static function key(string $identifier, ?string $tenant): string
    {
        return hash('sha256', mb_strtolower(trim($identifier)).'|'.mb_strtolower(trim($tenant ?? '')));
    }

    public function reset(string $identifier, ?string $tenant): void
    {
        $key = self::key($identifier, $tenant);
        $this->identifierLimiter->create($key)->reset();
        $this->identifierHourlyLimiter->create($key)->reset();
    }
}
