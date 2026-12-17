<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Outbox;

use App\Shared\Domain\Event\RecordsEvents;
use App\Shared\Domain\Event\TenantDomainEvent;
use App\Shared\Domain\Id\IdGenerator;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Psr\Clock\ClockInterface;

/**
 * Writes the events of every flushed aggregate to the outbox inside the same
 * flush, so the change and its events are committed together or not at all.
 */
#[AsDoctrineListener(event: Events::onFlush)]
final readonly class OutboxRecorder
{
    public function __construct(
        private IdGenerator $ids,
        private ClockInterface $clock,
    ) {
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        $entityManager = $args->getObjectManager();
        $unitOfWork = $entityManager->getUnitOfWork();
        $metadata = $entityManager->getClassMetadata(OutboxMessage::class);

        // Managed entities are included too: an entity can record an event
        // without changing a column, and is then not scheduled for an update.
        $entities = [
            ...$unitOfWork->getScheduledEntityInsertions(),
            ...$unitOfWork->getScheduledEntityUpdates(),
            ...$unitOfWork->getScheduledEntityDeletions(),
        ];
        foreach ($unitOfWork->getIdentityMap() as $managed) {
            foreach ($managed as $entity) {
                $entities[] = $entity;
            }
        }

        foreach ($entities as $entity) {
            if (!$entity instanceof RecordsEvents) {
                continue;
            }

            foreach ($entity->releaseEvents() as $event) {
                $message = new OutboxMessage(
                    $this->ids->generate(),
                    $event::class,
                    $event->toPayload(),
                    $event instanceof TenantDomainEvent ? $event->tenantId()->uuid() : null,
                    $this->clock->now(),
                );
                $entityManager->persist($message);
                $unitOfWork->computeChangeSet($metadata, $message);
            }
        }
    }
}
