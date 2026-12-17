<?php

declare(strict_types=1);

namespace App\Tests\Integration\Audit;

use App\Audit\Application\AuditChainVerifier;
use App\Audit\Domain\AuditChainRepository;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditActor;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Domain\Tenancy\TenantId;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DbalException;
use LogicException;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Uid\Uuid;

#[Group('regression')]
#[Group('step-01')]
final class AuditLogTest extends KernelTestCase
{
    private const string UPDATE_TRIGGER = "CREATE TRIGGER audit_event_no_update BEFORE UPDATE ON audit_event FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_event is append-only'";

    private AuditLog $audit;

    private Connection $connection;

    private TenantId $tenant;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->audit = self::getContainer()->get(AuditLog::class);
        $this->connection = self::getContainer()->get(Connection::class);
        $this->tenant = TenantId::fromUuid(Uuid::v7());
    }

    public function testEntriesFormAVerifiableChainPerTenant(): void
    {
        $this->write(3);
        $this->audit->record(AuditAction::EntitlementChanged, ['module' => 'probe', 'enabled' => true], chain: AuditLog::PLATFORM, actor: AuditActor::system());

        self::assertEquals([1, 2, 3], $this->connection->fetchFirstColumn('SELECT sequence FROM audit_event WHERE chain = ? ORDER BY sequence', [$this->chain()]));
        self::assertSame([['chain' => $this->chain(), 'entries' => 3, 'brokenAt' => null, 'problem' => null]], $this->verifier()->verify($this->chain()));
        self::assertSame(AuditAction::EntitlementChanged->value, $this->connection->fetchOne('SELECT action FROM audit_event WHERE chain = ? ORDER BY sequence DESC LIMIT 1', [AuditLog::PLATFORM]));
    }

    public function testRejectsMetadataOutsideTheAllowlist(): void
    {
        $this->expectException(LogicException::class);

        $this->audit->record(AuditAction::LoginFailed, ['email' => 'anna@example.test'], chain: $this->tenant, actor: AuditActor::anonymous());
    }

    public function testDatabaseRejectsUpdateAndDelete(): void
    {
        $this->write(1);

        foreach (["UPDATE audit_event SET action = 'tampered' WHERE chain = ?", 'DELETE FROM audit_event WHERE chain = ?'] as $sql) {
            try {
                $this->connection->executeStatement($sql, [$this->chain()]);
                self::fail('The trigger must reject: '.$sql);
            } catch (DbalException $exception) {
                self::assertStringContainsString('append-only', $exception->getMessage());
            }
        }
    }

    public function testVerifyNamesTheChangedEntry(): void
    {
        $this->write(4);
        $this->connection->executeStatement('DROP TRIGGER audit_event_no_update');

        try {
            $this->connection->executeStatement('UPDATE audit_event SET metadata = ? WHERE chain = ? AND sequence = 3', ['{"enabled":true,"module":"other"}', $this->chain()]);
        } finally {
            $this->connection->executeStatement(self::UPDATE_TRIGGER);
        }

        $result = $this->verifier()->verify($this->chain())[0];
        self::assertSame(3, $result['brokenAt']);
        self::assertSame('content changed', $result['problem']);

        $tester = new CommandTester(new Application(self::$kernel ?? throw new LogicException())->find('app:audit:verify'));
        self::assertSame(1, $tester->execute(['--tenant' => $this->chain()]));
        self::assertStringContainsString('BROKEN at sequence 3', $tester->getDisplay());
    }

    public function testVerifyFindsARemovedEntry(): void
    {
        $this->write(3);
        $this->connection->executeStatement('SET @workplace_audit_purge = 1');
        $this->connection->executeStatement('DELETE FROM audit_event WHERE chain = ? AND sequence = 2', [$this->chain()]);
        $this->connection->executeStatement('SET @workplace_audit_purge = NULL');

        $result = $this->verifier()->verify($this->chain())[0];

        self::assertSame(2, $result['brokenAt']);
        self::assertSame('missing entry', $result['problem']);
    }

    public function testRetentionPurgeKeepsTheRestVerifiable(): void
    {
        $this->write(3);
        $this->connection->executeStatement('SET @workplace_audit_purge = 1');
        // Only a backdated row can be old enough; the purge works on whole prefixes.
        $this->connection->executeStatement('DROP TRIGGER audit_event_no_update');
        try {
            $this->connection->executeStatement('UPDATE audit_event SET occurred_at = occurred_at - INTERVAL 3 YEAR WHERE chain = ? AND sequence <= 2', [$this->chain()]);
        } finally {
            $this->connection->executeStatement(self::UPDATE_TRIGGER);
            $this->connection->executeStatement('SET @workplace_audit_purge = NULL');
        }

        self::getContainer()->get(AuditChainRepository::class)->purgeBefore(new DateTimeImmutable('-2 years'));

        self::assertEquals([3], $this->connection->fetchFirstColumn('SELECT sequence FROM audit_event WHERE chain = ?', [$this->chain()]));
        self::assertEquals(2, $this->connection->fetchOne('SELECT anchor_sequence FROM audit_chain_head WHERE chain = ?', [$this->chain()]));
        self::assertNull($this->connection->fetchOne('SELECT @workplace_audit_purge'));

        // The backdating changed the content of rows 1–2, which are now gone; row 3 still links to row 2's stored hash.
        $this->write(1);
        $result = $this->verifier()->verify($this->chain())[0];
        self::assertNull($result['brokenAt'], $result['problem'] ?? '');
        self::assertSame(2, $result['entries']);
    }

    public function testARolledBackTransactionLeavesNoEntry(): void
    {
        try {
            $this->connection->transactional(function (): never {
                $this->write(1);

                throw new RuntimeException('roll back');
            });
        } catch (RuntimeException) {
        }

        self::assertEquals(0, $this->connection->fetchOne('SELECT COUNT(*) FROM audit_event WHERE chain = ?', [$this->chain()]));
    }

    public function testParallelWritersDoNotForkTheChain(): void
    {
        $processes = [];
        for ($i = 0; $i < 4; ++$i) {
            $process = proc_open([\PHP_BINARY, \dirname(__DIR__, 3).'/bin/console', 'app:test:write-audit-entries', $this->chain(), '15', '--env=test'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            self::assertIsResource($process);
            $processes[] = [$process, $pipes];
        }

        foreach ($processes as [$process, $pipes]) {
            $errors = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            self::assertSame(0, proc_close($process), (string) $errors);
        }

        self::assertEquals(range(1, 60), $this->connection->fetchFirstColumn('SELECT sequence FROM audit_event WHERE chain = ? ORDER BY sequence', [$this->chain()]));
        self::assertNull($this->verifier()->verify($this->chain())[0]['brokenAt']);
    }

    private function write(int $count): void
    {
        for ($i = 0; $i < $count; ++$i) {
            $this->audit->record(AuditAction::EntitlementChanged, ['module' => 'probe', 'enabled' => true], chain: $this->tenant, actor: AuditActor::system());
        }
    }

    private function chain(): string
    {
        return $this->tenant->toString();
    }

    private function verifier(): AuditChainVerifier
    {
        return self::getContainer()->get(AuditChainVerifier::class);
    }
}
