<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Outbox;

use App\Shared\Domain\Tenancy\PlatformScoped;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * A domain event waiting to be relayed to the message bus (S01-B07). The relay
 * reads all tenants, so the row is platform-scoped; the tenant is kept in
 * `tenant_id` and becomes the message's TenantStamp.
 */
#[ORM\Entity]
#[ORM\Table(name: 'outbox_message')]
#[ORM\Index(name: 'idx_outbox_pending', columns: ['relayed_at', 'attempts', 'created_at'])]
#[PlatformScoped(reason: 'The relay delivers events of all tenants.')]
class OutboxMessage
{
    public const int MAX_ATTEMPTS = 10;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $relayedAt = null;

    #[ORM\Column(type: 'smallint', options: ['unsigned' => true])]
    private int $attempts = 0;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $lastError = null;

    /**
     * @param array<string, scalar|null> $payload
     */
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: 'uuid')]
        public readonly Uuid $id,
        #[ORM\Column(length: 190)]
        public readonly string $type,
        #[ORM\Column(type: 'json')]
        public readonly array $payload,
        #[ORM\Column(type: 'uuid', nullable: true)]
        public readonly ?Uuid $tenantId,
        #[ORM\Column]
        public readonly DateTimeImmutable $createdAt,
    ) {
    }

    public function relayedAt(): ?DateTimeImmutable
    {
        return $this->relayedAt;
    }

    public function attempts(): int
    {
        return $this->attempts;
    }

    public function lastError(): ?string
    {
        return $this->lastError;
    }
}
