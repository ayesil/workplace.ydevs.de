<?php

declare(strict_types=1);

namespace App\Platform\Infrastructure\Security;

use App\Identity\Application\Api\PlatformOperators;
use App\Platform\Domain\BreakGlassGrant;
use App\Platform\Domain\BreakGlassGrantRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Checks on every request that the grant is still active and the operator is
 * still an operator; otherwise the session ends (401).
 *
 * @implements UserProviderInterface<BreakGlassOperator>
 */
final readonly class BreakGlassProvider implements UserProviderInterface
{
    public function __construct(
        private BreakGlassGrantRepository $grants,
        private PlatformOperators $operators,
        private ClockInterface $clock,
    ) {
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof BreakGlassOperator) {
            throw new UnsupportedUserException();
        }

        $grant = Uuid::isValid($user->grantId()) ? $this->grants->find(Uuid::fromString($user->grantId())) : null;
        if (!$grant instanceof BreakGlassGrant || !$grant->isActive($this->clock->now()) || !$this->operators->isActiveOperator($grant->operatorId())) {
            throw new UserNotFoundException();
        }

        return $user;
    }

    public function supportsClass(string $class): bool
    {
        return BreakGlassOperator::class === $class;
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        throw new UserNotFoundException();
    }
}
