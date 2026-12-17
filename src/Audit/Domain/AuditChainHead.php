<?php

declare(strict_types=1);

namespace App\Audit\Domain;

use App\Shared\Domain\Tenancy\PlatformScoped;
use Doctrine\ORM\Mapping as ORM;

/**
 * Last sequence and hash of a chain. Writers lock this row, so entries of one
 * chain are written one after the other and the chain cannot fork (S01-B30).
 * The anchor is the last entry removed by retention; verification starts
 * there. Rows are written with DBAL; the mapping defines the schema.
 */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: 'audit_chain_head')]
#[PlatformScoped(reason: 'One row per chain, tenant chains and the platform chain.')]
class AuditChainHead
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(length: 36)]
        private string $chain,
        #[ORM\Column(type: 'bigint', options: ['unsigned' => true])]
        private int $sequence,
        #[ORM\Column(length: 64)]
        private string $hash,
        #[ORM\Column(type: 'bigint', options: ['unsigned' => true])]
        private int $anchorSequence,
        #[ORM\Column(length: 64)]
        private string $anchorHash,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(AuditRow::string($row, 'chain'), AuditRow::int($row, 'sequence'), AuditRow::string($row, 'hash'), AuditRow::int($row, 'anchor_sequence'), AuditRow::string($row, 'anchor_hash'));
    }

    public function chain(): string
    {
        return $this->chain;
    }

    public function sequence(): int
    {
        return $this->sequence;
    }

    public function hash(): string
    {
        return $this->hash;
    }

    public function anchorSequence(): int
    {
        return $this->anchorSequence;
    }

    public function anchorHash(): string
    {
        return $this->anchorHash;
    }
}
