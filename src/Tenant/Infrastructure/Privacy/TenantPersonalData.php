<?php

declare(strict_types=1);

namespace App\Tenant\Infrastructure\Privacy;

use App\Shared\Application\Privacy\DataSubject;
use App\Shared\Application\Privacy\PersonalDataEraser;
use App\Shared\Application\Privacy\PersonalDataExporter;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Id\UserId;
use App\Tenant\Domain\Membership;
use App\Tenant\Domain\MembershipRepository;
use App\Tenant\Domain\MembershipStatus;
use App\Tenant\Domain\Role\RoleRepository;
use Psr\Clock\ClockInterface;

/** The membership and its roles (S03-B18, B19). */
final readonly class TenantPersonalData implements PersonalDataExporter, PersonalDataEraser
{
    public function __construct(
        private MembershipRepository $memberships,
        private RoleRepository $roles,
        private IdGenerator $ids,
        private ClockInterface $clock,
    ) {
    }

    public function section(): string
    {
        return 'membership';
    }

    public function order(): int
    {
        return 50;
    }

    public function covers(): array
    {
        return [Membership::class];
    }

    public function export(DataSubject $subject): array
    {
        $membership = $this->memberships->get($subject->membership);
        $roles = [];
        foreach ($this->roles->assignmentsOf($subject->membership) as $assignment) {
            $roles[] = ['role' => $this->roles->get($assignment->roleId())->name(), 'scopeType' => $assignment->scopeType(), 'scopeId' => $assignment->scopeId()];
        }

        return [
            'status' => $membership->status()->value,
            'joinedAt' => $membership->joinedAt()?->format(\DATE_ATOM),
            'suspendedAt' => $membership->suspendedAt()?->format(\DATE_ATOM),
            'roles' => $roles,
        ];
    }

    public function erase(DataSubject $subject): int
    {
        try {
            $membership = $this->memberships->get($subject->membership);
        } catch (ResourceNotFound) {
            return 0;
        }
        if (MembershipStatus::Removed === $membership->status()) {
            return 0;
        }

        $count = 1;
        foreach ($this->roles->assignmentsOf($subject->membership) as $assignment) {
            $this->roles->unassign($assignment);
            ++$count;
        }
        $membership->anonymise(UserId::fromUuid($this->ids->generate()), $this->clock->now());

        return $count;
    }
}
