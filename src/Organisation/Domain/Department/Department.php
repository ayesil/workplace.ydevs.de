<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Department;

use App\Organisation\Domain\Event\DepartmentChanged;
use App\Organisation\Domain\UnitStatus;
use App\Shared\Domain\Event\EventRecording;
use App\Shared\Domain\Event\RecordsEvents;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * A node of the department tree (S03-B03). The materialised path
 * (`/root-id/…/own-id/`) answers subtree questions with one `LIKE` prefix
 * query; a move rewrites the paths of the whole subtree in one statement.
 */
#[ORM\Entity]
#[ORM\Table(name: 'organisation_department')]
#[ORM\Index(name: 'idx_organisation_department_path', columns: ['tenant_id', 'path'])]
#[ORM\Index(name: 'idx_organisation_department_parent', columns: ['tenant_id', 'parent_id'])]
class Department implements TenantOwned, RecordsEvents
{
    use EventRecording;

    public const int MAX_DEPTH = 8;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(type: 'uuid')]
    private Uuid $tenantId;

    #[ORM\Column(type: 'uuid', nullable: true)]
    private ?Uuid $parentId;

    #[ORM\Column(length: 400)]
    private string $path;

    #[ORM\Column(type: 'smallint')]
    private int $depth;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $code = null;

    #[ORM\Column(type: 'uuid', nullable: true)]
    private ?Uuid $headMembershipId = null;

    #[ORM\Column(length: 20, enumType: UnitStatus::class)]
    private UnitStatus $status = UnitStatus::Active;

    public function __construct(
        DepartmentId $id,
        TenantId $tenant,
        #[ORM\Column(length: 80)]
        private string $name,
        ?self $parent,
        #[ORM\Column]
        private DateTimeImmutable $createdAt,
    ) {
        $this->id = $id->uuid();
        $this->tenantId = $tenant->uuid();
        $this->placeBelow($parent);
        $this->recordThat(new DepartmentChanged($tenant, $id, 'created', $createdAt));
    }

    public function id(): DepartmentId
    {
        return DepartmentId::fromUuid($this->id);
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromUuid($this->tenantId);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function code(): ?string
    {
        return $this->code;
    }

    public function parentId(): ?DepartmentId
    {
        return $this->parentId instanceof Uuid ? DepartmentId::fromUuid($this->parentId) : null;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function depth(): int
    {
        return $this->depth;
    }

    public function headMembershipId(): ?MembershipId
    {
        return $this->headMembershipId instanceof Uuid ? MembershipId::fromUuid($this->headMembershipId) : null;
    }

    public function status(): UnitStatus
    {
        return $this->status;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** True for this department and every department below it. */
    public function contains(self $other): bool
    {
        return str_starts_with($other->path, $this->path);
    }

    /**
     * @param list<string> $changed field names
     */
    public function change(string $name, ?string $code, ?MembershipId $head, UnitStatus $status, DateTimeImmutable $now, array $changed): void
    {
        $this->name = $name;
        $this->code = $code;
        $this->headMembershipId = $head?->uuid();
        $this->status = $status;
        if ([] !== $changed) {
            $this->recordThat(new DepartmentChanged($this->tenantId(), $this->id(), UnitStatus::Archived === $status && \in_array('status', $changed, true) ? 'archived' : 'changed', $now));
        }
    }

    /**
     * Moves the department below $parent (null = top level) and returns the
     * old path; the repository rewrites the paths of the subtree with it.
     *
     * @throws DepartmentCycle
     * @throws DepartmentTooDeep
     */
    public function moveBelow(?self $parent, int $subtreeHeight, DateTimeImmutable $now): string
    {
        if ($parent instanceof self && $this->contains($parent)) {
            throw DepartmentCycle::create();
        }
        if (($parent instanceof self ? $parent->depth + 1 : 0) + $subtreeHeight >= self::MAX_DEPTH) {
            throw DepartmentTooDeep::create();
        }

        $old = $this->path;
        $this->placeBelow($parent);
        $this->recordThat(new DepartmentChanged($this->tenantId(), $this->id(), 'moved', $now));

        return $old;
    }

    private function placeBelow(?self $parent): void
    {
        if ($parent instanceof self && $parent->depth + 1 >= self::MAX_DEPTH) {
            throw DepartmentTooDeep::create();
        }
        $this->parentId = $parent?->id;
        $this->depth = $parent instanceof self ? $parent->depth + 1 : 0;
        $this->path = ($parent->path ?? '/').$this->id->toRfc4122().'/';
    }
}
