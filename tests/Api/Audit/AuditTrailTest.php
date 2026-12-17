<?php

declare(strict_types=1);

namespace App\Tests\Api\Audit;

use App\Audit\Application\AuditChainVerifier;
use App\Identity\Domain\Mfa\Base32;
use App\Identity\Domain\Mfa\Totp;
use App\Tests\Api\Identity\SignsInThroughTheApi;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Every Step 01 action leaves an audit entry, and no entry holds a password,
 * code, token, e-mail address or full IP address (S01-B32, S01-S10).
 */
#[Group('regression')]
#[Group('step-01')]
final class AuditTrailTest extends WebTestCase
{
    use SignsInThroughTheApi;

    public function testTenantChainRecordsTheMemberActions(): void
    {
        [$email, $tenant] = $this->account();
        [, $employeeMembership] = $this->addMember($tenant, 'employee');
        $this->client->setServerParameter('REMOTE_ADDR', '203.0.113.77');
        $this->login($email, self::PASSWORD);

        $this->send('POST', '/api/v1/roles', ['name' => 'Extern', 'permissions' => ['audit.event.view']]);
        $roleId = $this->field('id');
        self::assertIsString($roleId);
        $this->send('PATCH', '/api/v1/roles/'.$roleId, ['permissions' => ['audit.event.view', 'tenant.role.view']]);
        $this->send('PUT', '/api/v1/memberships/'.$employeeMembership.'/roles', ['roleIds' => [$roleId]]);
        $this->send('PUT', '/api/v1/tenant/entitlements', ['modules' => ['probe' => true]]);

        $this->send('POST', '/api/v1/me/mfa/totp', []);
        $uri = $this->field('provisioningUri');
        self::assertIsString($uri);
        parse_str((string) parse_url($uri, \PHP_URL_QUERY), $query);
        self::assertIsString($query['secret'] ?? null);
        $secret = Base32::decode($query['secret']);
        $this->send('POST', '/api/v1/me/mfa/totp/confirm', ['code' => Totp::code($secret, Totp::step(time()) - 1)]);
        $this->send('POST', '/api/v1/auth/reauthenticate', ['password' => self::PASSWORD]);
        $this->send('POST', '/api/v1/me/mfa/recovery-codes', []);
        $this->send('DELETE', '/api/v1/me/mfa/totp', []);
        $this->send('DELETE', '/api/v1/me/sessions', []);
        $this->send('POST', '/api/v1/auth/logout', []);

        $entries = $this->entries($tenant->tenantId->toString());
        self::assertSame([
            'tenant.created',
            'login.succeeded',
            'role.created',
            'role.changed',
            'role.assigned',
            'role.removed',
            'entitlement.changed',
            'mfa.enabled',
            'mfa.recovery_codes_regenerated',
            'mfa.disabled',
            'session.revoked',
            'logout',
        ], array_column($entries, 'action'));

        $byAction = array_column($entries, null, 'action');
        self::assertSame(['ipPrefix' => '203.0.113.0/24', 'mfaPending' => false, 'userAgentFamily' => 'Firefox on Linux'], $byAction['login.succeeded']['metadata']);
        self::assertSame(['name' => 'Extern', 'permissionsAdded' => ['tenant.role.view'], 'permissionsRemoved' => []], $byAction['role.changed']['metadata']);
        self::assertSame('member', $byAction['role.created']['actor_type']);
        self::assertNull(self::getContainer()->get(AuditChainVerifier::class)->verify($tenant->tenantId->toString())[0]['brokenAt']);

        $this->assertNoSecrets($entries, [$email, self::PASSWORD, '203.0.113.77']);
    }

    public function testFailedLoginsAndResetsGoToThePlatformChain(): void
    {
        [$email] = $this->account();
        $before = $this->platformSequence();

        $this->login($email, 'falsches Passwort');
        $this->login('niemand-'.bin2hex(random_bytes(3)).'@example.test', 'x');

        $this->login($email, self::PASSWORD);
        $platform = $this->entries('platform', $before);
        $access = array_values(array_filter($platform, static fn (array $entry): bool => 'platform.access' === $entry['action']));
        self::assertNotEmpty($access, 'A login without tenant URL reads memberships across tenants and is audited.');

        $failed = array_values(array_filter($platform, static fn (array $entry): bool => 'login.failed' === $entry['action']));
        self::assertCount(2, $failed);
        self::assertSame('anonymous', $failed[0]['actor_type']);
        $first = $failed[0]['metadata'];
        $second = $failed[1]['metadata'];
        self::assertIsArray($first);
        self::assertIsArray($second);
        self::assertSame('wrong_password', $first['reason'] ?? null);
        self::assertSame('unknown_account', $second['reason'] ?? null);
        self::assertIsString($first['identifierHash'] ?? null);
        self::assertMatchesRegularExpression('/^[0-9a-f]{16}$/', $first['identifierHash']);
        $this->assertNoSecrets($failed, [$email, 'falsches Passwort']);
    }

    /**
     * @param list<array<string, mixed>> $entries
     * @param list<string>               $secrets
     */
    private function assertNoSecrets(array $entries, array $secrets): void
    {
        $dump = json_encode($entries, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
        foreach ($secrets as $secret) {
            self::assertStringNotContainsString($secret, $dump);
        }

        self::assertDoesNotMatchRegularExpression('/@example\.test/', $dump);
    }

    private function platformSequence(): int
    {
        $sequence = $this->connection()->fetchOne("SELECT COALESCE(MAX(sequence), 0) FROM audit_event WHERE chain = 'platform'");
        self::assertTrue(is_numeric($sequence));

        return (int) $sequence;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function entries(string $chain, int $afterSequence = 0): array
    {
        $rows = $this->connection()->fetchAllAssociative('SELECT action, actor_type, metadata FROM audit_event WHERE chain = ? AND sequence > ? ORDER BY sequence', [$chain, $afterSequence]);

        return array_map(static function (array $row): array {
            self::assertIsString($row['metadata']);
            $row['metadata'] = json_decode($row['metadata'], true, 16, \JSON_THROW_ON_ERROR);

            return $row;
        }, $rows);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function send(string $method, string $path, array $body): void
    {
        $this->client->jsonRequest($method, $path, $body, ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertLessThan(300, $this->client->getResponse()->getStatusCode(), $method.' '.$path.': '.$this->client->getResponse()->getContent());
    }
}
