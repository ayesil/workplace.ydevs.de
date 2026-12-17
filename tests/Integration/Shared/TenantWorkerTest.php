<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared;

use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Domain\Tenancy\TenantId;
use App\Tests\Fixtures\Messenger\ProbeTenantMessage;
use App\Tests\Fixtures\Messenger\ProbeTenantMessageHandler;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Uid\Uuid;

/**
 * One worker run handles messages of two tenants: each runs in its own
 * tenant, and the context is empty again afterwards (S01-T05).
 */
#[Group('regression')]
#[Group('step-01')]
final class TenantWorkerTest extends KernelTestCase
{
    public function testEachMessageRunsInItsOwnTenant(): void
    {
        self::bootKernel();
        ProbeTenantMessageHandler::$handled = [];
        $context = self::getContainer()->get(TenantContext::class);
        $bus = self::getContainer()->get(MessageBusInterface::class);
        $a = TenantId::fromUuid(Uuid::v7());
        $b = TenantId::fromUuid(Uuid::v7());

        $context->runAsTenant($a, static fn () => $bus->dispatch(new ProbeTenantMessage('first')));
        $context->runAsTenant($b, static fn () => $bus->dispatch(new ProbeTenantMessage('second')));
        self::assertSame([], ProbeTenantMessageHandler::$handled, 'Async messages wait for the worker.');

        // What the worker does per message: handle it as received, then reset
        // the services. (messenger:consume would also reset the in-memory test
        // transport and lose the second message.)
        $transport = self::getContainer()->get('messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);
        $queued = $transport->getSent();
        self::assertCount(2, $queued);
        foreach ($queued as $envelope) {
            $bus->dispatch($envelope->with(new ReceivedStamp('async')));
            self::assertFalse($context->hasTenant(), 'The context is reset after each message.');
        }

        self::assertSame([['first', $a->toString()], ['second', $b->toString()]], ProbeTenantMessageHandler::$handled);
        self::assertFalse($context->hasTenant());
    }
}
