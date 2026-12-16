<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Tenancy;

use App\Shared\Application\Tenancy\PlatformAccessRecorder;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Tenancy\TenantContextAlreadySet;
use App\Shared\Application\Tenancy\TenantContextMissing;
use App\Shared\Application\Tenancy\TenantScope;
use App\Shared\Domain\Tenancy\TenantId;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Uid\Uuid;

final class TenantContextTest extends TestCase
{
    /** @var list<string> */
    private array $scopeCalls = [];

    /** @var list<array{string, ?TenantId}> */
    private array $recorded = [];

    private TenantContext $context;

    protected function setUp(): void
    {
        $calls = &$this->scopeCalls;
        $recorded = &$this->recorded;

        $scope = new class($calls) implements TenantScope {
            /** @param list<string> $calls */
            public function __construct(private array &$calls)
            {
            }

            public function scopeTo(?TenantId $tenant): void
            {
                $this->calls[] = 'scope:'.($tenant?->toString() ?? 'none');
            }

            public function suspend(): void
            {
                $this->calls[] = 'suspend';
            }

            public function resume(?TenantId $tenant): void
            {
                $this->calls[] = 'resume:'.($tenant?->toString() ?? 'none');
            }
        };

        $recorder = new class($recorded) implements PlatformAccessRecorder {
            /** @param list<array{string, ?TenantId}> $recorded */
            public function __construct(private array &$recorded)
            {
            }

            public function record(string $reason, ?TenantId $tenant): void
            {
                $this->recorded[] = [$reason, $tenant];
            }
        };

        $this->context = new TenantContext($scope, $recorder);
    }

    public function testReadingWithoutATenantFails(): void
    {
        self::assertFalse($this->context->hasTenant());

        $this->expectException(TenantContextMissing::class);
        $this->context->tenantId();
    }

    public function testEnterScopesThePersistenceLayer(): void
    {
        $tenant = $this->tenant();

        $this->context->enter($tenant);
        $this->context->enter($tenant);

        self::assertTrue($this->context->tenantId()->equals($tenant));
        self::assertSame(['scope:'.$tenant, 'scope:'.$tenant], $this->scopeCalls);
    }

    public function testCannotSwitchToAnotherTenant(): void
    {
        $this->context->enter($this->tenant());

        $this->expectException(TenantContextAlreadySet::class);
        $this->context->enter($this->tenant());
    }

    public function testRunAsTenantRestoresThePreviousStateEvenOnFailure(): void
    {
        $tenant = $this->tenant();
        $failure = new RuntimeException('handler failed');

        try {
            $this->context->runAsTenant($tenant, function () use ($tenant, $failure): void {
                self::assertTrue($this->context->tenantId()->equals($tenant));

                // Conditional so that static analysis sees a callable that can return.
                if ([] !== $this->scopeCalls) {
                    throw $failure;
                }
            });
            self::fail('The handler failure must propagate.');
        } catch (RuntimeException $runtimeException) {
            self::assertSame($failure, $runtimeException);
        }

        self::assertFalse($this->context->hasTenant());
        self::assertSame(['scope:'.$tenant, 'scope:none'], $this->scopeCalls);
    }

    public function testPlatformAccessIsRecordedAndScoped(): void
    {
        $tenant = $this->tenant();
        $this->context->enter($tenant);

        $result = $this->context->runAsPlatform('  Support ticket 42 investigation  ', fn (): bool => $this->context->isPlatform());

        self::assertTrue($result);
        self::assertFalse($this->context->isPlatform());
        self::assertSame([['Support ticket 42 investigation', $tenant]], $this->recorded);
        self::assertSame(['scope:'.$tenant, 'suspend', 'resume:'.$tenant], $this->scopeCalls);
    }

    public function testNestedPlatformAccessResumesOnlyOnce(): void
    {
        $this->context->runAsPlatform('Outer platform operation', fn (): null => $this->context->runAsPlatform('Inner platform operation', static fn (): null => null));

        self::assertSame(['suspend', 'suspend', 'resume:none'], $this->scopeCalls);
        self::assertCount(2, $this->recorded);
    }

    public function testPlatformAccessNeedsAReason(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->context->runAsPlatform('   short  ', static fn (): null => null);
    }

    public function testResetClearsTenantAndPlatformState(): void
    {
        $this->context->enter($this->tenant());

        $this->context->reset();

        self::assertFalse($this->context->hasTenant());
        self::assertFalse($this->context->isPlatform());
        self::assertSame('scope:none', array_last($this->scopeCalls));
    }

    private function tenant(): TenantId
    {
        return TenantId::fromUuid(Uuid::v7());
    }

    public function testAReasonOfExactlyTheMinimumLengthIsAccepted(): void
    {
        self::assertTrue($this->context->runAsPlatform(str_repeat('ü', TenantContext::MIN_REASON_LENGTH), static fn (): bool => true));
    }

    public function testRunAsTenantCannotSwitchAwayFromTheEnteredTenant(): void
    {
        $this->context->enter($this->tenant());

        $this->expectException(TenantContextAlreadySet::class);
        $this->context->runAsTenant($this->tenant(), static fn (): null => null);
    }
}
