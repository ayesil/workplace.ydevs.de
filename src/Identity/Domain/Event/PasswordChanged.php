<?php

declare(strict_types=1);

namespace App\Identity\Domain\Event;

use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Domain\Event\Payload;
use App\Shared\Domain\Id\UserId;
use DateTimeImmutable;

/** Accounts are platform-scoped, so this event has no tenant. */
final readonly class PasswordChanged implements DomainEvent
{
    public const string VIA_RESET = 'reset';

    public const string VIA_CHANGE = 'change';

    public const string VIA_START_PASSWORD = 'start_password';

    public function __construct(
        public UserId $user,
        public string $via,
        public DateTimeImmutable $occurredAt,
    ) {
    }

    public function toPayload(): array
    {
        return ['userId' => $this->user->toString(), 'via' => $this->via, 'occurredAt' => $this->occurredAt->format(\DATE_ATOM)];
    }

    public static function fromPayload(array $payload): static
    {
        return new self(UserId::fromString(Payload::string($payload, 'userId')), Payload::string($payload, 'via'), Payload::dateTime($payload, 'occurredAt'));
    }
}
