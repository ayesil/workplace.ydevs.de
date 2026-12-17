<?php

declare(strict_types=1);

namespace App\Audit\Application;

use App\Audit\Domain\AuditChainHead;
use App\Audit\Domain\AuditChainRepository;

/**
 * Recomputes every hash of a chain from its anchor and reports the first
 * entry that does not fit (S01-B31): a changed row, a missing row or a head
 * that does not match the last row.
 */
final readonly class AuditChainVerifier
{
    private const int BATCH = 500;

    public function __construct(private AuditChainRepository $store)
    {
    }

    /**
     * @return list<array{chain: string, entries: int, brokenAt: int|null, problem: string|null}>
     */
    public function verify(?string $chain = null): array
    {
        return array_map($this->verifyChain(...), $this->store->heads($chain));
    }

    /**
     * @return array{chain: string, entries: int, brokenAt: int|null, problem: string|null}
     */
    private function verifyChain(AuditChainHead $head): array
    {
        $expectedSequence = $head->anchorSequence() + 1;
        $previousHash = $head->anchorHash();
        $entries = 0;

        do {
            $events = $this->store->events($head->chain(), $expectedSequence - 1, self::BATCH);
            foreach ($events as $event) {
                $problem = match (true) {
                    $event->sequence() !== $expectedSequence => 'missing entry',
                    $event->prevHash() !== $previousHash => 'previous hash does not match',
                    !hash_equals($event->expectedHash(), $event->hash()) => 'content changed',
                    default => null,
                };
                if (null !== $problem) {
                    return ['chain' => $head->chain(), 'entries' => $entries, 'brokenAt' => min($event->sequence(), $expectedSequence), 'problem' => $problem];
                }

                $previousHash = $event->hash();
                ++$expectedSequence;
                ++$entries;
            }
        } while (self::BATCH === \count($events));

        if ($expectedSequence - 1 !== $head->sequence() || !hash_equals($head->hash(), $previousHash)) {
            return ['chain' => $head->chain(), 'entries' => $entries, 'brokenAt' => $expectedSequence, 'problem' => 'chain head does not match the last entry'];
        }

        return ['chain' => $head->chain(), 'entries' => $entries, 'brokenAt' => null, 'problem' => null];
    }
}
