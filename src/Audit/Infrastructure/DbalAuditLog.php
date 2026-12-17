<?php

declare(strict_types=1);

namespace App\Audit\Infrastructure;

use App\Audit\Domain\AuditChainHead;
use App\Audit\Domain\AuditEvent;
use App\Audit\Domain\AuditHash;
use App\Identity\Application\Api\CurrentSession;
use App\Identity\Application\Api\SessionPrincipal;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditActor;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Tenancy\TenantId;
use Doctrine\DBAL\Connection;
use LogicException;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(AuditLog::class)]
final readonly class DbalAuditLog implements AuditLog
{
    private const int MAX_STRING = 200;

    public function __construct(
        private Connection $connection,
        private TenantContext $tenantContext,
        private CurrentSession $currentSession,
        private IdGenerator $ids,
        private ClockInterface $clock,
    ) {
    }

    public function record(
        AuditAction $action,
        array $metadata = [],
        ?string $subjectType = null,
        ?string $subjectId = null,
        TenantId|string|null $chain = null,
        ?AuditActor $actor = null,
    ): void {
        $this->assertMetadata($action, $metadata);
        $tenant = match (true) {
            $chain instanceof TenantId => $chain,
            self::PLATFORM === $chain => null,
            null === $chain => $this->tenantContext->hasTenant() ? $this->tenantContext->tenantId() : null,
            default => throw new LogicException('An audit chain is a tenant ID or AuditLog::PLATFORM.'),
        };
        $actor ??= $this->currentActor();

        $write = function () use ($action, $metadata, $subjectType, $subjectId, $tenant, $actor): void {
            $chainKey = $tenant?->toString() ?? self::PLATFORM;
            // ON DUPLICATE KEY UPDATE takes an exclusive lock on the existing head
            // at once. INSERT IGNORE would take a shared lock first, and two
            // writers upgrading it to FOR UPDATE deadlock (AuditLogTest).
            $this->connection->executeStatement(
                'INSERT INTO audit_chain_head (chain, sequence, hash, anchor_sequence, anchor_hash) VALUES (?, 0, ?, 0, ?) ON DUPLICATE KEY UPDATE sequence = sequence',
                [$chainKey, AuditHash::GENESIS, AuditHash::GENESIS],
            );
            $row = $this->connection->fetchAssociative('SELECT chain, sequence, hash, anchor_sequence, anchor_hash FROM audit_chain_head WHERE chain = ? FOR UPDATE', [$chainKey]);
            if (false === $row) {
                throw new LogicException('The audit chain head is missing.');
            }

            $head = AuditChainHead::fromRow($row);
            $event = new AuditEvent(
                $this->ids->generate(),
                $chainKey,
                $tenant?->uuid(),
                $head->sequence() + 1,
                $this->clock->now(),
                $actor->type->value,
                $actor->userId?->uuid(),
                $actor->membershipId?->uuid(),
                $action->value,
                $subjectType,
                $subjectId,
                $metadata,
                $head->hash(),
            );
            $this->connection->insert('audit_event', $event->toRow());
            $this->connection->executeStatement('UPDATE audit_chain_head SET sequence = ?, hash = ? WHERE chain = ?', [$event->sequence(), $event->hash(), $chainKey]);
        };

        if ($this->connection->isTransactionActive()) {
            $write();
        } else {
            $this->connection->transactional($write);
        }
    }

    private function currentActor(): AuditActor
    {
        $principal = $this->currentSession->principal();

        return $principal instanceof SessionPrincipal ? AuditActor::member($principal->userId, $principal->membershipId) : AuditActor::system();
    }

    /**
     * @param array<string, mixed> $metadata
     */
    private function assertMetadata(AuditAction $action, array $metadata): void
    {
        $allowed = $action->allowedMetadata();
        foreach ($metadata as $key => $value) {
            if (!\in_array($key, $allowed, true)) {
                throw new LogicException(\sprintf('Audit action "%s" does not allow the metadata key "%s".', $action->value, $key));
            }

            $values = \is_array($value) ? $value : [$value];
            foreach ($values as $item) {
                if (null !== $item && !\is_scalar($item)) {
                    throw new LogicException('Audit metadata holds scalars or lists of strings only.');
                }

                if (\is_string($item) && mb_strlen($item) > self::MAX_STRING) {
                    throw new LogicException('Audit metadata strings are limited to 200 characters.');
                }
            }
        }
    }
}
