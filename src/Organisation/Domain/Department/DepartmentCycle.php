<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Department;

use DomainException;

/** A department cannot become its own ancestor. */
final class DepartmentCycle extends DomainException
{
    public static function create(): self
    {
        return new self('A department cannot be moved below itself or one of its sub-departments.');
    }
}
