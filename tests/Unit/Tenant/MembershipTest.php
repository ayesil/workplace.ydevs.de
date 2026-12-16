<?php

declare(strict_types=1);

namespace App\Tests\Unit\Tenant;

use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Tenancy\TenantId;
use App\Tenant\Domain\InvalidMembershipTransition;
use App\Tenant\Domain\Membership;
use App\Tenant\Domain\MembershipStatus;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

final class MembershipTest extends TestCase
{
    public function testStartsInvitedAndActivationSetsTheJoinDateOnce(): void
    {
        $membership = $this->membership();
        self::assertSame(MembershipStatus::Invited, $membership->status());
        self::assertNull($membership->joinedAt());

        $membership->activate(new DateTimeImmutable('2026-12-01 08:00'));
        $membership->suspend(new DateTimeImmutable('2026-12-03 08:00'));
        $membership->activate(new DateTimeImmutable('2026-12-05 08:00'));

        self::assertTrue($membership->isActive());
        self::assertSame('2026-12-01 08:00', $membership->joinedAt()?->format('Y-m-d H:i'));
    }

    public function testRemovedIsFinal(): void
    {
        $membership = $this->membership();
        $membership->remove();

        $this->expectException(InvalidMembershipTransition::class);
        $membership->activate(new DateTimeImmutable());
    }

    public function testInvitedCannotBeSuspended(): void
    {
        $this->expectException(InvalidMembershipTransition::class);

        $this->membership()->suspend(new DateTimeImmutable());
    }

    #[DataProvider('transitions')]
    public function testTransitionTable(MembershipStatus $from, MembershipStatus $to, bool $allowed): void
    {
        self::assertSame($allowed, $from->canBecome($to));
    }

    /**
     * @return iterable<string, array{MembershipStatus, MembershipStatus, bool}>
     */
    public static function transitions(): iterable
    {
        foreach (MembershipStatus::cases() as $from) {
            foreach (MembershipStatus::cases() as $to) {
                $allowed = \in_array([$from, $to], [
                    [MembershipStatus::Invited, MembershipStatus::Active],
                    [MembershipStatus::Invited, MembershipStatus::Removed],
                    [MembershipStatus::Active, MembershipStatus::Suspended],
                    [MembershipStatus::Active, MembershipStatus::Removed],
                    [MembershipStatus::Suspended, MembershipStatus::Active],
                    [MembershipStatus::Suspended, MembershipStatus::Removed],
                ], true);
                yield $from->value.' → '.$to->value => [$from, $to, $allowed];
            }
        }
    }

    private function membership(): Membership
    {
        return new Membership(MembershipId::fromUuid(Uuid::v7()), TenantId::fromUuid(Uuid::v7()), UserId::fromUuid(Uuid::v7()), new DateTimeImmutable());
    }
}
