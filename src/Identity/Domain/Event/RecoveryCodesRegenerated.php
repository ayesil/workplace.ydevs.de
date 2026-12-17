<?php

declare(strict_types=1);

namespace App\Identity\Domain\Event;

use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Domain\Event\Payload;
use App\Shared\Domain\Id\UserId;
use DateTimeImmutable;

final readonly class RecoveryCodesRegenerated implements DomainEvent
{
    public function __construct(
        public UserId $user,
        public DateTimeImmutable $occurredAt,
    ) {
    }

    public function toPayload(): array
    {
        return ['userId' => $this->user->toString(), 'occurredAt' => $this->occurredAt->format(\DATE_ATOM)];
    }

    public static function fromPayload(array $payload): static
    {
        return new self(UserId::fromString(Payload::string($payload, 'userId')), Payload::dateTime($payload, 'occurredAt'));
    }
}
