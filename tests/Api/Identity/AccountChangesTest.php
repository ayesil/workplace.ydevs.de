<?php

declare(strict_types=1);

namespace App\Tests\Api\Identity;

use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

#[Group('regression')]
#[Group('step-01')]
final class AccountChangesTest extends WebTestCase
{
    use SignsInThroughTheApi;

    private const string NEW_PASSWORD = 'Winter-Licht-am-Fenster';

    public function testListsAndSwitchesTheActiveTenant(): void
    {
        [$email, $first] = $this->account();
        [, $second] = $this->account($email);
        [, $foreign] = $this->account();
        $this->login($email, self::PASSWORD);

        $this->client->request('GET', '/api/v1/me/memberships');
        $items = $this->field('items');
        self::assertIsArray($items);
        self::assertCount(2, $items);
        $current = array_values(array_filter($items, static fn (mixed $item): bool => \is_array($item) && true === $item['current']));
        self::assertCount(1, $current);
        self::assertIsArray($current[0]);
        self::assertSame($first->tenantId->toString(), $current[0]['tenantId']);

        $before = $this->sessionCookie()?->getValue();
        $this->send('POST', '/api/v1/me/active-membership', ['tenantId' => $second->tenantId->toString()]);
        self::assertResponseIsSuccessful();
        self::assertSame('authenticated', $this->field('status'));
        self::assertNotSame($before, $this->sessionCookie()?->getValue());

        $this->client->request('GET', '/api/v1/me');
        self::assertSame($second->tenantId->toString(), $this->field('tenant.id'));
        self::assertEquals(1, $this->connection()->fetchOne("SELECT COUNT(*) FROM identity_user_session WHERE tenant_id = UNHEX(?) AND end_reason = 'tenant_switched'", [str_replace('-', '', $first->tenantId->toString())]));
        self::assertEquals(1, $this->connection()->fetchOne("SELECT COUNT(*) FROM audit_event WHERE chain = ? AND action = 'tenant.switched'", [$second->tenantId->toString()]));

        $this->send('POST', '/api/v1/me/active-membership', ['tenantId' => $foreign->tenantId->toString()]);
        self::assertResponseStatusCodeSame(404);
    }

    public function testPasswordChangeNeedsReauthenticationAndEndsOtherSessions(): void
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);
        $other = $this->sessionCookie();
        $this->client->getCookieJar()->clear();
        $this->login($email, self::PASSWORD);
        $current = $this->sessionCookie();

        $this->send('POST', '/api/v1/me/password', ['password' => self::NEW_PASSWORD]);
        self::assertResponseStatusCodeSame(403);
        self::assertSame('https://workplace.ydevs.de/problems/reauthentication-required', $this->field('type'));

        $this->send('POST', '/api/v1/auth/reauthenticate', ['password' => self::PASSWORD]);
        $this->send('POST', '/api/v1/me/password', ['password' => 'kurz']);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('validation.password.too_short', $this->field('violations.0.translationKey'));

        $this->send('POST', '/api/v1/me/password', ['password' => self::NEW_PASSWORD]);
        self::assertResponseStatusCodeSame(204);
        $this->client->request('GET', '/api/v1/me');
        self::assertResponseIsSuccessful('The current session stays.');

        self::assertNotNull($other);
        $this->client->getCookieJar()->clear();
        $this->client->getCookieJar()->set($other);
        $this->client->request('GET', '/api/v1/me');
        self::assertResponseStatusCodeSame(401);

        $this->client->getCookieJar()->clear();
        $this->login($email, self::NEW_PASSWORD);
        self::assertResponseIsSuccessful();
        self::assertNotNull($current);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function send(string $method, string $path, array $body): void
    {
        $this->client->jsonRequest($method, $path, $body, ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
    }
}
