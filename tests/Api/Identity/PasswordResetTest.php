<?php

declare(strict_types=1);

namespace App\Tests\Api\Identity;

use App\Identity\Application\Api\SecurityPolicy;
use App\Tenant\Application\Settings\TenantSecurityPolicy;
use App\Tests\Fixtures\Http\HibpMockResponses;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mime\Email;

#[Group('regression')]
#[Group('step-01')]
final class PasswordResetTest extends WebTestCase
{
    use SignsInThroughTheApi;

    private const string NEW_PASSWORD = 'Herbst-Wind-über-Feldern';

    protected function tearDown(): void
    {
        HibpMockResponses::$unreachable = false;
        parent::tearDown();
    }

    public function testForgotAlwaysAnswers202AndMailsOnlyRealAccounts(): void
    {
        $this->forgot('nobody-'.bin2hex(random_bytes(4)).'@example.test');
        self::assertResponseStatusCodeSame(202);
        self::assertEmailCount(0);

        [$email] = $this->account();
        $this->forgot($email);
        self::assertResponseStatusCodeSame(202);
        self::assertQueuedEmailCount(1);

        $message = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $message);
        self::assertSame('Passwort zurücksetzen', $message->getSubject());
        self::assertEmailAddressContains($message, 'To', $email);
        self::assertStringContainsString('30 Minuten', (string) $message->getTextBody());
    }

    public function testResetChangesThePasswordAndEndsEverySession(): void
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);
        $oldSession = $this->sessionCookie();
        self::assertNotNull($oldSession);
        $this->client->getCookieJar()->clear();

        $token = $this->requestToken($email);
        $this->reset($token, self::NEW_PASSWORD);
        self::assertResponseStatusCodeSame(204);

        $this->client->getCookieJar()->set($oldSession);
        $this->client->request('GET', '/api/v1/me');
        self::assertResponseStatusCodeSame(401);
        self::assertSame('password_changed', $this->lastSessionColumn('end_reason'));

        $this->client->getCookieJar()->clear();
        $this->login($email, self::PASSWORD);
        self::assertResponseStatusCodeSame(401);
        $this->login($email, self::NEW_PASSWORD);
        self::assertResponseIsSuccessful();
    }

    public function testLinkWorksOnlyOnce(): void
    {
        [$email] = $this->account();
        $token = $this->requestToken($email);

        $this->reset($token, self::NEW_PASSWORD);
        self::assertResponseStatusCodeSame(204);
        $this->reset($token, 'ein anderes Passwort für den Test');

        self::assertResponseStatusCodeSame(422);
        self::assertSame('token', $this->field('violations.0.field'));
        self::assertSame('validation.reset_token.invalid', $this->field('violations.0.translationKey'));
    }

    public function testNewLinkCancelsTheOlderOne(): void
    {
        [$email] = $this->account();
        $first = $this->requestToken($email);
        $second = $this->requestToken($email);

        $this->reset($first, self::NEW_PASSWORD);
        self::assertResponseStatusCodeSame(422);
        $this->reset($second, self::NEW_PASSWORD);
        self::assertResponseStatusCodeSame(204);
    }

    public function testExpiredLinkIsRejected(): void
    {
        [$email] = $this->account();
        $token = $this->requestToken($email);
        $this->connection()->executeStatement('UPDATE identity_password_reset_token SET expires_at = UTC_TIMESTAMP() - INTERVAL 1 MINUTE WHERE token_hash = ?', [hash('sha256', $token)]);

        $this->reset($token, self::NEW_PASSWORD);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('token', $this->field('violations.0.field'));
    }

    public function testOnlyTheHashOfTheTokenIsStored(): void
    {
        [$email] = $this->account();
        $token = $this->requestToken($email);

        self::assertEquals(0, $this->connection()->fetchOne('SELECT COUNT(*) FROM identity_password_reset_token WHERE token_hash = ?', [$token]));
        self::assertEquals(1, $this->connection()->fetchOne('SELECT COUNT(*) FROM identity_password_reset_token WHERE token_hash = ?', [hash('sha256', $token)]));
    }

    public function testPasswordPolicyApplies(): void
    {
        [$email] = $this->account();
        $token = $this->requestToken($email);

        $this->reset($token, 'zu-kurz');
        self::assertResponseStatusCodeSame(422);
        self::assertSame('validation.password.too_short', $this->field('violations.0.translationKey'));

        $this->reset($token, HibpMockResponses::BREACHED[0]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('validation.password.breached', $this->field('violations.0.translationKey'));

        $this->reset($token, self::NEW_PASSWORD);
        self::assertResponseStatusCodeSame(204, 'A rejected password must not use the link up.');
    }

    public function testBreachCheckCanBeSwitchedOffByTheTenant(): void
    {
        [$email, $created] = $this->account();
        self::getContainer()->get(TenantSecurityPolicy::class)->save($created->tenantId, new SecurityPolicy(breachedPasswordCheck: false));
        self::getContainer()->get(EntityManagerInterface::class)->flush();

        $this->reset($this->requestToken($email), HibpMockResponses::BREACHED[0]);

        self::assertResponseStatusCodeSame(204);
    }

    public function testUnreachableBreachServiceDoesNotBlockTheReset(): void
    {
        HibpMockResponses::$unreachable = true;
        [$email] = $this->account();

        $this->reset($this->requestToken($email), HibpMockResponses::BREACHED[0]);

        self::assertResponseStatusCodeSame(204);
    }

    public function testForgotIsRateLimitedPerAddress(): void
    {
        $email = 'reset-limit-'.bin2hex(random_bytes(4)).'@example.test';
        for ($i = 0; $i < 3; ++$i) {
            $this->forgot($email);
            self::assertResponseStatusCodeSame(202);
        }

        $this->forgot($email);
        self::assertResponseStatusCodeSame(429);
        self::assertGreaterThan(0, (int) $this->client->getResponse()->headers->get('Retry-After'));
    }

    private function forgot(string $email): void
    {
        $this->client->jsonRequest('POST', '/api/v1/auth/password/forgot', ['email' => $email], ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
    }

    private function reset(string $token, string $password): void
    {
        $this->client->jsonRequest('POST', '/api/v1/auth/password/reset', ['token' => $token, 'password' => $password], ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
    }

    private function requestToken(string $email): string
    {
        $this->forgot($email);
        self::assertResponseStatusCodeSame(202);
        // The message logger keeps the messages of earlier requests, so take the last one.
        $messages = self::getMailerMessages();
        $message = end($messages);
        self::assertInstanceOf(Email::class, $message);
        self::assertSame(1, preg_match('#/password/reset\#([A-Za-z0-9_-]{43})#', (string) $message->getTextBody(), $match));

        return $match[1];
    }
}
