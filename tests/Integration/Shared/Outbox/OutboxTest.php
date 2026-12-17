<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared\Outbox;

use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Infrastructure\Messenger\TenantStamp;
use App\Shared\Infrastructure\Outbox\OutboxMessage;
use App\Shared\Infrastructure\Outbox\OutboxMessageIdStamp;
use App\Shared\Infrastructure\Outbox\OutboxRelay;
use App\Tenant\Application\CreateTenant\CreatedTenant;
use App\Tenant\Application\CreateTenant\CreateTenant;
use App\Tenant\Application\CreateTenant\CreateTenantHandler;
use App\Tenant\Application\CreateTenant\TenantSlugTaken;
use App\Tenant\Domain\Event\MembershipActivated;
use App\Tenant\Domain\Event\RoleAssigned;
use App\Tenant\Domain\Event\TenantCreated;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use LogicException;
use PHPUnit\Framework\Attributes\Group;
use stdClass;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Uid\Uuid;

/**
 * Transactional outbox on real MariaDB (S01-B07, S01-B36, S01-T04).
 */
#[Group('regression')]
#[Group('step-01')]
final class OutboxTest extends KernelTestCase
{
    private Connection $connection;

    private OutboxRelay $relay;

    private InMemoryTransport $async;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();
        $this->connection = $container->get(Connection::class);
        $this->relay = $container->get(OutboxRelay::class);
        $async = $container->get('messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $async);
        $this->async = $async;

        $this->connection->executeStatement('DELETE FROM outbox_message');
    }

    protected function tearDown(): void
    {
        self::getContainer()->get(TenantContext::class)->reset();
        parent::tearDown();
    }

    public function testEventsAreStoredWithTheChange(): void
    {
        $created = $this->createTenant($this->slug());

        $rows = $this->pending();
        self::assertSame([TenantCreated::class, MembershipActivated::class, RoleAssigned::class], array_column($rows, 'type'));
        foreach ($rows as $row) {
            self::assertSame($created->tenantId->uuid()->toBinary(), $row['tenant_id']);
        }
    }

    public function testARolledBackChangeLeavesNoEvents(): void
    {
        $slug = $this->slug();
        $this->createTenant($slug);
        $this->connection->executeStatement('DELETE FROM outbox_message');

        try {
            $this->createTenant($slug);
            self::fail('The duplicate slug must be rejected.');
        } catch (TenantSlugTaken) {
        }

        self::assertSame([], $this->pending());
    }

    public function testRelayDeliversEveryEventExactlyOnceWithItsTenant(): void
    {
        $created = $this->createTenant($this->slug());

        self::assertSame(3, $this->relay->relay());
        self::assertSame(0, $this->relay->relay());
        self::assertSame([], $this->pending());

        $sent = $this->async->getSent();
        self::assertCount(3, $sent);
        $first = $sent[0]->getMessage();
        self::assertInstanceOf(TenantCreated::class, $first);
        self::assertTrue($first->tenant->equals($created->tenantId));
        self::assertSame($created->tenantId->toString(), $sent[0]->last(TenantStamp::class)?->tenantId);
        self::assertNotNull($sent[0]->last(OutboxMessageIdStamp::class));
        self::assertInstanceOf(MembershipActivated::class, $sent[1]->getMessage());
    }

    public function testABrokenRowIsRetriedThenSkippedWithoutBlockingOthers(): void
    {
        $broken = Uuid::v7();
        $this->connection->insert('outbox_message', [
            'id' => $broken->toBinary(),
            'type' => stdClass::class,
            'payload' => '{}',
            'tenant_id' => null,
            'created_at' => '2000-01-01 00:00:00',
            'attempts' => 0,
        ], ['id' => ParameterType::BINARY]);
        $this->createTenant($this->slug());

        self::assertSame(3, $this->relay->relay());

        $row = $this->row($broken);
        self::assertNull($row['relayed_at']);
        self::assertSame(1, $this->attempts($row));
        self::assertIsString($row['last_error']);
        self::assertStringContainsString('is not a domain event', $row['last_error']);

        for ($i = 1; $i < OutboxMessage::MAX_ATTEMPTS; ++$i) {
            $this->relay->relay();
        }
        self::assertSame(OutboxMessage::MAX_ATTEMPTS, $this->attempts($this->row($broken)));
        $this->relay->relay();
        self::assertSame(OutboxMessage::MAX_ATTEMPTS, $this->attempts($this->row($broken)), 'A row at the attempt limit is skipped.');
    }

    public function testPurgeDeletesOnlyOldRelayedRows(): void
    {
        $this->createTenant($this->slug());
        $this->relay->relay();
        $this->connection->executeStatement("UPDATE outbox_message SET relayed_at = '2000-01-01 00:00:00'");
        $this->createTenant($this->slug());

        $deleted = $this->relay->purgeRelayedBefore(new DateTimeImmutable('-7 days'));

        self::assertSame(3, $deleted, 'The three events of the first tenant.');
        self::assertCount(3, $this->pending());
    }

    public function testTheCronTickRelaysPendingEvents(): void
    {
        $this->createTenant($this->slug());
        $tick = new CommandTester(new Application(self::$kernel ?? throw new LogicException())->find('app:cron:tick'));

        $tick->execute(['--time-limit' => '1']);

        $tick->assertCommandIsSuccessful();
        self::assertSame([], $this->pending());
    }

    private function createTenant(string $slug): CreatedTenant
    {
        return self::getContainer()->get(CreateTenantHandler::class)(new CreateTenant('Outbox GmbH', $slug, $slug.'@example.test', 'Owner'));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function pending(): array
    {
        return array_values($this->connection->fetchAllAssociative('SELECT type, tenant_id FROM outbox_message WHERE relayed_at IS NULL AND attempts < 10 ORDER BY created_at, id'));
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Uuid $id): array
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM outbox_message WHERE id = :id', ['id' => $id->toBinary()], ['id' => ParameterType::BINARY]);
        self::assertIsArray($row);

        return $row;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function attempts(array $row): int
    {
        $value = $row['attempts'] ?? null;
        self::assertTrue(\is_int($value) || (\is_string($value) && ctype_digit($value)));

        return (int) $value;
    }

    private function slug(): string
    {
        return 'o'.bin2hex(random_bytes(6));
    }
}
