<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Setup;

use App\Organisation\Domain\Event\TenantSetupCompleted;
use App\Shared\Domain\Event\EventRecording;
use App\Shared\Domain\Event\RecordsEvents;
use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Answers of the setup wizard (S03-B13), saved per step so that the owner can
 * leave and resume. `appliedKeys` makes applying idempotent: a suggestion
 * applied once is not created again, even after the admin deleted it.
 */
#[ORM\Entity]
#[ORM\Table(name: 'organisation_setup_state')]
class SetupState implements TenantOwned, RecordsEvents
{
    use EventRecording;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $tenantId;

    #[ORM\Column(type: 'smallint')]
    private int $step = 1;

    /** @var array<string, mixed> */
    #[ORM\Column(type: 'json')]
    private array $answers = [];

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    private array $appliedKeys = [];

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $appliedAt = null;

    public function __construct(
        TenantId $tenant,
        #[ORM\Column]
        private DateTimeImmutable $updatedAt,
    ) {
        $this->tenantId = $tenant->uuid();
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromUuid($this->tenantId);
    }

    public function step(): int
    {
        return $this->step;
    }

    /**
     * @return array<string, mixed>
     */
    public function answers(): array
    {
        return $this->answers;
    }

    public function appliedAt(): ?DateTimeImmutable
    {
        return $this->appliedAt;
    }

    public function updatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * @param array<string, mixed> $answers
     */
    public function save(int $step, array $answers, DateTimeImmutable $now): void
    {
        $this->step = $step;
        $this->answers = $answers;
        $this->updatedAt = $now;
    }

    public function wasApplied(string $key): bool
    {
        return \in_array($key, $this->appliedKeys, true);
    }

    public function markApplied(string $key): void
    {
        if (!$this->wasApplied($key)) {
            $this->appliedKeys[] = $key;
        }
    }

    /**
     * @param array<string, int> $created counts per kind
     */
    public function complete(array $created, DateTimeImmutable $now): void
    {
        $first = !$this->appliedAt instanceof DateTimeImmutable;
        $this->appliedAt = $now;
        $this->updatedAt = $now;
        if ($first) {
            $this->recordThat(new TenantSetupCompleted($this->tenantId(), $created['locations'] ?? 0, $created['departments'] ?? 0, $created['invitations'] ?? 0, $now));
        }
    }
}
