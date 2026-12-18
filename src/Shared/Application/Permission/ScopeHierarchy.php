<?php

declare(strict_types=1);

namespace App\Shared\Application\Permission;

/**
 * Knows the units behind scopes (implemented by Organisation): whether a
 * scope exists and whether one scope lies inside another (a department
 * contains its sub-departments).
 */
interface ScopeHierarchy
{
    public function exists(Scope $scope): bool;

    public function contains(Scope $outer, Scope $inner): bool;
}
