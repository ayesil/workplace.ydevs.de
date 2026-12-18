<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Profile;

use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Location\LocationId;
use App\Shared\Domain\Id\MembershipId;
use DateTimeImmutable;

final readonly class ProfileData
{
    public function __construct(
        public ?string $jobTitle = null,
        public ?DepartmentId $department = null,
        public ?LocationId $location = null,
        public ?MembershipId $manager = null,
        public ?string $personnelNumber = null,
        public ?DateTimeImmutable $startDate = null,
    ) {
    }

    /**
     * Field names whose values differ, for the audit log (never the values).
     *
     * @return list<string>
     */
    public function changedFrom(self $before): array
    {
        $after = $this->comparable();
        $old = $before->comparable();

        return array_values(array_filter(array_keys($after), static fn (string $field): bool => $after[$field] !== $old[$field]));
    }

    /**
     * @return array<string, string|null>
     */
    private function comparable(): array
    {
        return [
            'jobTitle' => $this->jobTitle,
            'departmentId' => $this->department?->toString(),
            'locationId' => $this->location?->toString(),
            'managerMembershipId' => $this->manager?->toString(),
            'personnelNumber' => $this->personnelNumber,
            'startDate' => $this->startDate?->format('Y-m-d'),
        ];
    }
}
