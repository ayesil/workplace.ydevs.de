<?php

declare(strict_types=1);

namespace App\Organisation\Application\Structure;

use App\Shared\Application\Problem\ProblemAware;
use RuntimeException;

final class OrganisationProblem extends RuntimeException implements ProblemAware
{
    private function __construct(private readonly int $status, private readonly string $slug, string $title)
    {
        parent::__construct($title);
    }

    public static function nameTaken(): self
    {
        return new self(409, 'unit-name-taken', 'The name is already used');
    }

    public static function inUse(): self
    {
        return new self(409, 'unit-in-use', 'Still used; archive it instead');
    }

    public static function cycle(): self
    {
        return new self(422, 'department-cycle', 'A department cannot be moved below itself or one of its sub-departments');
    }

    public static function tooDeep(): self
    {
        return new self(422, 'department-too-deep', 'The department tree may have at most 8 levels');
    }

    public static function unknownMember(): self
    {
        return new self(422, 'unknown-member', 'A person is not a member of this company');
    }

    public static function unknownUnit(): self
    {
        return new self(422, 'unknown-unit', 'A location, department or team does not exist');
    }

    public static function outOfScope(): self
    {
        return new self(403, 'out-of-scope', 'This is outside the part of the company you manage');
    }

    public static function startPasswordForEmailAccount(): self
    {
        return new self(422, 'start-password-email-account', 'People with an e-mail address reset their password themselves');
    }

    public static function personnelNumberTaken(): self
    {
        return new self(409, 'personnel-number-taken', 'The personnel number is already used');
    }

    public static function managerCycle(): self
    {
        return new self(422, 'manager-cycle', 'A person cannot report to themselves, directly or indirectly');
    }

    public static function yearOutOfRange(): self
    {
        return new self(422, 'holiday-year-out-of-range', 'Holidays are known for 2024 to 2035');
    }

    public static function companyDayTaken(): self
    {
        return new self(409, 'company-day-taken', 'This day is already a day off here');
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
