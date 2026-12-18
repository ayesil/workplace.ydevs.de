<?php

declare(strict_types=1);

namespace App\Tenant\Application\Roles;

use App\Shared\Application\Problem\ProblemAware;
use RuntimeException;

final class RoleProblem extends RuntimeException implements ProblemAware
{
    private function __construct(private readonly int $status, private readonly string $slug, string $title)
    {
        parent::__construct($title);
    }

    public static function delegationDenied(): self
    {
        return new self(403, 'permission-delegation-denied', 'You can only grant or take away permissions you hold yourself');
    }

    public static function lastRoleManager(): self
    {
        return new self(409, 'last-role-manager', 'At least one active member must keep the permission to manage roles');
    }

    public static function nameTaken(): self
    {
        return new self(409, 'role-name-taken', 'A role with this name exists');
    }

    public static function ownerRoleLocked(): self
    {
        return new self(409, 'owner-role-locked', 'The owner role cannot be changed');
    }

    public static function unknownRole(): self
    {
        return new self(422, 'unknown-role', 'A role does not exist');
    }

    public static function emailRequired(): self
    {
        return new self(422, 'email-required-for-role', 'Administrative roles need an account with an e-mail address');
    }

    public static function unknownScope(): self
    {
        return new self(422, 'unknown-scope', 'The location, department or team of a scope does not exist');
    }

    public static function cannotDeactivateSelf(): self
    {
        return new self(409, 'cannot-deactivate-self', 'You cannot deactivate yourself');
    }

    public static function membershipClosed(): self
    {
        return new self(409, 'membership-closed', 'The membership was removed');
    }

    public static function alreadyMember(): self
    {
        return new self(409, 'already-member', 'The person is already a member of this company');
    }

    public static function unknownPermission(): self
    {
        return new self(422, 'unknown-permission', 'A permission is not known');
    }

    public function problemStatus(): int
    {
        return $this->status;
    }

    public function problemSlug(): string
    {
        return $this->slug;
    }

    public function problemTitle(): string
    {
        return $this->getMessage();
    }
}
