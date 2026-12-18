<?php

declare(strict_types=1);

namespace App\Tests\Api\Identity;

use App\Organisation\Domain\Profile\OrgProfile;
use App\Organisation\Domain\Profile\OrgProfileRepository;
use App\Organisation\Domain\Profile\ProfileData;
use App\Shared\Application\Tenancy\TenantContext;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

#[Group('regression')]
#[Group('step-01')]
final class AuthenticationTest extends WebTestCase
{
    use SignsInThroughTheApi;

    public function testStateChangingRequestsNeedACsrfToken(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/auth/login', ['identifier' => 'a@example.test', 'password' => 'x']);

        self::assertResponseStatusCodeSame(403);
        self::assertSame('https://workplace.ydevs.de/problems/csrf-token-invalid', $this->json()['type']);

        $this->csrf();
        $this->client->jsonRequest('POST', '/api/v1/auth/login', ['identifier' => 'a@example.test', 'password' => 'x'], ['HTTP_X_CSRF_TOKEN' => 'wrong']);
        self::assertResponseStatusCodeSame(403);
    }

    public function testSignsInWithEmailAndShowsTheCurrentSession(): void
    {
        [$email, $created] = $this->account();

        $token = $this->csrf();
        $before = $this->sessionCookie()?->getValue();
        $this->login($email, self::PASSWORD, token: $token);

        self::assertResponseIsSuccessful();
        self::assertSame(['status' => 'authenticated'], $this->json());
        $cookie = $this->sessionCookie();
        self::assertNotNull($cookie);
        self::assertNotSame($before, $cookie->getValue(), 'The session ID must change on sign-in.');

        $this->client->request('GET', '/api/v1/me');
        self::assertResponseIsSuccessful();
        self::assertSame($created->ownerId->toString(), $this->field('user.id'));
        self::assertSame($email, $this->field('user.email'));
        self::assertSame($created->ownerMembershipId->toString(), $this->field('membership.id'));
        self::assertSame($created->tenantId->toString(), $this->field('tenant.id'));
        self::assertContains('tenant.role.manage', (array) $this->field('permissions'), 'The tenant creator is the owner.');
    }

    public function testSessionCookieHasTheSecureFlags(): void
    {
        // The test session storage ignores the configured name, so the name is
        // checked in the configuration and the flags in the response.
        $options = self::getContainer()->getParameter('session.storage.options');
        self::assertIsArray($options);
        self::assertSame('__Host-wp_session', $options['name']);

        [$email] = $this->account();
        $this->login($email, self::PASSWORD);

        $header = (string) $this->client->getResponse()->headers->get('Set-Cookie');
        self::assertStringContainsString('; path=/', $header);
        self::assertStringContainsString('; secure', $header);
        self::assertStringContainsString('; httponly', $header);
        self::assertStringContainsString('; samesite=lax', $header);
        self::assertStringNotContainsString('domain=', $header);
    }

    public function testEveryFailureLooksTheSame(): void
    {
        [$email, $created] = $this->account();
        [$suspendedTenantEmail, $suspendedTenant] = $this->account();
        [$suspendedMemberEmail, $suspendedMember] = $this->account();
        $this->suspendTenant($suspendedTenant);
        $this->suspendMembership($suspendedMember);

        $bodies = [];
        foreach ([
            ['nobody-'.bin2hex(random_bytes(4)).'@example.test', self::PASSWORD],
            [$email, 'wrong password'],
            [$suspendedTenantEmail, self::PASSWORD],
            [$suspendedMemberEmail, self::PASSWORD],
        ] as [$identifier, $password]) {
            $this->login($identifier, $password);
            self::assertResponseStatusCodeSame(401);
            $body = $this->json();
            unset($body['requestId']);
            $bodies[] = $body;
        }

        self::assertCount(1, array_unique(array_map(serialize(...), $bodies)));
        self::assertSame('https://workplace.ydevs.de/problems/invalid-credentials', $bodies[0]['type']);
        self::assertNotNull($created);
    }

    public function testPersonnelNumberNeedsTheTenantLoginUrl(): void
    {
        [, $created, $slug] = $this->account();
        [, , $otherSlug] = $this->account();
        $container = self::getContainer();
        $container->get(TenantContext::class)->runAsTenant($created->tenantId, static function () use ($container, $created): void {
            $profile = new OrgProfile(Uuid::v7(), $created->tenantId, $created->ownerMembershipId, new DateTimeImmutable());
            $profile->change(new ProfileData(personnelNumber: '1001'), new DateTimeImmutable());
            $container->get(OrgProfileRepository::class)->add($profile);
            $container->get(EntityManagerInterface::class)->flush();
        });
        $container->get(TenantContext::class)->reset();

        $this->login('1001', self::PASSWORD);
        self::assertResponseStatusCodeSame(401);

        $this->login('1001', self::PASSWORD, $otherSlug);
        self::assertResponseStatusCodeSame(401);

        $this->login('1001', self::PASSWORD, $slug);
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/api/v1/me');
        self::assertSame($created->tenantId->toString(), $this->field('tenant.id'));
    }

