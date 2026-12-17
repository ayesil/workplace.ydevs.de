<?php

declare(strict_types=1);

namespace App\Tests\Api\Identity;

use App\Identity\Application\Api\IdentityFacade;
use App\Identity\Application\Login\PasswordHasher;
use App\Identity\Domain\User;
use App\Identity\Domain\UserRepository;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Domain\Id\MembershipId;
use App\Tenant\Application\CreateTenant\CreatedTenant;
use App\Tenant\Application\CreateTenant\CreateTenant;
use App\Tenant\Application\CreateTenant\CreateTenantHandler;
use App\Tenant\Domain\Membership;
use App\Tenant\Domain\MembershipRepository;
use App\Tenant\Domain\Role\MembershipRole;
use App\Tenant\Domain\Role\RoleRepository;
use App\Tenant\Domain\TenantRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\Uid\Uuid;

/**
 * Shared steps for API tests that need a signed-in member: CSRF token, tenant
 * with an owner account and password, login, and direct reads of the session
 * table.
 *
 * @phpstan-require-extends WebTestCase
 */
trait SignsInThroughTheApi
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

    protected function csrf(): string
    {
        $this->client->request('GET', '/api/v1/auth/csrf');
        self::assertResponseIsSuccessful();
        $token = $this->json()['token'];
        self::assertIsString($token);

        return $token;
    }

    protected function login(string $identifier, string $password, ?string $tenant = null, ?string $token = null): void
    {
        $token ??= $this->csrf();
        $this->client->jsonRequest('POST', '/api/v1/auth/login', ['identifier' => $identifier, 'password' => $password, 'tenant' => $tenant], ['HTTP_X_CSRF_TOKEN' => $token]);
    }

    /**
     * @return array{string, CreatedTenant, string}
     */
    protected function account(?string $email = null): array
    {
        $slug = 'auth-'.bin2hex(random_bytes(5));
        $email ??= $slug.'@example.test';
        $container = self::getContainer();
        // The container of the last request still holds that request's tenant.
        $container->get(TenantContext::class)->reset();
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

    /**
     * Adds an active member with the template role $template to $tenant and
     * returns the e-mail address and the membership ID.
     *
     * @return array{string, string}
     */
    protected function addMember(CreatedTenant $tenant, ?string $template): array
    {
        $container = self::getContainer();
        $container->get(TenantContext::class)->reset();
        $email = $template.'-'.bin2hex(random_bytes(5)).'@example.test';
        $userId = $container->get(IdentityFacade::class)->findOrCreateAccount($email, 'Test '.$template, 'de-DE');
        $user = $container->get(UserRepository::class)->find($userId);
        self::assertInstanceOf(User::class, $user);
        $user->changePasswordHash($container->get(PasswordHasher::class)->hash(self::PASSWORD));

        $membershipId = $container->get(TenantContext::class)->runAsTenant($tenant->tenantId, static function () use ($container, $tenant, $userId, $template): string {
            $now = new DateTimeImmutable();
            $membership = new Membership(MembershipId::fromUuid(Uuid::v7()), $tenant->tenantId, $userId, $now);
            $membership->activate($now);
            $container->get(MembershipRepository::class)->add($membership);
            if (null !== $template) {
                $roles = $container->get(RoleRepository::class);
                $role = $roles->findByTemplate($template);
                self::assertNotNull($role);
                $roles->assign(new MembershipRole(Uuid::v7(), $tenant->tenantId, $membership->id(), $role->id(), $now));
            }

            $container->get(EntityManagerInterface::class)->flush();

            return $membership->id()->toString();
        });

        return [$email, $membershipId];
    }

    protected function bumpJoinedAt(CreatedTenant $created): void
    {
        ++self::$joinedOffset;
        $this->connection()->executeStatement(
            'UPDATE tenant_membership SET joined_at = ? WHERE id = ?',
            [new DateTimeImmutable('2026-01-01 00:00:00')->modify(\sprintf('+%d seconds', self::$joinedOffset))->format('Y-m-d H:i:s'), $created->ownerMembershipId->uuid()->toBinary()],
        );
    }

    protected function suspendTenant(CreatedTenant $created): void
    {
        $container = self::getContainer();
        $container->get(TenantRepository::class)->find($created->tenantId)?->suspend();
        $container->get(EntityManagerInterface::class)->flush();
    }

    protected function suspendMembership(CreatedTenant $created): void
    {
        $container = self::getContainer();
        $container->get(TenantContext::class)->runAsTenant($created->tenantId, static function () use ($container, $created): void {
            $container->get(MembershipRepository::class)->get($created->ownerMembershipId)->suspend(new DateTimeImmutable());
            $container->get(EntityManagerInterface::class)->flush();
        });
    }

    protected function lastSessionColumn(string $column): mixed
    {
        return $this->connection()->fetchOne(\sprintf('SELECT %s FROM identity_user_session ORDER BY id DESC LIMIT 1', $column));
    }

    protected function updateLastSession(string $column, DateTimeImmutable $value): void
    {
        $this->connection()->executeStatement(\sprintf('UPDATE identity_user_session SET %s = ? ORDER BY id DESC LIMIT 1', $column), [$value->format('Y-m-d H:i:s')]);
    }

    protected function connection(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }

    protected function sessionCookie(): ?Cookie
    {
        return $this->client->getCookieJar()->all()[0] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function json(): array
    {
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return array_filter($data, \is_string(...), \ARRAY_FILTER_USE_KEY);
    }

    /** Reads a nested value such as `tenant.id` from the last JSON response. */
    protected function field(string $path): mixed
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
