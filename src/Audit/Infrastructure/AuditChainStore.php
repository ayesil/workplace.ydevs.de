<?php

declare(strict_types=1);

namespace App\Audit\Infrastructure;

use App\Audit\Domain\AuditChainHead;
use App\Audit\Domain\AuditChainRepository;
use App\Audit\Domain\AuditEvent;
use App\Audit\Domain\AuditRow;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * Reads chains for verification and removes entries past the retention
 * period. No other code deletes audit rows; the delete trigger allows it only
 * inside `purgeBefore()` (S01-S09).
 */
#[AsAlias(AuditChainRepository::class)]
final readonly class AuditChainStore implements AuditChainRepository
{
    public function __construct(private Connection $connection)
    {
    }

    /**
     * @return list<AuditChainHead>
     */
    public function heads(?string $chain = null): array
    {
        $sql = 'SELECT chain, sequence, hash, anchor_sequence, anchor_hash FROM audit_chain_head';
        $rows = null === $chain ? $this->connection->fetchAllAssociative($sql.' ORDER BY chain') : $this->connection->fetchAllAssociative($sql.' WHERE chain = ?', [$chain]);

        return array_map(AuditChainHead::fromRow(...), $rows);
    }

    /**
     * @return list<AuditEvent>
     */
    public function events(string $chain, int $afterSequence, int $limit): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM audit_event WHERE chain = ? AND sequence > ? ORDER BY sequence LIMIT '.$limit,
            [$chain, $afterSequence],
        );

        return array_map(AuditEvent::fromRow(...), $rows);
    }

    /**
     * Deletes the oldest entries of every chain that occurred before $cutoff
     * and moves the chain's anchor to the last deleted entry.
     *
     * @return int deleted rows
     */
    public function purgeBefore(DateTimeImmutable $cutoff, int $batch = 1000): int
    {
        $deleted = 0;
        foreach ($this->heads() as $head) {
            $last = $this->connection->fetchAssociative(
                'SELECT sequence, hash FROM audit_event WHERE chain = ? AND occurred_at < ? ORDER BY sequence DESC LIMIT 1',
                [$head->chain(), $cutoff->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s')],
            );
            if (false === $last) {
                continue;
            }

            $lastSequence = AuditRow::int($last, 'sequence');
            $lastHash = AuditRow::string($last, 'hash');
            $deleted += $this->connection->transactional(function () use ($head, $lastSequence, $lastHash, $batch): int {
                $count = 0;
                $this->connection->executeStatement('SET @workplace_audit_purge = 1');
                try {
                    do {
                        $removed = $this->connection->executeStatement(
                            'DELETE FROM audit_event WHERE chain = ? AND sequence <= ? ORDER BY sequence LIMIT '.$batch,
                            [$head->chain(), $lastSequence],
                        );
                        $count += (int) $removed;
                    } while ($removed === $batch);

                    $this->connection->executeStatement(
                        'UPDATE audit_chain_head SET anchor_sequence = ?, anchor_hash = ? WHERE chain = ?',
                        [$lastSequence, $lastHash, $head->chain()],
                    );
                } finally {
                    $this->connection->executeStatement('SET @workplace_audit_purge = NULL');
                }

                return $count;
            });
        }

        return $deleted;
    }
}
