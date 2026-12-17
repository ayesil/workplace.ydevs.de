<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Tenancy;

use App\Shared\Domain\Exception\InvalidIdentifier;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Tenancy\TenantId;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

final class EntityIdTest extends TestCase
{
    public function testRoundTripsThroughItsStringForm(): void
    {
        $uuid = Uuid::v7();

        $id = TenantId::fromString($uuid->toRfc4122());

        self::assertSame($uuid->toRfc4122(), $id->toString());
        self::assertSame($uuid->toRfc4122(), (string) $id);
        self::assertTrue($id->uuid()->equals($uuid));
    }

    public function testEqualityNeedsTheSameTypeAndValue(): void
    {
        $uuid = Uuid::v7();

        self::assertTrue(TenantId::fromUuid($uuid)->equals(TenantId::fromUuid($uuid)));
        self::assertFalse(TenantId::fromUuid($uuid)->equals(UserId::fromUuid($uuid)));
        self::assertFalse(MembershipId::fromUuid($uuid)->equals(MembershipId::fromUuid(Uuid::v7())));
    }

    public function testRejectsMalformedValues(): void
    {
        $this->expectException(InvalidIdentifier::class);

        UserId::fromString('not-a-uuid');
    }
}
