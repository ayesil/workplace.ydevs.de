<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Session;

use App\Identity\Application\Api\SessionPolicy;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('step-01')]
final class SessionPolicyTest extends TestCase
{
    public function testDefaultsAreThirtyMinutesIdleAndTwelveHoursAbsolute(): void
    {
        $policy = new SessionPolicy();

        self::assertSame(1800, $policy->idleSeconds());
        self::assertSame(43200, $policy->absoluteSeconds());
    }

    public function testAcceptsTheRangeLimits(): void
    {
        $policy = new SessionPolicy(15, 1440);

        self::assertSame(900, $policy->idleSeconds());
        self::assertSame(86400, $policy->absoluteSeconds());
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function invalidPolicies(): iterable
    {
        yield 'idle too short' => [14, 720];
        yield 'absolute too long' => [30, 1441];
        yield 'idle longer than absolute' => [120, 60];
    }

    #[DataProvider('invalidPolicies')]
    public function testRejectsValuesOutsideTheRange(int $idle, int $absolute): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SessionPolicy($idle, $absolute);
    }
}
