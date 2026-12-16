<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Outbox;

use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Infrastructure\Logging\PiiScrubbingProcessor;
use App\Shared\Infrastructure\Messenger\TenantStamp;
use DateTimeImmutable;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Uid\Uuid;
use Throwable;
use UnexpectedValueException;

/**
 * Moves pending outbox rows to the event bus (S01-B07).
 *
 * Each row is handled in its own transaction and locked with SKIP LOCKED, so two
 * ticks never relay the same row. The async transport uses the same database
 * connection: the queued message and the "relayed" mark commit together, which
 * makes the hand-over exactly once even when the process dies mid-batch.
 *
 * A row that fails is not picked again in the same run, so its attempts are
 * spread over ticks instead of being used up at once.
 */
final readonly class OutboxRelay
{
    private const int ERROR_LENGTH = 500;

    public function __construct(
        private Connection $connection,
        #[Autowire(service: 'event.bus')]
        private MessageBusInterface $eventBus,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @return int number of relayed events
     */
    public function relay(int $limit = 100): int
    {
        $relayed = 0;
        $failed = [];
        for ($i = 0; $i < $limit; ++$i) {
            $result = $this->relayNext($failed);
            if (null === $result) {
                break;
            }
            if (true === $result) {
                ++$relayed;
            } else {
                $failed[] = $result;
            }
        }

        return $relayed;
    }

    public function purgeRelayedBefore(DateTimeImmutable $before): int
    {
        return (int) $this->connection->executeStatement(
            'DELETE FROM outbox_message WHERE relayed_at IS NOT NULL AND relayed_at < :before LIMIT 1000',
            ['before' => $before->format('Y-m-d H:i:s')],
        );
    }

    /**
     * @param list<string> $skip binary IDs that already failed in this run
     *
     * @return true|string|null true when relayed, the binary ID when it failed, null when nothing is pending
     */
    private function relayNext(array $skip): true|string|null
    {
        $failure = null;
        $id = null;

        $this->connection->beginTransaction();
        try {
            $row = $this->connection->fetchAssociative(
                'SELECT id, type, payload, tenant_id FROM outbox_message
                 WHERE relayed_at IS NULL AND attempts < :max'.([] === $skip ? '' : ' AND id NOT IN (:skip)').'
                 ORDER BY created_at, id LIMIT 1 FOR UPDATE SKIP LOCKED',
                ['max' => OutboxMessage::MAX_ATTEMPTS, 'skip' => $skip],
                ['skip' => ArrayParameterType::BINARY],
            );
            if (false === $row) {
                $this->connection->commit();

                return null;
            }

            $id = $this->string($row, 'id');
            $this->eventBus->dispatch($this->envelope($row));
            $this->connection->executeStatement(
                'UPDATE outbox_message SET relayed_at = :now, attempts = attempts + 1, last_error = NULL WHERE id = :id',
                ['now' => $this->clock->now()->format('Y-m-d H:i:s'), 'id' => $id],
                ['id' => ParameterType::BINARY],
            );
            $this->connection->commit();

            return true;
        } catch (Throwable $throwable) {
            $this->connection->rollBack();
            $failure = $throwable;
        }

        $this->recordFailure($id, $failure);

        return $id ?? throw $failure;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function envelope(array $row): Envelope
    {
        $type = $this->string($row, 'type');
        if (!is_a($type, DomainEvent::class, true)) {
            throw new UnexpectedValueException(\sprintf('Outbox type "%s" is not a domain event.', $type));
        }

        $payload = json_decode($this->string($row, 'payload'), true, 16, \JSON_THROW_ON_ERROR);
        if (!\is_array($payload)) {
            throw new UnexpectedValueException('Outbox payload must be a JSON object.');
        }

        /** @var array<string, mixed> $payload */
        $stamps = [new OutboxMessageIdStamp(Uuid::fromBinary($this->string($row, 'id'))->toRfc4122())];
        $tenant = $row['tenant_id'] ?? null;
        if (null !== $tenant) {
            $stamps[] = new TenantStamp(Uuid::fromBinary($this->string($row, 'tenant_id'))->toRfc4122());
        }

        return new Envelope($type::fromPayload($payload), $stamps);
    }

    private function recordFailure(?string $id, Throwable $failure): void
    {
        $message = mb_substr(PiiScrubbingProcessor::scrubText($failure::class.': '.$failure->getMessage()), 0, self::ERROR_LENGTH);
        $this->logger->error('Outbox relay failed for one event.', ['exception' => $failure]);

        if (null === $id) {
            return;
        }

        $this->connection->executeStatement(
            'UPDATE outbox_message SET attempts = attempts + 1, last_error = :error WHERE id = :id',
            ['error' => $message, 'id' => $id],
            ['id' => ParameterType::BINARY],
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function string(array $row, string $key): string
    {
        $value = $row[$key] ?? null;
        if (!\is_string($value)) {
            throw new UnexpectedValueException(\sprintf('Outbox column "%s" must be a string.', $key));
        }

        return $value;
    }
}
