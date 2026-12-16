<?php

declare(strict_types=1);

namespace App\Tests\Api\Identity;

use App\Identity\Application\Login\PasswordHasher;
use App\Identity\Domain\User;
use App\Identity\Domain\UserRepository;
use App\Shared\Application\Tenancy\TenantContext;
use App\Tenant\Application\CreateTenant\CreatedTenant;
use App\Tenant\Application\CreateTenant\CreateTenant;
use App\Tenant\Application\CreateTenant\CreateTenantHandler;
use App\Tenant\Domain\MembershipRepository;
use App\Tenant\Domain\TenantRepository;
use App\Tests\Fixtures\Identity\InMemoryPersonnelNumberResolver;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;

#[Group('regression')]
#[Group('step-01')]
final class AuthenticationTest extends WebTestCase
{
    private const string PASSWORD = 'Sommer-Regen-2026';

    private static int $joinedOffset = 0;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        // A fresh client IP per test keeps the per-IP login limit of one test
        // from affecting the next (the limiter state is stored on disk).
        $this->client = self::createClient(server: [
            'HTTPS' => 'on',
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (X11; Linux x86_64; rv:121.0) Gecko/20100101 Firefox/121.0',
            'REMOTE_ADDR' => '10.'.random_int(0, 255).'.'.random_int(0, 255).'.'.random_int(1, 254),
        ]);
    }

    protected function tearDown(): void
    {
        InMemoryPersonnelNumberResolver::clear();
        parent::tearDown();
    }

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
        self::assertSame([], $this->field('permissions'));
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
        InMemoryPersonnelNumberResolver::register($slug, '1001', $created->ownerId);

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

    private function csrf(): string
    {
        $this->client->request('GET', '/api/v1/auth/csrf');
        self::assertResponseIsSuccessful();
        $token = $this->json()['token'];
        self::assertIsString($token);

        return $token;
    }

    private function login(string $identifier, string $password, ?string $tenant = null, ?string $token = null): void
    {
        $token ??= $this->csrf();
        $this->client->jsonRequest('POST', '/api/v1/auth/login', ['identifier' => $identifier, 'password' => $password, 'tenant' => $tenant], ['HTTP_X_CSRF_TOKEN' => $token]);
    }

    /**
     * @return array{string, CreatedTenant, string}
     */
    private function account(?string $email = null): array
    {
        $slug = 'auth-'.bin2hex(random_bytes(5));
        $email ??= $slug.'@example.test';
        $container = self::getContainer();
        $created = $container->get(CreateTenantHandler::class)(new CreateTenant('Auth Test GmbH', $slug, $email, 'Anna Beispiel'));

        $user = $container->get(UserRepository::class)->find($created->ownerId);
        self::assertInstanceOf(User::class, $user);
        if (!$user->hasPassword()) {
            $user->changePasswordHash($container->get(PasswordHasher::class)->hash(self::PASSWORD));
        }

        $container->get(EntityManagerInterface::class)->flush();
        // Memberships are ordered by join time with one-second precision.
        $this->bumpJoinedAt($created);

        return [$email, $created, $slug];
    }

    private function bumpJoinedAt(CreatedTenant $created): void
    {
        ++self::$joinedOffset;
        $this->connection()->executeStatement(
            'UPDATE tenant_membership SET joined_at = ? WHERE id = ?',
            [new DateTimeImmutable('2026-01-01 00:00:00')->modify(\sprintf('+%d seconds', self::$joinedOffset))->format('Y-m-d H:i:s'), $created->ownerMembershipId->uuid()->toBinary()],
        );
    }

    private function suspendTenant(CreatedTenant $created): void
    {
        $container = self::getContainer();
        $container->get(TenantRepository::class)->find($created->tenantId)?->suspend();
        $container->get(EntityManagerInterface::class)->flush();
    }

    private function suspendMembership(CreatedTenant $created): void
    {
        $container = self::getContainer();
        $container->get(TenantContext::class)->runAsTenant($created->tenantId, static function () use ($container, $created): void {
            $container->get(MembershipRepository::class)->get($created->ownerMembershipId)->suspend(new DateTimeImmutable());
            $container->get(EntityManagerInterface::class)->flush();
        });
    }

    private function lastSessionColumn(string $column): mixed
    {
        return $this->connection()->fetchOne(\sprintf('SELECT %s FROM identity_user_session ORDER BY id DESC LIMIT 1', $column));
    }

    private function updateLastSession(string $column, DateTimeImmutable $value): void
    {
        $this->connection()->executeStatement(\sprintf('UPDATE identity_user_session SET %s = ? ORDER BY id DESC LIMIT 1', $column), [$value->format('Y-m-d H:i:s')]);
    }

    private function connection(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }

    private function sessionCookie(): ?Cookie
    {
        return $this->client->getCookieJar()->all()[0] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    private function json(): array
    {
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return array_filter($data, \is_string(...), \ARRAY_FILTER_USE_KEY);
    }

    /** Reads a nested value such as `tenant.id` from the last JSON response. */
    private function field(string $path): mixed
    {
        $value = $this->json();
        foreach (explode('.', $path) as $key) {
            self::assertIsArray($value);
            self::assertArrayHasKey($key, $value);
            $value = $value[$key];
        }

        return $value;
    }
}
