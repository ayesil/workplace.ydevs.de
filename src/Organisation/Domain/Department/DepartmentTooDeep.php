<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Department;

use DomainException;

/** The tree has at most eight levels; deeper trees are a sign of a modelling error. */
final class DepartmentTooDeep extends DomainException
{
    public static function create(): self
    {
        return new self(\sprintf('The department tree may have at most %d levels.', Department::MAX_DEPTH));
    }
}
