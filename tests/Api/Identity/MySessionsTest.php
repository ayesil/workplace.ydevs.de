<?php

declare(strict_types=1);

namespace App\Tests\Api\Identity;

use App\Identity\Application\Api\SecurityPolicy;
use App\Identity\Application\Api\SessionPolicy;
use App\Tenant\Application\Settings\TenantSecurityPolicy;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;

#[Group('regression')]
#[Group('step-01')]
final class MySessionsTest extends WebTestCase
{
    use SignsInThroughTheApi;

    public function testListsOwnSessionsAndMarksTheCurrentOne(): void
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);
        $first = $this->sessionCookie();
        $this->client->getCookieJar()->clear();
        $this->login($email, self::PASSWORD);

        $this->client->request('GET', '/api/v1/me/sessions');

        self::assertResponseIsSuccessful();
        $items = $this->field('items');
        self::assertIsArray($items);
        self::assertCount(2, $items);
        self::assertSame([true, false], array_map(static fn (mixed $item): mixed => \is_array($item) ? $item['current'] : null, $items));
        self::assertNotNull($first);
    }

    public function testRevokesAnotherSessionImmediately(): void
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);
        $other = $this->sessionCookie();
        $otherId = $this->lastSessionId();
        $this->client->getCookieJar()->clear();
        $this->login($email, self::PASSWORD);
        $current = $this->sessionCookie();

        $this->client->request('DELETE', '/api/v1/me/sessions/'.$otherId, server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(204);

        $this->useCookie($other);
        $this->client->request('GET', '/api/v1/me');
        self::assertResponseStatusCodeSame(401);

        $this->useCookie($current);
        $this->client->request('GET', '/api/v1/me');
        self::assertResponseIsSuccessful();
    }

    public function testSignsOutAllOtherSessions(): void
    {
        [$email] = $this->account();
        $others = [];
        for ($i = 0; $i < 2; ++$i) {
            $this->login($email, self::PASSWORD);
            $others[] = $this->sessionCookie();
            $this->client->getCookieJar()->clear();
        }

        $this->login($email, self::PASSWORD);
        $current = $this->sessionCookie();
        $this->client->request('DELETE', '/api/v1/me/sessions', server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);

        self::assertResponseIsSuccessful();
        self::assertSame(2, $this->field('revoked'));
        foreach ($others as $cookie) {
            $this->useCookie($cookie);
            $this->client->request('GET', '/api/v1/me');
            self::assertResponseStatusCodeSame(401);
        }

        $this->useCookie($current);
        $this->client->request('GET', '/api/v1/me/sessions');
        self::assertCount(1, (array) $this->field('items'));
    }

    public function testSessionsOfOtherAccountsAndTenantsAreNotFound(): void
    {
        [$otherEmail] = $this->account();
        $this->login($otherEmail, self::PASSWORD);
        $foreignId = $this->lastSessionId();
        $this->client->getCookieJar()->clear();

        [$email] = $this->account();
        $this->login($email, self::PASSWORD);
        $token = $this->csrf();

        $this->client->request('DELETE', '/api/v1/me/sessions/'.$foreignId, server: ['HTTP_X_CSRF_TOKEN' => $token]);
        self::assertResponseStatusCodeSame(404);
        $this->client->request('DELETE', '/api/v1/me/sessions/01a28000-0000-7000-8000-000000000000', server: ['HTTP_X_CSRF_TOKEN' => $token]);
        self::assertResponseStatusCodeSame(404);
        self::assertNull($this->connection()->fetchOne('SELECT end_reason FROM identity_user_session WHERE id = UNHEX(?)', [str_replace('-', '', $foreignId)]));
    }

    public function testTenantPolicyControlsTheIdleTimeout(): void
    {
        [$email, $created] = $this->account();
        self::getContainer()->get(TenantSecurityPolicy::class)->save($created->tenantId, new SecurityPolicy(new SessionPolicy(15, 60)));
        self::getContainer()->get(EntityManagerInterface::class)->flush();

        $this->login($email, self::PASSWORD);
        $this->updateLastSession('last_seen_at', new DateTimeImmutable('-16 minutes'));
        $this->client->request('GET', '/api/v1/me');

        self::assertResponseStatusCodeSame(401);
        self::assertSame('idle_timeout', $this->lastSessionColumn('end_reason'));
    }

    private function lastSessionId(): string
    {
        $hex = $this->connection()->fetchOne('SELECT LOWER(HEX(id)) FROM identity_user_session ORDER BY id DESC LIMIT 1');
        self::assertIsString($hex);

        return \sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20));
    }

    private function useCookie(?Cookie $cookie): void
    {
        self::assertNotNull($cookie);
        $this->client->getCookieJar()->clear();
        $this->client->getCookieJar()->set($cookie);
    }
}
