<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Health;

use DateTimeImmutable;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class HeartbeatStore
{
    private const string KEY = 'health.heartbeat';

    public function __construct(
        #[Autowire(service: 'cache.app')]
        private CacheItemPoolInterface $cache,
    ) {
    }

    public function record(DateTimeImmutable $sentAt, DateTimeImmutable $handledAt): void
    {
        $item = $this->cache->getItem(self::KEY);
        $item->set(['sentAt' => $sentAt->format(\DATE_ATOM), 'handledAt' => $handledAt->format(\DATE_ATOM)]);

        $this->cache->save($item);
    }

    public function lastHandledAt(): ?DateTimeImmutable
    {
        $value = $this->cache->getItem(self::KEY)->get();
        if (!\is_array($value) || !\is_string($value['handledAt'] ?? null)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat(\DATE_ATOM, $value['handledAt']);

        return false === $date ? null : $date;
    }
}
