<?php

declare(strict_types=1);

namespace App\Organisation\Domain;

/** Locations, departments and teams are archived, not deleted, while something refers to them. */
enum UnitStatus: string
{
    case Active = 'active';
    case Archived = 'archived';
}