    public function testTenantLoginUrlSelectsTheMembership(): void
    {
        [$email, $first] = $this->account();
        [, $second, $secondSlug] = $this->account($email);

        $this->login($email, self::PASSWORD);
        $this->client->request('GET', '/api/v1/me');
        self::assertSame($first->tenantId->toString(), $this->field('tenant.id'), 'Without a tenant the earliest membership is used.');

        $this->client->getCookieJar()->clear();
        $this->login($email, self::PASSWORD, $secondSlug);
        $this->client->request('GET', '/api/v1/me');
        self::assertSame($second->tenantId->toString(), $this->field('tenant.id'));
    }

    public function testApiIsClosedWithoutASession(): void
    {
        $this->client->request('GET', '/api/v1/me');

        self::assertResponseStatusCodeSame(401);
        self::assertSame('https://workplace.ydevs.de/problems/unauthenticated', $this->json()['type']);
    }

    public function testLogoutEndsTheServerSession(): void
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);
        $stolenCookie = $this->sessionCookie();
        self::assertNotNull($stolenCookie);

        $this->client->request('POST', '/api/v1/auth/logout', server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(204);

        $this->client->request('GET', '/api/v1/me');
        self::assertResponseStatusCodeSame(401);

        $this->client->getCookieJar()->set($stolenCookie);
        $this->client->request('GET', '/api/v1/me');
        self::assertResponseStatusCodeSame(401, 'An old session cookie must not work after logout.');
        self::assertSame('logout', $this->lastSessionColumn('end_reason'));
    }

    public function testIdleTimeoutEndsTheSession(): void
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);

        $this->updateLastSession('last_seen_at', new DateTimeImmutable('-31 minutes'));
        $this->client->request('GET', '/api/v1/me');

        self::assertResponseStatusCodeSame(401);
        self::assertSame('idle_timeout', $this->lastSessionColumn('end_reason'));
    }

    public function testAbsoluteTimeoutEndsAnActiveSession(): void
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);

        $this->updateLastSession('created_at', new DateTimeImmutable('-12 hours'));
        $this->client->request('GET', '/api/v1/me');

        self::assertResponseStatusCodeSame(401);
        self::assertSame('absolute_timeout', $this->lastSessionColumn('end_reason'));
    }

    public function testSuspendingTheMembershipEndsTheSession(): void
    {
        [$email, $created] = $this->account();
        $this->login($email, self::PASSWORD);
        $this->client->request('GET', '/api/v1/me');
        self::assertResponseIsSuccessful();

        $this->suspendMembership($created);
        $this->client->request('GET', '/api/v1/me');

        self::assertResponseStatusCodeSame(401);
        self::assertSame('access_lost', $this->lastSessionColumn('end_reason'));
    }

    public function testStoresOnlyCoarseSessionMetadata(): void
    {
        [$email] = $this->account();
        $this->client->setServerParameter('REMOTE_ADDR', '203.0.113.77');
        $this->login($email, self::PASSWORD);

        self::assertSame('Firefox on Linux', $this->lastSessionColumn('user_agent_family'));
        self::assertSame('203.0.113.0/24', $this->lastSessionColumn('ip_prefix'));
    }

    public function testLoginIsRateLimitedPerIdentifier(): void
    {
        $identifier = 'limit-'.bin2hex(random_bytes(4)).'@example.test';

        for ($i = 0; $i < 5; ++$i) {
            $this->login($identifier, 'wrong');
            self::assertResponseStatusCodeSame(401);
        }

        $this->login($identifier, 'wrong');
        self::assertResponseStatusCodeSame(429);
        self::assertGreaterThan(0, (int) $this->client->getResponse()->headers->get('Retry-After'));
        self::assertSame('https://workplace.ydevs.de/problems/too-many-requests', $this->json()['type']);
    }

    public function testLoginIsRateLimitedPerIp(): void
    {
        for ($i = 0; $i < 20; ++$i) {
            $this->login('ip-'.$i.'-'.bin2hex(random_bytes(4)).'@example.test', 'wrong');
            self::assertResponseStatusCodeSame(401);
        }

        $this->login('ip-last-'.bin2hex(random_bytes(4)).'@example.test', 'wrong');
        self::assertResponseStatusCodeSame(429);
    }

    public function testMalformedLoginBodyIsABadRequest(): void
    {
        $token = $this->csrf();
        $this->client->request('POST', '/api/v1/auth/login', server: ['HTTP_X_CSRF_TOKEN' => $token, 'CONTENT_TYPE' => 'application/json'], content: '{"identifier": 5}');

        self::assertResponseStatusCodeSame(400);
    }
}
