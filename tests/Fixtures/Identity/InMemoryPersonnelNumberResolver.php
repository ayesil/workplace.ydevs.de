<?php

declare(strict_types=1);

namespace App\Tests\Fixtures\Identity;

use App\Identity\Application\Login\LoginIdentifierResolver;
use App\Shared\Domain\Id\UserId;

/**
 * Stands in for the Organisation resolver (Step 03). Static, because the test
 * client boots a new kernel for every request.
 */
final class InMemoryPersonnelNumberResolver implements LoginIdentifierResolver
{
    /** @var array<string, UserId> */
    private static array $numbers = [];

    public static function register(string $tenantSlug, string $number, UserId $user): void
    {
        self::$numbers[$tenantSlug.'|'.$number] = $user;
    }

    public static function clear(): void
    {
        self::$numbers = [];
    }

    public function resolve(string $identifier, ?string $tenantSlug): ?UserId
    {
        if (null === $tenantSlug || str_contains($identifier, '@')) {
            return null;
        }

        return self::$numbers[$tenantSlug.'|'.$identifier] ?? null;
    }
}
