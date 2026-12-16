<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Tenancy;

use App\Shared\Application\Message\TenantScopedMessage;
use App\Shared\Application\Tenancy\PlatformAccessRecorder;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Tenancy\TenantContextMissing;
use App\Shared\Application\Tenancy\TenantScope;
use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Infrastructure\Messenger\TenantMiddleware;
use App\Shared\Infrastructure\Messenger\TenantStamp;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use stdClass;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Middleware\StackMiddleware;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Uid\Uuid;

final class TenantMiddlewareTest extends TestCase
{
    private TenantContext $context;

    private TenantMiddleware $middleware;

    private ?string $tenantSeenByHandler = null;

    protected function setUp(): void
    {
        $this->context = new TenantContext(self::createStub(TenantScope::class), self::createStub(PlatformAccessRecorder::class));
        $this->middleware = new TenantMiddleware($this->context, new NullLogger());
    }

    public function testDispatchStampsTheCurrentTenant(): void
    {
        $tenant = TenantId::fromUuid(Uuid::v7());
        $this->context->enter($tenant);

        $result = $this->middleware->handle(new Envelope($this->scopedMessage()), $this->stack());

        self::assertSame($tenant->toString(), $result->last(TenantStamp::class)?->tenantId);
        self::assertSame($tenant->toString(), $this->tenantSeenByHandler);
    }

    public function testDispatchWithoutTenantFails(): void
    {
        $this->expectException(TenantContextMissing::class);

        $this->middleware->handle(new Envelope($this->scopedMessage()), $this->stack());
    }

    public function testReceivedMessageRunsInTheStampedTenantAndResetsAfterwards(): void
    {
        $tenant = TenantId::fromUuid(Uuid::v7());
        $envelope = new Envelope($this->scopedMessage(), [new ReceivedStamp('async'), new TenantStamp($tenant->toString())]);

        $this->middleware->handle($envelope, $this->stack());

        self::assertSame($tenant->toString(), $this->tenantSeenByHandler);
        self::assertFalse($this->context->hasTenant());
    }

    public function testReceivedMessageWithoutStampIsRejected(): void
    {
        $envelope = new Envelope($this->scopedMessage(), [new ReceivedStamp('async')]);

        $this->expectException(UnrecoverableMessageHandlingException::class);
        $this->middleware->handle($envelope, $this->stack());
    }

    public function testReceivedMessageWithInvalidStampIsRejected(): void
    {
        $envelope = new Envelope($this->scopedMessage(), [new ReceivedStamp('async'), new TenantStamp('nope')]);

        $this->expectException(UnrecoverableMessageHandlingException::class);
        $this->middleware->handle($envelope, $this->stack());
    }

    public function testOtherMessagesPassThroughWithoutATenant(): void
    {
        $result = $this->middleware->handle(new Envelope(new stdClass()), $this->stack());

        self::assertNull($result->last(TenantStamp::class));
        self::assertNull($this->tenantSeenByHandler);
    }

    private function scopedMessage(): TenantScopedMessage
    {
        return new class implements TenantScopedMessage {};
    }

    private function stack(): StackInterface
    {
        $handler = new class($this->context, $this->tenantSeenByHandler) implements MiddlewareInterface {
            public function __construct(private readonly TenantContext $context, private ?string &$seen)
            {
            }

            public function handle(Envelope $envelope, StackInterface $stack): Envelope
            {
                $this->seen = $this->context->hasTenant() ? $this->context->tenantId()->toString() : null;

                return $envelope;
            }
        };

        return new StackMiddleware($handler);
    }
}
