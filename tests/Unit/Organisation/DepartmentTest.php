<?php

declare(strict_types=1);

namespace App\Tests\Unit\Organisation;

use App\Organisation\Domain\Department\Department;
use App\Organisation\Domain\Department\DepartmentCycle;
use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Department\DepartmentTooDeep;
use App\Shared\Domain\Tenancy\TenantId;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

final class DepartmentTest extends TestCase
{
    private TenantId $tenant;

    protected function setUp(): void
    {
        $this->tenant = TenantId::fromUuid(Uuid::v7());
    }

    public function testPathAndDepthFollowTheParent(): void
    {
        $root = $this->department('Produktion');
        $child = $this->department('Logistik', $root);
        $grandchild = $this->department('Versand', $child);

        self::assertSame(0, $root->depth());
        self::assertSame(2, $grandchild->depth());
        self::assertSame('/'.$root->id()->toString().'/'.$child->id()->toString().'/'.$grandchild->id()->toString().'/', $grandchild->path());
        self::assertTrue($root->contains($grandchild));
        self::assertTrue($child->contains($child));
        self::assertFalse($grandchild->contains($root));
        self::assertTrue($child->parentId()?->equals($root->id()));
    }

    public function testMoveReturnsTheOldPathAndRejectsCycles(): void
    {
        $root = $this->department('Produktion');
        $child = $this->department('Logistik', $root);
        $other = $this->department('Vertrieb');

        $old = $child->moveBelow($other, 0, new DateTimeImmutable());
        self::assertSame('/'.$root->id()->toString().'/'.$child->id()->toString().'/', $old);
        self::assertSame(1, $child->depth());
        self::assertTrue($other->contains($child));

        $moved = $child->moveBelow(null, 0, new DateTimeImmutable());
        self::assertSame(0, $child->depth());
        self::assertNull($child->parentId());
        self::assertStringStartsWith('/'.$other->id()->toString(), $moved);

        $this->expectException(DepartmentCycle::class);
        $root->moveBelow($root, 0, new DateTimeImmutable());
    }

    public function testAChildCannotBecomeTheParentOfItsAncestor(): void
    {
        $root = $this->department('Produktion');
        $child = $this->department('Logistik', $root);

        $this->expectException(DepartmentCycle::class);
        $root->moveBelow($child, 1, new DateTimeImmutable());
    }

    public function testTheTreeHasAtMostEightLevels(): void
    {
        $parent = null;
        for ($level = 0; $level < Department::MAX_DEPTH; ++$level) {
            $parent = $this->department('Ebene '.$level, $parent);
        }
        self::assertSame(Department::MAX_DEPTH - 1, $parent?->depth());

        try {
            $this->department('Zu tief', $parent);
            self::fail('A ninth level must be rejected.');
        } catch (DepartmentTooDeep) {
        }

        $top = $this->department('Oben');
        $this->expectException(DepartmentTooDeep::class);
        $top->moveBelow($this->department('Mitte'), Department::MAX_DEPTH - 1, new DateTimeImmutable());
    }

    private function department(string $name, ?Department $parent = null): Department
    {
        return new Department(DepartmentId::fromUuid(Uuid::v7()), $this->tenant, $name, $parent, new DateTimeImmutable());
    }
}
