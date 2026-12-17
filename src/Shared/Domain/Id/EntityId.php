<?php

declare(strict_types=1);

namespace App\Shared\Domain\Id;

use App\Shared\Domain\Exception\InvalidIdentifier;
use Stringable;
use Symfony\Component\Uid\Uuid;

/**
 * Base class for typed identifiers (UUIDv7, stored as BINARY(16)). Two IDs are
 * equal only when they have the same type and the same value, so a UserId can
 * never be passed where a TenantId is expected.
 */
abstract readonly class EntityId implements Stringable
{
    final private function __construct(private Uuid $uuid)
    {
    }

    public static function fromUuid(Uuid $uuid): static
    {
        return new static($uuid);
    }

    /**
     * @throws InvalidIdentifier
     */
    public static function fromString(string $value): static
    {
        if (!Uuid::isValid($value)) {
            throw InvalidIdentifier::forType(static::class);
        }

        return new static(Uuid::fromString($value));
    }

    public function uuid(): Uuid
    {
        return $this->uuid;
    }

    public function equals(self $other): bool
    {
        return $other::class === static::class && $this->uuid->equals($other->uuid);
    }

    public function toString(): string
    {
        return $this->uuid->toRfc4122();
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
