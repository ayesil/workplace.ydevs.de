<?php

declare(strict_types=1);

namespace App\Tenant\Application\Roles;

use App\Identity\Application\Api\CurrentSession;
use App\Identity\Application\Api\SessionPrincipal;
use App\Identity\Application\IdentityPermissions;
use App\Shared\Application\Module\Entitlements;
use App\Shared\Application\Permission\PermissionChecker;
use App\Shared\Application\Permission\PermissionGrant;
use App\Shared\Application\Permission\PermissionRegistry;
use App\Shared\Application\Permission\Scope;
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
    /** @var array<string, array{everywhere: list<string>, scoped: array<string, list<Scope>>}> */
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

    /**
     * Tenant-wide permissions plus scopable permissions held in at least one
     * scope (the endpoint then filters by scope).
     */
    public function granted(): array
    {
        $loaded = $this->loaded();

        return array_values(array_unique([...$loaded['everywhere'], ...array_keys($loaded['scoped'])]));
    }

    public function grant(string $permission): PermissionGrant
    {
        if (!$this->registry->has($permission)) {
            throw new LogicException(\sprintf('Permission "%s" is not registered.', $permission));
        }
        $loaded = $this->loaded();
        if (\in_array($permission, $loaded['everywhere'], true)) {
            return PermissionGrant::everywhere();
        }

        return PermissionGrant::in($loaded['scoped'][$permission] ?? []);
    }

    public function reset(): void
    {
        $this->cache = [];
    }

    /**
     * @return array{everywhere: list<string>, scoped: array<string, list<Scope>>}
     */
    private function loaded(): array
    {
        $principal = $this->currentSession->principal();
        if (!$principal instanceof SessionPrincipal || $principal->mfaPending) {
            return ['everywhere' => [], 'scoped' => []];
        }

        $loaded = $this->cache[$principal->membershipId->toString()] ??= $this->load($principal);
        if ($principal->passwordChangeRequired) {
            return ['everywhere' => array_values(array_intersect($loaded['everywhere'], [IdentityPermissions::PASSWORD_CHANGE_OWN])), 'scoped' => []];
        }
        // An admin who must enrol MFA first may only manage their own MFA (S01-B21).
        if ($principal->mfaEnrolmentRequired) {
            return ['everywhere' => array_values(array_intersect($loaded['everywhere'], [IdentityPermissions::MFA_MANAGE_OWN])), 'scoped' => []];
        }

        return $loaded;
    }

    /**
     * Unregistered permissions and permissions of switched-off modules grant
     * nothing; a scoped role grants only scopable permissions.
     *
     * @return array{everywhere: list<string>, scoped: array<string, list<Scope>>}
     */
    private function load(SessionPrincipal $principal): array
    {
        $usable = fn (string $name): bool => $this->registry->has($name) && $this->entitlements->isEnabled($this->registry->get($name)->module());
        $everywhere = array_values(array_filter($this->roles->permissionsOf($principal->membershipId), $usable));
        sort($everywhere);

        $scoped = [];
        foreach ($this->roles->scopedPermissionsOf($principal->membershipId) as $row) {
            if (!$usable($row['permission']) || !$this->registry->get($row['permission'])->scopable || \in_array($row['permission'], $everywhere, true)) {
                continue;
            }
            $scoped[$row['permission']][] = new Scope($row['scopeType'], $row['scopeId']);
        }
        ksort($scoped);

        return ['everywhere' => $everywhere, 'scoped' => $scoped];
    }
}
