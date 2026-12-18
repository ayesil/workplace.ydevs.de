<?php

declare(strict_types=1);

namespace App\Tests\Api\Organisation;

use App\Organisation\Application\Privacy\AnonymiseLeaversTask;
use App\Organisation\Application\Privacy\BuildSubjectExportsTask;
use App\Organisation\Domain\Privacy\ErasureReport;
use App\Organisation\Domain\Privacy\SubjectExport;
use App\Shared\Application\Tenancy\TenantContext;
use App\Tenant\Domain\Event\MembershipAnonymised;
use App\Tests\Api\Identity\SignsInThroughTheApi;
use App\Tests\Integration\Tenancy\CoversTenantIsolation;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;
use ZipArchive;

/** Registry, export and erasure of one person's data (S03-B16–B19, S03-S07). */
#[Group('api')]
#[Group('regression')]
#[Group('step-03')]
#[CoversTenantIsolation(ErasureReport::class)]
#[CoversTenantIsolation(SubjectExport::class)]
final class PrivacyTest extends WebTestCase
{
    use SignsInThroughTheApi;
    use UsesOrganisationApi;

    /** Transport tables: relayed outbox rows and PHP sessions expire on their own schedule (spec §9). */
    private const array NOT_SEARCHED = ['outbox_message', 'messenger_messages', 'http_session', 'audit_event', 'doctrine_migration_versions'];

