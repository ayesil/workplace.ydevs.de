<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Department;

use App\Shared\Domain\Exception\ResourceNotFound;

interface DepartmentRepository
{
    public function add(Department $department): void;

    public function remove(Department $department): void;

    /**
     * @throws ResourceNotFound
     */
    public function get(DepartmentId $id): Department;

    /** A sibling with this name below $parent (null = top level). */
    public function findSibling(?DepartmentId $parent, string $name): ?Department;

    /**
     * @return list<Department> sorted by path, so parents come before children
     */
    public function all(): array;

    public function hasChildren(Department $department): bool;

    /** Levels below $department: 0 for a leaf. */
    public function subtreeHeight(Department $department): int;

    /** After a move: rewrites the paths and depths of every department below the moved one. */
    public function rewriteSubtree(Department $moved, string $oldPath, int $depthDelta): void;
}
