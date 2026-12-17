<?php

declare(strict_types=1);

namespace App\Tests\Unit\Tenant;

use App\Shared\Domain\Tenancy\TenantId;
use App\Tenant\Domain\Tenant;
use App\Tenant\Domain\TenantSlug;
use App\Tenant\Domain\TenantStatus;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

final class TenantTest extends TestCase
{
    public function testHasGermanDefaults(): void
    {
        $tenant = $this->tenant('  Muster GmbH ');

        self::assertSame('Muster GmbH', $tenant->name());
        self::assertSame('DE', $tenant->country());
        self::assertSame('de-DE', $tenant->locale());
        self::assertSame('Europe/Berlin', $tenant->timezone());
        self::assertTrue($tenant->isActive());
    }

    public function testCanBeSuspendedAndReactivated(): void
    {
        $tenant = $this->tenant('Muster GmbH');

        $tenant->suspend();
        self::assertSame(TenantStatus::Suspended, $tenant->status());
        self::assertFalse($tenant->isActive());

        $tenant->reactivate();
        self::assertTrue($tenant->isActive());
    }

    #[DataProvider('invalidValues')]
    public function testRejectsInvalidValues(string $name, string $country, string $timezone): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Tenant(TenantId::fromUuid(Uuid::v7()), TenantSlug::fromString('muster'), $name, new DateTimeImmutable(), $country, 'de-DE', $timezone);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function invalidValues(): iterable
    {
        yield 'empty name' => ['  ', 'DE', 'Europe/Berlin'];
        yield 'long name' => [str_repeat('x', 161), 'DE', 'Europe/Berlin'];
        yield 'lowercase country' => ['Muster', 'de', 'Europe/Berlin'];
        yield 'unknown time zone' => ['Muster', 'DE', 'Europe/Nowhere'];
    }

    private function tenant(string $name): Tenant
    {
        return new Tenant(TenantId::fromUuid(Uuid::v7()), TenantSlug::fromString('muster'), $name, new DateTimeImmutable());
    }

    public function testNameLengthCountsCharactersNotBytes(): void
    {
        self::assertSame(160, mb_strlen($this->tenant(str_repeat('ö', 160))->name()));

        $this->expectException(InvalidArgumentException::class);
        $this->tenant(str_repeat('ö', 161));
    }
}
