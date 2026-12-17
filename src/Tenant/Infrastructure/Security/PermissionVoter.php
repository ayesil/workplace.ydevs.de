<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\Security;

use App\Shared\Application\Permission\PermissionChecker;
use App\Shared\Application\Permission\PermissionRegistry;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * `#[IsGranted('<module>.<resource>.<action>')]` on controllers (S01-B26).
 * Unregistered names are not supported, so every voter abstains and the
 * access decision denies (deny by default).
 *
 * @extends Voter<string, mixed>
 */
final class PermissionVoter extends Voter
{
    public function __construct(
        private readonly PermissionChecker $permissions,
        private readonly PermissionRegistry $registry,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $this->registry->has($attribute);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return $this->permissions->isGranted($attribute);
    }
}
