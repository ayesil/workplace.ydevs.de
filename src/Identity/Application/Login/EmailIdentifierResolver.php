<?php

declare(strict_types=1);

namespace App\Identity\Application\Login;

use App\Identity\Application\Api\LoginIdentifierResolver;
use App\Identity\Domain\EmailAddress;
use App\Identity\Domain\UserRepository;
use App\Shared\Domain\Id\UserId;
use InvalidArgumentException;

/** An identifier with "@" is an e-mail address (S01-B13). */
final readonly class EmailIdentifierResolver implements LoginIdentifierResolver
{
    public function __construct(private UserRepository $users)
    {
    }

    public function resolve(string $identifier, ?string $tenantSlug): ?UserId
    {
        if (!str_contains($identifier, '@')) {
            return null;
        }

        try {
            $email = EmailAddress::fromString($identifier);
        } catch (InvalidArgumentException) {
            return null;
        }

        return $this->users->findByEmail($email)?->id();
    }
}
