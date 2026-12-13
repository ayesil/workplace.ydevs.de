<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared;

use App\Shared\Infrastructure\Health\Heartbeat;
use App\Shared\Infrastructure\Health\HeartbeatStore;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Messenger\MessageBusInterface;

#[Group('regression')]
#[Group('step-00')]
final class CronTickCommandTest extends KernelTestCase
{
    protected function tearDown(): void
    {
        Clock::set(new NativeClock());
        parent::tearDown();
    }

    public function testTickConsumesQueuedMessages(): void
    {
        $kernel = self::bootKernel();
        $container = self::getContainer();
        $store = $container->get(HeartbeatStore::class);
        $store->record(new DateTimeImmutable('2000-01-01'), new DateTimeImmutable('2000-01-01'));

        $container->get(MessageBusInterface::class)->dispatch(new Heartbeat(new DateTimeImmutable()));

        $tester = new CommandTester(new Application($kernel)->find('app:cron:tick'));
        $tester->execute(['--time-limit' => '1']);

        $tester->assertCommandIsSuccessful();
        self::assertGreaterThan(new DateTimeImmutable('2001-01-01'), $store->lastHandledAt());
    }

    public function testOverlappingTickIsSkipped(): void
    {
        $kernel = self::bootKernel();
        $lock = self::getContainer()->get(LockFactory::class)->createLock('app-cron-tick');
        self::assertTrue($lock->acquire());

        try {
            $tester = new CommandTester(new Application($kernel)->find('app:cron:tick'));
            $tester->execute(['--time-limit' => '1']);

            $tester->assertCommandIsSuccessful();
            self::assertStringContainsString('Another tick is still running', $tester->getDisplay());
        } finally {
            $lock->release();
        }
    }
}
