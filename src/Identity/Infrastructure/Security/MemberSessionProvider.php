<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Application\Session\SessionValidator;
use App\Shared\Domain\Exception\InvalidIdentifier;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * Re-checks the server-side session on every request. When the check fails,
 * Symfony drops the token and the request continues as anonymous (401 on
 * protected routes).
 *
 * @implements UserProviderInterface<AuthenticatedMember>
 */
final readonly class MemberSessionProvider implements UserProviderInterface
{
    public function __construct(private SessionValidator $validator)
    {
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof AuthenticatedMember) {
            throw new UnsupportedUserException();
        }

        try {
            $valid = $this->validator->isValid($user->principal());
        } catch (InvalidIdentifier) {
            $valid = false;
        }

        if (!$valid) {
            throw new UserNotFoundException();
        }

        return $user;
    }

    public function supportsClass(string $class): bool
    {
        return AuthenticatedMember::class === $class;
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        // Members are created by LoginAuthenticator only; nothing loads them by name.
        throw new UserNotFoundException();
    }
}
