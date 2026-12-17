<?php

declare(strict_types=1);

namespace App\Tests\Api\Identity;

use App\Identity\Application\Api\SecurityPolicy;
use App\Identity\Domain\Event\RecoveryCodesRegenerated;
use App\Identity\Domain\Mfa\Base32;
use App\Identity\Domain\Mfa\Totp;
use App\Tenant\Application\Settings\TenantSecurityPolicy;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

#[Group('regression')]
#[Group('step-01')]
final class MfaTest extends WebTestCase
{
    use SignsInThroughTheApi;

    public function testEnrolmentActivatesOnlyWithAValidCode(): void
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);

        $secret = $this->startEnrolment();
        self::assertStringStartsWith('data:image/svg+xml;base64,', $this->text('qrCode'));
        self::assertStringStartsWith('otpauth://totp/Workplace:', $this->text('provisioningUri'));

        $this->post('/api/v1/me/mfa/totp/confirm', ['code' => '000000']);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('https://workplace.ydevs.de/problems/mfa-invalid-code', $this->field('type'));

        $this->post('/api/v1/me/mfa/totp/confirm', ['code' => $this->code($secret, -1)]);
        self::assertResponseIsSuccessful();
        $codes = $this->field('recoveryCodes');
        self::assertIsArray($codes);
        self::assertCount(10, $codes);

        $this->client->request('GET', '/api/v1/me/mfa');
        self::assertSame(['enabled' => true, 'recoveryCodesLeft' => 10], $this->json());

        $this->post('/api/v1/me/mfa/totp', []);
        self::assertResponseStatusCodeSame(409);
    }

    public function testSecretIsStoredEncrypted(): void
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);
        $secret = $this->startEnrolment();

        $stored = $this->connection()->fetchOne('SELECT encrypted_secret FROM identity_mfa_totp ORDER BY created_at DESC, id DESC LIMIT 1');
        self::assertIsString($stored);
        self::assertStringStartsWith('v2.', $stored);
        self::assertStringNotContainsString(Base32::encode($secret), $stored);
    }

    public function testSignInNeedsTheSecondFactor(): void
    {
        [$email, $secret] = $this->accountWithMfa();

        $this->login($email, self::PASSWORD);
        self::assertResponseIsSuccessful();
        self::assertSame('mfa_required', $this->field('status'));

        $this->client->request('GET', '/api/v1/me');
        self::assertResponseStatusCodeSame(403, 'A session waiting for MFA has no access.');

        $this->verify('999999');
        self::assertResponseStatusCodeSame(422);

        $before = $this->sessionCookie()?->getValue();
        $this->verify($this->code($secret, 0));
        self::assertResponseIsSuccessful();
        self::assertSame('authenticated', $this->field('status'));
        self::assertNotSame($before, $this->sessionCookie()?->getValue(), 'The session ID changes after MFA.');
        self::assertEquals(1, $this->lastSessionColumn('mfa_passed'));

        $this->client->request('GET', '/api/v1/me');
        self::assertResponseIsSuccessful();
    }

    public function testAUsedCodeCannotBeReplayed(): void
    {
        [$email, $secret] = $this->accountWithMfa();
        $code = $this->code($secret, 0);

        $this->login($email, self::PASSWORD);
        $this->verify($code);
        self::assertResponseIsSuccessful();

        $this->client->getCookieJar()->clear();
        $this->login($email, self::PASSWORD);
        $this->verify($code);
        self::assertResponseStatusCodeSame(422);
    }

    public function testRecoveryCodeWorksOnce(): void
    {
        [$email, , $codes] = $this->accountWithMfa();

        $this->login($email, self::PASSWORD);
        $this->verify(strtoupper($codes[0]));
        self::assertResponseIsSuccessful();

        $this->client->getCookieJar()->clear();
        $this->login($email, self::PASSWORD);
        $this->verify($codes[0]);
        self::assertResponseStatusCodeSame(422);
        $this->verify($codes[1]);
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/api/v1/me/mfa');
        self::assertSame(8, $this->field('recoveryCodesLeft'));
    }

    public function testFiveWrongCodesEndTheSignIn(): void
    {
        [$email, $secret] = $this->accountWithMfa();
        $this->login($email, self::PASSWORD);

        for ($i = 0; $i < 4; ++$i) {
            $this->verify('000000');
            self::assertResponseStatusCodeSame(422);
        }

        $this->verify('000000');
        self::assertResponseStatusCodeSame(429);
        self::assertSame('https://workplace.ydevs.de/problems/mfa-attempts-exceeded', $this->field('type'));
        self::assertResponseHeaderSame('Retry-After', '1');
        self::assertSame('mfa_failed', $this->lastSessionColumn('end_reason'));

        $this->verify($this->code($secret, 0));
        self::assertContains($this->client->getResponse()->getStatusCode(), [401, 403], 'A correct code after the limit must not sign in.');
    }

    public function testDisablingNeedsARecentPassword(): void
    {
        [$email] = $this->accountWithMfaSignedIn();

        $this->client->request('DELETE', '/api/v1/me/mfa/totp', server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(403);
        self::assertSame('https://workplace.ydevs.de/problems/reauthentication-required', $this->field('type'));

        $this->post('/api/v1/auth/reauthenticate', ['password' => 'wrong password']);
        self::assertResponseStatusCodeSame(401);

        $this->post('/api/v1/auth/reauthenticate', ['password' => self::PASSWORD]);
        self::assertResponseStatusCodeSame(204);
        $this->client->request('DELETE', '/api/v1/me/mfa/totp', server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(204);

        $this->client->getCookieJar()->clear();
        $this->login($email, self::PASSWORD);
        self::assertSame('authenticated', $this->field('status'));
    }

    public function testReauthenticationExpiresAfterTenMinutes(): void
    {
        $this->accountWithMfaSignedIn();
        $this->post('/api/v1/auth/reauthenticate', ['password' => self::PASSWORD]);
        $this->connection()->executeStatement('UPDATE identity_user_session SET reauthenticated_at = UTC_TIMESTAMP() - INTERVAL 11 MINUTE ORDER BY id DESC LIMIT 1');

        $this->post('/api/v1/me/mfa/recovery-codes', []);

        self::assertResponseStatusCodeSame(403);
    }

    public function testNewRecoveryCodesReplaceTheOldOnes(): void
    {
        [$email, , $oldCodes] = $this->accountWithMfaSignedIn();
        $this->post('/api/v1/auth/reauthenticate', ['password' => self::PASSWORD]);

        $this->post('/api/v1/me/mfa/recovery-codes', []);
        self::assertResponseIsSuccessful();
        $newCodes = $this->field('recoveryCodes');
        self::assertIsArray($newCodes);
        self::assertCount(10, $newCodes);
        self::assertSame(RecoveryCodesRegenerated::class, $this->connection()->fetchOne('SELECT type FROM outbox_message WHERE type = ? ORDER BY created_at DESC LIMIT 1', [RecoveryCodesRegenerated::class]));

        $this->client->getCookieJar()->clear();
        $this->login($email, self::PASSWORD);
        $this->verify($oldCodes[0]);
        self::assertResponseStatusCodeSame(422);
        self::assertIsString($newCodes[0]);
        $this->verify($newCodes[0]);
        self::assertResponseIsSuccessful();
    }

    public function testAdminsMustEnrolMfaWhenTheTenantRequiresIt(): void
    {
        [$email, $tenant] = $this->account();
        [$employeeEmail] = $this->addMember($tenant, 'employee');
        self::getContainer()->get(TenantSecurityPolicy::class)->save($tenant->tenantId, new SecurityPolicy(mfaRequiredForAdmins: true));
        self::getContainer()->get(EntityManagerInterface::class)->flush();

        $this->login($employeeEmail, self::PASSWORD);
        self::assertSame('authenticated', $this->field('status'), 'The policy applies to administrative permissions only.');
        $this->client->getCookieJar()->clear();

        $this->login($email, self::PASSWORD);
        self::assertSame('mfa_enrolment_required', $this->field('status'));
        $this->client->request('GET', '/api/v1/me');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/api/v1/roles');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/api/v1/me/mfa');
        self::assertResponseIsSuccessful();

        $before = $this->sessionCookie()?->getValue();
        $secret = $this->startEnrolment();
        $this->post('/api/v1/me/mfa/totp/confirm', ['code' => $this->code($secret, -1)]);
        self::assertResponseIsSuccessful();
        self::assertCount(10, (array) $this->field('recoveryCodes'));
        self::assertNotSame($before, $this->sessionCookie()?->getValue());

        $this->client->request('GET', '/api/v1/roles');
        self::assertResponseIsSuccessful('After enrolment the session is a full one.');
    }

    public function testRecoveryCodesAreStoredOnlyAsKeyedHashes(): void
    {
        [, , $codes] = $this->accountWithMfa();
        $plain = str_replace('-', '', $codes[0]);

        self::assertEquals(0, $this->connection()->fetchOne('SELECT COUNT(*) FROM identity_recovery_code WHERE code_hash IN (?, ?, ?)', [$codes[0], $plain, hash('sha256', $plain)]));
    }

    /**
     * @return array{string, string, list<string>}
     */
    private function accountWithMfa(): array
    {
        [$email, $secret, $codes] = $this->accountWithMfaSignedIn();
        $this->client->request('POST', '/api/v1/auth/logout', server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        $this->client->getCookieJar()->clear();
        // The confirmation used the previous step; give the next sign-in a fresh one.
        $this->connection()->executeStatement('UPDATE identity_mfa_totp SET last_used_step = last_used_step - 1 ORDER BY created_at DESC, id DESC LIMIT 1');

        return [$email, $secret, $codes];
    }

    /**
     * @return array{string, string, list<string>}
     */
    private function accountWithMfaSignedIn(): array
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);
        $secret = $this->startEnrolment();
        $this->post('/api/v1/me/mfa/totp/confirm', ['code' => $this->code($secret, -1)]);
        self::assertResponseIsSuccessful();
        $codes = array_values(array_filter((array) $this->field('recoveryCodes'), is_string(...)));

        return [$email, $secret, $codes];
    }

    private function startEnrolment(): string
    {
        $this->post('/api/v1/me/mfa/totp', []);
        self::assertResponseStatusCodeSame(201);
        parse_str((string) parse_url($this->text('provisioningUri'), \PHP_URL_QUERY), $query);
        self::assertIsString($query['secret'] ?? null);

        return Base32::decode($query['secret']);
    }

    private function text(string $path): string
    {
        $value = $this->field($path);
        self::assertIsString($value);

        return $value;
    }

    private function code(string $secret, int $offset): string
    {
        return Totp::code($secret, Totp::step(time()) + $offset);
    }

    private function verify(string $code): void
    {
        $this->post('/api/v1/auth/mfa/verify', ['code' => $code]);
    }

    /**
     * @param array<string, string> $body
     */
    private function post(string $path, array $body): void
    {
        $this->client->jsonRequest('POST', $path, $body, ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
    }
}
