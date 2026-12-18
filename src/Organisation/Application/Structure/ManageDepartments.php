<?php

declare(strict_types=1);

namespace App\Organisation\Application\Structure;

use App\Organisation\Domain\Department\Department;
use App\Organisation\Domain\Department\DepartmentCycle;
use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Department\DepartmentRepository;
use App\Organisation\Domain\Department\DepartmentTooDeep;
use App\Organisation\Domain\UnitStatus;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Id\MembershipId;
use App\Tenant\Application\Api\TenantDirectory;
use Psr\Clock\ClockInterface;

/** The department tree (S03-B03): sibling names are unique, moves never create cycles. */
final readonly class ManageDepartments
{
    public function __construct(
        private DepartmentRepository $departments,
        private UnitReferences $references,
        private TenantDirectory $tenants,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private IdGenerator $ids,
        private ClockInterface $clock,
        private AuditLog $audit,
    ) {
    }

    public function create(string $name, ?DepartmentId $parentId, ?string $code, ?MembershipId $head): Department
    {
        return $this->transactions->run(function () use ($name, $parentId, $code, $head): Department {
            $parent = $parentId instanceof DepartmentId ? $this->parent($parentId) : null;
            if ($this->departments->findSibling($parentId, $name) instanceof Department) {
                throw OrganisationProblem::nameTaken();
            }
            $this->assertMember($head);

            try {
                $department = new Department(DepartmentId::fromUuid($this->ids->generate()), $this->tenantContext->tenantId(), $name, $parent, $this->clock->now());
            } catch (DepartmentTooDeep) {
                throw OrganisationProblem::tooDeep();
            }
            $department->change($name, $code, $head, UnitStatus::Active, $this->clock->now(), []);
            $this->departments->add($department);
            $this->audit->record(AuditAction::DepartmentCreated, ['name' => $name, 'parentId' => $parentId?->toString()], 'Department', $department->id()->toString());

            return $department;
        });
    }

    public function update(DepartmentId $id, ?string $name, ?string $code, bool $codeGiven, ?MembershipId $head, bool $headGiven, ?UnitStatus $status): Department
    {
        return $this->transactions->run(function () use ($id, $name, $code, $codeGiven, $head, $headGiven, $status): Department {
            $department = $this->departments->get($id);
            $name ??= $department->name();
            $sibling = $this->departments->findSibling($department->parentId(), $name);
            if ($sibling instanceof Department && !$sibling->id()->equals($id)) {
                throw OrganisationProblem::nameTaken();
            }
            $head = $headGiven ? $head : $department->headMembershipId();
            $this->assertMember($head);

            $after = ['name' => $name, 'code' => $codeGiven ? $code : $department->code(), 'head' => $head?->toString(), 'status' => $status ?? $department->status()];
            $before = ['name' => $department->name(), 'code' => $department->code(), 'head' => $department->headMembershipId()?->toString(), 'status' => $department->status()];
            $changed = array_keys(array_filter($after, static fn (mixed $value, string $key): bool => $value !== $before[$key], \ARRAY_FILTER_USE_BOTH));

            $department->change($name, $after['code'], $head, $after['status'], $this->clock->now(), $changed);
            if ([] !== $changed) {
                $this->audit->record(AuditAction::DepartmentChanged, ['changed' => $changed], 'Department', $id->toString());
            }

            return $department;
        });
    }

    public function move(DepartmentId $id, ?DepartmentId $parentId): Department
    {
        return $this->transactions->run(function () use ($id, $parentId): Department {
            $department = $this->departments->get($id);
            $parent = $parentId instanceof DepartmentId ? $this->parent($parentId) : null;
            $from = $department->parentId();
            if ($from?->toString() === $parentId?->toString()) {
                return $department;
            }
            if ($this->departments->findSibling($parentId, $department->name()) instanceof Department) {
                throw OrganisationProblem::nameTaken();
            }

            $oldDepth = $department->depth();
            try {
                $oldPath = $department->moveBelow($parent, $this->departments->subtreeHeight($department), $this->clock->now());
            } catch (DepartmentCycle) {
                throw OrganisationProblem::cycle();
            } catch (DepartmentTooDeep) {
                throw OrganisationProblem::tooDeep();
            }
            $this->departments->rewriteSubtree($department, $oldPath, $department->depth() - $oldDepth);
            $this->audit->record(AuditAction::DepartmentMoved, ['fromParentId' => $from?->toString(), 'toParentId' => $parentId?->toString()], 'Department', $id->toString());

            return $department;
        });
    }

    public function delete(DepartmentId $id): void
    {
        $this->transactions->run(function () use ($id): void {
            $department = $this->departments->get($id);
            if ($this->departments->hasChildren($department) || $this->references->departmentInUse($id)) {
                throw OrganisationProblem::inUse();
            }
            $this->departments->remove($department);
            $this->audit->record(AuditAction::DepartmentDeleted, ['name' => $department->name()], 'Department', $id->toString());
        });
    }

    private function parent(DepartmentId $id): Department
    {
        try {
            return $this->departments->get($id);
        } catch (ResourceNotFound) {
            throw OrganisationProblem::unknownUnit();
        }
    }

    private function assertMember(?MembershipId $membership): void
    {
        if ($membership instanceof MembershipId && !$this->tenants->isMember($membership)) {
            throw OrganisationProblem::unknownMember();
        }
    }
}
