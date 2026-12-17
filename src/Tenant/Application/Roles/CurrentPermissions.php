<?php

declare(strict_types=1);

namespace App\Tenant\Application\Roles;

use App\Identity\Application\Api\CurrentSession;
use App\Identity\Application\Api\SessionPrincipal;
use App\Identity\Application\IdentityPermissions;
use App\Shared\Application\Module\Entitlements;
use App\Shared\Application\Permission\PermissionChecker;
use App\Shared\Application\Permission\PermissionRegistry;
use App\Tenant\Domain\Role\RoleRepository;
use LogicException;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Permissions of the member of the current request (S01-B26). Deny by
 * default: no session, a pending MFA session or an unregistered permission
 * name never grant anything. The list is cached for the request only.
 */
#[AsAlias(PermissionChecker::class)]
final class CurrentPermissions implements PermissionChecker, ResetInterface
{
    /** @var array<string, list<string>> */
    private array $cache = [];

    public function __construct(
        private readonly CurrentSession $currentSession,
        private readonly RoleRepository $roles,
        private readonly PermissionRegistry $registry,
        private readonly Entitlements $entitlements,
    ) {
    }

    public function isGranted(string $permission): bool
    {
        if (!$this->registry->has($permission)) {
            throw new LogicException(\sprintf('Permission "%s" is not registered.', $permission));
        }

        return \in_array($permission, $this->granted(), true);
    }

    public function granted(): array
    {
        $principal = $this->currentSession->principal();
        if (!$principal instanceof SessionPrincipal || $principal->mfaPending) {
            return [];
        }

        $granted = $this->cache[$principal->membershipId->toString()] ??= $this->load($principal);

        // An admin who must enrol MFA first may only manage their own MFA (S01-B21).
        return $principal->mfaEnrolmentRequired ? array_values(array_intersect($granted, [IdentityPermissions::MFA_MANAGE_OWN])) : $granted;
    }

    public function reset(): void
    {
        $this->cache = [];
    }

    /**
     * @return list<string>
     */
    private function load(SessionPrincipal $principal): array
    {
        // Unregistered permissions and permissions of switched-off modules grant nothing.
        $names = array_values(array_filter(
            $this->roles->permissionsOf($principal->membershipId),
            fn (string $name): bool => $this->registry->has($name) && $this->entitlements->isEnabled($this->registry->get($name)->module()),
        ));
        sort($names);

        return $names;
    }
}
