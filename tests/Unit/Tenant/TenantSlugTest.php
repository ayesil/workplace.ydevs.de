<?php

declare(strict_types=1);

namespace App\Tests\Unit\Tenant;

use App\Tenant\Domain\TenantSlug;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TenantSlugTest extends TestCase
{
    public function testAcceptsValidSlugs(): void
    {
        self::assertSame('muster-maschinenbau', TenantSlug::fromString(' muster-maschinenbau ')->value);
        self::assertSame('abc', (string) TenantSlug::fromString('abc'));
        self::assertSame(str_repeat('a', 40), TenantSlug::fromString(str_repeat('a', 40))->value);
    }

    #[DataProvider('invalidSlugs')]
    public function testRejectsInvalidSlugs(string $slug): void
    {
        $this->expectException(InvalidArgumentException::class);

        TenantSlug::fromString($slug);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidSlugs(): iterable
    {
        yield 'too short' => ['ab'];
        yield 'too long' => [str_repeat('a', 41)];
        yield 'uppercase' => ['Muster'];
        yield 'leading hyphen' => ['-muster'];
        yield 'trailing hyphen' => ['muster-'];
        yield 'double hyphen' => ['mus--ter'];
        yield 'umlaut' => ['müller'];
        yield 'reserved' => ['api'];
        yield 'reserved login' => ['login'];
    }
}
