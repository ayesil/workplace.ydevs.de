<?php

declare(strict_types=1);

namespace App\Tests\Unit\Tenant;

use App\Identity\Application\Api\SecurityPolicy;
use App\Identity\Application\Api\SessionPolicy;
use App\Tenant\Application\Settings\TenantSecurityPolicy;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('step-01')]
final class TenantSecurityPolicyTest extends TestCase
{
    public function testMissingValuesUseTheDefaults(): void
    {
        $policy = TenantSecurityPolicy::fromArray([]);

        self::assertSame(30, $policy->session->idleMinutes);
        self::assertSame(720, $policy->session->absoluteMinutes);
        self::assertTrue($policy->breachedPasswordCheck);
        self::assertFalse($policy->mfaRequiredForAdmins);
    }

    public function testRoundTrip(): void
    {
        $policy = new SecurityPolicy(new SessionPolicy(20, 480), false, true);

        self::assertEquals($policy, TenantSecurityPolicy::fromArray(TenantSecurityPolicy::toArray($policy)));
    }

    public function testRejectsWrongTypes(): void
    {
        $this->expectException(InvalidArgumentException::class);

        TenantSecurityPolicy::fromArray(['sessionIdleMinutes' => '30']);
    }

    public function testRejectsValuesOutsideTheRange(): void
    {
        $this->expectException(InvalidArgumentException::class);

        TenantSecurityPolicy::fromArray(['sessionIdleMinutes' => 5]);
    }
}
