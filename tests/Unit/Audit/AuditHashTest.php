<?php

declare(strict_types=1);

namespace App\Tests\Unit\Audit;

use App\Audit\Domain\AuditHash;
use App\Shared\Application\Audit\AuditAction;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('step-01')]
final class AuditHashTest extends TestCase
{
    public function testKeyOrderDoesNotChangeTheHash(): void
    {
        $a = AuditHash::compute(AuditHash::GENESIS, ['b' => 1, 'a' => ['y' => 'ü/ö', 'x' => [3, 1]]]);
        $b = AuditHash::compute(AuditHash::GENESIS, ['a' => ['x' => [3, 1], 'y' => 'ü/ö'], 'b' => 1]);

        self::assertSame($a, $b);
        self::assertSame('{"a":{"x":[3,1],"y":"ü/ö"},"b":1}', AuditHash::canonicalJson(['b' => 1, 'a' => ['y' => 'ü/ö', 'x' => [3, 1]]]));
    }

    public function testListOrderAndPreviousHashChangeTheHash(): void
    {
        $base = AuditHash::compute(AuditHash::GENESIS, ['list' => [1, 2]]);

        self::assertNotSame($base, AuditHash::compute(AuditHash::GENESIS, ['list' => [2, 1]]));
        self::assertNotSame($base, AuditHash::compute(str_repeat('1', 64), ['list' => [1, 2]]));
        self::assertSame(64, \strlen($base));
    }

    public function testNoActionAllowsSecretLookingMetadata(): void
    {
        foreach (AuditAction::cases() as $action) {
            foreach ($action->allowedMetadata() as $key) {
                self::assertDoesNotMatchRegularExpression('/(password|secret|token|email|otp|ipaddress)$|^(code|ip)$/i', $key, $action->value);
            }
        }
    }
}
