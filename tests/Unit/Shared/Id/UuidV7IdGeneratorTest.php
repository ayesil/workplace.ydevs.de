<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Id;

use App\Shared\Infrastructure\Id\UuidV7IdGenerator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class UuidV7IdGeneratorTest extends TestCase
{
    public function testGeneratesTimeOrderedV7FromTheClock(): void
    {
        $clock = new MockClock('2026-12-11 10:00:00 UTC');
        $generator = new UuidV7IdGenerator($clock);

        $first = $generator->generate();
        $clock->sleep(1);
        $second = $generator->generate();

        self::assertSame('2026-12-11 10:00:00', $first->getDateTime()->format('Y-m-d H:i:s'));
        self::assertLessThan(0, $first->compare($second));
    }
}
