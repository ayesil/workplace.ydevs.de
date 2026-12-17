<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Password;

use App\Identity\Domain\Password\PasswordResetToken;
use App\Shared\Domain\Id\UserId;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

#[Group('step-01')]
final class PasswordResetTokenTest extends TestCase
{
    public function testIsUsableForThirtyMinutes(): void
    {
        $token = $this->token('2026-12-16 08:00:00');

        self::assertEquals(new DateTimeImmutable('2026-12-16 08:30:00'), $token->expiresAt());
        self::assertTrue($token->isUsable(new DateTimeImmutable('2026-12-16 08:29:59')));
        self::assertFalse($token->isUsable(new DateTimeImmutable('2026-12-16 08:30:00')));
    }

    public function testCanBeUsedOnlyOnce(): void
    {
        $token = $this->token('2026-12-16 08:00:00');
        $token->consume(new DateTimeImmutable('2026-12-16 08:05:00'));

        self::assertFalse($token->isUsable(new DateTimeImmutable('2026-12-16 08:06:00')));
    }

    private function token(string $createdAt): PasswordResetToken
    {
        return new PasswordResetToken(Uuid::v7(), UserId::fromUuid(Uuid::v7()), PasswordResetToken::hash('secret'), new DateTimeImmutable($createdAt));
    }
}
