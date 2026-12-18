<?php

declare(strict_types=1);

namespace App\Tenant\Domain\Role;

use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Domain\Id\MembershipId;

/**
 * Works inside the current tenant only (the tenant filter applies).
 */
interface RoleRepository
{
    public function add(Role $role): void;

    /**
     * @throws ResourceNotFound
     */
    public function get(RoleId $id): Role;

    /**
     * @return list<Role> sorted by name
     */
    public function all(): array;

    public function findByName(string $name): ?Role;

    public function findByTemplate(string $template): ?Role;

    /**
     * @return list<MembershipRole>
     */
    public function assignmentsOf(MembershipId $membership): array;

    /**
     * @return list<MembershipRole> every assignment of the current tenant
     */
    public function allAssignments(): array;

    public function assign(MembershipRole $assignment): void;

    public function unassign(MembershipRole $assignment): void;

    /**
     * @return array<string, int> role ID => number of assigned memberships
     */
    public function memberCounts(): array;

    /**
     * Active memberships that hold $permission through any role.
     */
    public function countActiveMembershipsWith(string $permission): int;

    /**
     * Permissions of $membership through all its roles.
     *
     * @return list<string>
     */
    public function permissionsOf(MembershipId $membership): array;

    /** Removes a permission that is no longer registered from every role (platform access). */
    public function deletePermissionEverywhere(string $permission): int;

    /**
     * Permissions of the scoped assignments of $membership.
     *
     * @return list<array{permission: string, scopeType: string, scopeId: string}>
     */
    public function scopedPermissionsOf(MembershipId $membership): array;
}