    public function testTheRegistryListsFieldsWithTheirExemptions(): void
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);

        $this->client->request('GET', '/api/v1/privacy/registry');
        self::assertResponseIsSuccessful();
        $rows = $this->rows('items');
        self::assertContains(['module' => 'organisation', 'entity' => 'OrgProfile', 'field' => 'jobTitle', 'category' => 'employment', 'retention' => 'until the membership is anonymised', 'exportExemption' => null, 'erasureExemption' => null], $rows);
        $audit = array_values(array_filter($rows, static fn (array $row): bool => 'AuditEvent' === $row['entity']));
        self::assertNotEmpty($audit);
        self::assertIsString($audit[0]['erasureExemption']);
    }

    public function testErasureRemovesEveryTraceOfTheAccountButKeepsTheMembershipRow(): void
    {
        [$ownerEmail, $tenant] = $this->account();
        [$workerEmail, $worker] = $this->addMember($tenant, 'employee');
        [, $colleague] = $this->addMember($tenant, 'employee');
        $marker = 'MRK'.strtoupper(bin2hex(random_bytes(4)));

        $this->login($workerEmail, self::PASSWORD);
        $this->client->request('GET', '/api/v1/me');
        $userId = $this->text('user.id');

        $this->login($ownerEmail, self::PASSWORD);
        $team = $this->create('teams', ['name' => 'Montage']);
        $this->send('PATCH', '/api/v1/organisation/users/'.$worker, ['jobTitle' => 'Job '.$marker, 'personnelNumber' => $marker]);
        self::assertResponseIsSuccessful();
        $this->send('PATCH', '/api/v1/organisation/users/'.$colleague, ['managerMembershipId' => $worker]);
        $this->send('PUT', '/api/v1/organisation/teams/'.$team.'/members', ['membershipIds' => [$worker, $colleague]]);

        $erase = fn (string $confirmation) => $this->send('POST', '/api/v1/privacy/subjects/'.$worker.'/erasure', ['confirmation' => $confirmation, 'reason' => 'Art. 17 request of 2026-12-18']);
        $erase('Test employee');
        self::assertResponseStatusCodeSame(403);
        self::assertSame('https://workplace.ydevs.de/problems/reauthentication-required', $this->field('type'));

        $this->send('POST', '/api/v1/auth/reauthenticate', ['password' => self::PASSWORD]);
        self::assertResponseIsSuccessful();
        $erase('Test employee');
        self::assertResponseStatusCodeSame(409, 'Only deactivated people can be erased.');

        $this->send('POST', '/api/v1/organisation/users/'.$worker.'/deactivate', []);
        self::assertResponseIsSuccessful();
        $erase('Test employe');
        self::assertResponseStatusCodeSame(422);
        self::assertSame('https://workplace.ydevs.de/problems/erasure-confirmation-mismatch', $this->field('type'));

        $erase('Test employee');
        self::assertResponseStatusCodeSame(201);
        self::assertSame('request', $this->field('trigger'));
        self::assertGreaterThan(0, $this->field('counts.organisation'));
        self::assertEquals(['trigger' => 'request', 'rows' => array_sum((array) $this->field('counts'))], $this->lastAudit($tenant->tenantId->toString(), 'privacy.erasure_executed'));

        self::assertSame([], $this->tablesContaining($marker), 'Profile and personnel number are gone.');
        self::assertSame([], $this->tablesContaining($workerEmail));
        self::assertSame([], $this->tablesContainingId($userId), 'No table links to the account any more.');
        self::assertSame('removed', $this->connection()->fetchOne('SELECT status FROM tenant_membership WHERE id = UNHEX(?)', [str_replace('-', '', $worker)]));
        self::assertEquals(1, $this->connection()->fetchOne('SELECT COUNT(*) FROM outbox_message WHERE type = ? AND tenant_id = UNHEX(?)', [MembershipAnonymised::class, str_replace('-', '', $tenant->tenantId->toString())]));

        $this->client->request('GET', '/api/v1/organisation/users/'.$colleague);
        self::assertNull($this->field('managerMembershipId'));
        $this->client->request('GET', '/api/v1/privacy/erasures');
        self::assertSame([$worker], array_column($this->rows('items'), 'membershipId'));

        $this->client->jsonRequest('POST', '/api/v1/auth/login', ['identifier' => $workerEmail, 'password' => self::PASSWORD], ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(401);
    }

    public function testAnExportIsBuiltEncryptedAndDownloadedOnce(): void
    {
        [$ownerEmail, $tenant] = $this->account();
        [$workerEmail, $worker] = $this->addMember($tenant, 'employee');
        $marker = 'MRK'.strtoupper(bin2hex(random_bytes(4)));

        $this->login($ownerEmail, self::PASSWORD);
        $this->send('PATCH', '/api/v1/organisation/users/'.$worker, ['jobTitle' => 'Job '.$marker]);
        $this->send('POST', '/api/v1/privacy/subjects/'.$worker.'/exports', []);
        self::assertResponseStatusCodeSame(202);
        self::assertSame('queued', $this->field('status'));
        $id = $this->text('id');
        self::assertEquals(['exportId' => $id], $this->lastAudit($tenant->tenantId->toString(), 'privacy.export_requested'));

        $this->send('POST', '/api/v1/privacy/exports/'.$id.'/link', []);
        $this->client->request('GET', $this->text('url'));
        self::assertResponseStatusCodeSame(409);
        self::assertSame('https://workplace.ydevs.de/problems/export-not-ready', $this->field('type'));

        $container = self::getContainer();
        $container->get(TenantContext::class)->reset();
        $container->get(ManagerRegistry::class)->resetManager();
        self::assertGreaterThanOrEqual(1, $container->get(BuildSubjectExportsTask::class)()['built']);
        $container->get(TenantContext::class)->reset();

        $stored = $container->get('default.storage')->read('privacy-exports/'.$tenant->tenantId->toString().'/'.$id.'.bin');
        self::assertStringNotContainsString($marker, $stored, 'Encrypted at rest.');
        self::assertStringStartsNotWith('PK', $stored);
        $mails = array_filter(self::getMailerMessages(), static fn (RawMessage $message): bool => $message instanceof Email && $ownerEmail === ($message->getTo()[0] ?? null)?->getAddress());
        self::assertCount(1, $mails, 'The requester hears that the export is ready.');

        $this->client->request('GET', '/api/v1/privacy/exports');
        self::assertSame('ready', $this->field('items.0.status'));
        $this->client->request('GET', '/api/v1/privacy/exports/'.$id.'/download');
        self::assertResponseStatusCodeSame(404, 'Only with a signed link.');

        $this->send('POST', '/api/v1/privacy/exports/'.$id.'/link', []);
        $url = $this->text('url');
        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/zip');
        $files = $this->unzip($this->client->getInternalResponse()->getContent());
        self::assertArrayHasKey('README.txt', $files);
        self::assertStringContainsString($marker, $files['organisation.json'] ?? '');
        self::assertStringContainsString($workerEmail, $files['account.json'] ?? '');
        self::assertStringNotContainsString('password', strtolower($files['account.json'] ?? ''));

        $this->client->request('GET', $url);
        self::assertResponseStatusCodeSame(410, 'Single use.');
        self::assertFalse($container->get('default.storage')->fileExists('privacy-exports/'.$tenant->tenantId->toString().'/'.$id.'.bin'));
    }

    public function testTheJobAnonymisesLeaversAfterTheCompanyRetentionPeriod(): void
    {
        [$emailA, $tenantA] = $this->account();
        [, $leaverA] = $this->addMember($tenantA, 'employee');
        [$emailB, $tenantB] = $this->account();
        [, $leaverB] = $this->addMember($tenantB, 'employee');

        $this->login($emailB, self::PASSWORD);
        $this->send('PATCH', '/api/v1/organisation/company', ['anonymiseAfterMonths' => 12]);
        self::assertSame(12, $this->field('anonymiseAfterMonths'));
        $this->send('POST', '/api/v1/organisation/users/'.$leaverB.'/deactivate', []);
        $this->login($emailA, self::PASSWORD);
        $this->send('POST', '/api/v1/organisation/users/'.$leaverA.'/deactivate', []);
        self::assertResponseIsSuccessful();
        foreach ([$leaverA, $leaverB] as $membership) {
            $this->connection()->executeStatement('UPDATE tenant_membership SET suspended_at = UTC_TIMESTAMP() - INTERVAL 7 MONTH WHERE id = UNHEX(?)', [str_replace('-', '', $membership)]);
        }

        $container = self::getContainer();
        $container->get(TenantContext::class)->reset();
        $container->get(ManagerRegistry::class)->resetManager();
        $result = $container->get(AnonymiseLeaversTask::class)();

        self::assertGreaterThanOrEqual(1, $result['anonymised']);
        $status = fn (string $membership): mixed => $this->connection()->fetchOne('SELECT status FROM tenant_membership WHERE id = UNHEX(?)', [str_replace('-', '', $membership)]);
        self::assertSame('removed', $status($leaverA), 'Default period of 6 months is over.');
        self::assertSame('suspended', $status($leaverB), 'Company B keeps data for 12 months.');
        self::assertSame('retention', $this->connection()->fetchOne('SELECT erasure_trigger FROM organisation_erasure_report WHERE subject_membership_id = UNHEX(?)', [str_replace('-', '', $leaverA)]));
    }

    /**
     * @return list<string> table.column with a text value containing $needle
     */
    private function tablesContaining(string $needle): array
    {
        $hits = [];
        foreach ($this->columns("'varchar','text','longtext','json','char'") as [$table, $column]) {
            if ($this->rowCount(\sprintf('SELECT COUNT(*) FROM `%s` WHERE `%s` LIKE ?', $table, $column), ['%'.$needle.'%']) > 0) {
                $hits[] = $table.'.'.$column;
            }
        }

        return $hits;
    }

    /**
     * @return list<string> table.column with the binary or text form of the UUID
     */
    private function tablesContainingId(string $uuid): array
    {
        $hits = $this->tablesContaining($uuid);
        foreach ($this->columns("'binary'") as [$table, $column]) {
            if ($this->rowCount(\sprintf('SELECT COUNT(*) FROM `%s` WHERE `%s` = UNHEX(?)', $table, $column), [str_replace('-', '', $uuid)]) > 0) {
                $hits[] = $table.'.'.$column;
            }
        }

        return $hits;
    }

    /**
     * @return list<array{string, string}>
     */
    private function columns(string $types): array
    {
        $rows = $this->connection()->fetchAllAssociative(
            'SELECT TABLE_NAME AS t, COLUMN_NAME AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND DATA_TYPE IN ('.$types.') ORDER BY t, c',
        );
        $result = [];
        foreach ($rows as $row) {
            $table = $row['t'];
            $column = $row['c'];
            self::assertIsString($table);
            self::assertIsString($column);
            if (!\in_array($table, self::NOT_SEARCHED, true)) {
                $result[] = [$table, $column];
            }
        }

        return $result;
    }

    /**
     * @return array<string, string> file name => content
     */
    private function unzip(string $content): array
    {
        $file = tempnam(sys_get_temp_dir(), 'wp-test-');
        self::assertIsString($file);
        file_put_contents($file, $content);
        $zip = new ZipArchive();
        self::assertTrue($zip->open($file));
        $files = [];
        for ($i = 0; $i < $zip->numFiles; ++$i) {
            $name = $zip->getNameIndex($i);
            $data = false === $name ? false : $zip->getFromName($name);
            if (\is_string($name) && \is_string($data)) {
                $files[$name] = $data;
            }
        }
        $zip->close();
        unlink($file);

        return $files;
    }

    /**
     * @param list<string> $params
     */
    private function rowCount(string $sql, array $params): int
    {
        $count = $this->connection()->fetchOne($sql, $params);
        self::assertIsNumeric($count);

        return (int) $count;
    }
}
