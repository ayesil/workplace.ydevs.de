<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity;

use App\Identity\Application\Api\ActiveMembership;
use App\Identity\Application\Api\MembershipGate;
use App\Identity\Application\Api\MfaRequirement;
use App\Identity\Application\Api\SessionPrincipal;
use App\Identity\Application\Login\EmailIdentifierResolver;
use App\Identity\Application\Login\LoginAttempt;
use App\Identity\Application\Login\LoginHandler;
use App\Identity\Application\Login\PasswordHasher;
use App\Identity\Domain\EmailAddress;
use App\Identity\Domain\Mfa\MfaTotp;
use App\Identity\Domain\Mfa\MfaTotpRepository;
use App\Identity\Domain\Session\UserSession;
use App\Identity\Domain\Session\UserSessionId;
use App\Identity\Domain\Session\UserSessionRepository;
use App\Identity\Domain\User;
use App\Identity\Domain\UserRepository;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditActor;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Tenancy\PlatformAccessRecorder;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Tenancy\TenantScope;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Tenancy\TenantId;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use SensitiveParameter;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV7;

/**
 * Every failed sign-in does the same amount of password work as a real check,
 * so response times do not reveal whether an account exists (S01-S06).
 */
#[Group('step-01')]
final class LoginHandlerTest extends TestCase
{
    private const string EMAIL = 'anna@example.test';

    private const string PASSWORD = 'correct horse battery staple';

    /** @var array<string, User> */
    private array $users = [];

    /** @var list<UserSession> */
    private array $sessions = [];

    private ?ActiveMembership $membership;

    private ?MfaTotp $totp = null;

    /** @var list<string> */
    private array $hashCalls = [];

    protected function setUp(): void
    {
        $this->membership = new ActiveMembership(MembershipId::fromUuid(Uuid::v7()), TenantId::fromUuid(Uuid::v7()));
    }

    public function testOpensASessionForValidCredentials(): void
    {
        $user = $this->addUser(self::PASSWORD);

        $principal = $this->signIn(' ANNA@example.test ', self::PASSWORD);

        self::assertNotNull($principal);
        self::assertTrue($principal->userId->equals($user->id()));
        self::assertNotNull($this->membership);
        self::assertTrue($principal->tenantId->equals($this->membership->tenantId));
        self::assertCount(1, $this->sessions);
        self::assertTrue($this->sessions[0]->id()->equals($principal->sessionId));
        self::assertSame('Firefox on Linux', $this->sessions[0]->userAgentFamily());
        self::assertSame('198.51.100.0/24', $this->sessions[0]->ipPrefix());
        self::assertSame(['verify'], $this->hashCalls);
    }

    public function testAccountWithConfirmedMfaGetsAPendingSession(): void
    {
        $user = $this->addUser(self::PASSWORD);
        $this->totp = new MfaTotp(Uuid::v7(), $user->id(), 'v1.secret', new DateTimeImmutable());

        $unconfirmed = $this->signIn(self::EMAIL, self::PASSWORD);
        self::assertNotNull($unconfirmed);
        self::assertFalse($unconfirmed->mfaPending, 'An unconfirmed enrolment does not count.');

        $this->totp->confirm(1, new DateTimeImmutable());
        $confirmed = $this->signIn(self::EMAIL, self::PASSWORD);
        self::assertNotNull($confirmed);
        self::assertTrue($confirmed->mfaPending);
    }

    public function testUnknownAccountSpendsOneHashOperation(): void
    {
        self::assertNull($this->signIn('nobody@example.test', self::PASSWORD));
        self::assertSame(['hash'], $this->hashCalls);
    }

    public function testEveryFailureIsAuditedWithItsReasonButWithoutTheIdentifier(): void
    {
        $this->addUser(self::PASSWORD);
        $this->signIn('nobody@example.test', self::PASSWORD);
        $this->signIn(self::EMAIL, 'wrong');
        $this->membership = null;
        $this->signIn(self::EMAIL, self::PASSWORD);

        self::assertSame(['unknown_account', 'wrong_password', 'no_active_membership'], array_map(static fn (array $entry): mixed => $entry[1]['reason'], $this->audited));
        self::assertStringNotContainsString(self::EMAIL, json_encode($this->audited, \JSON_THROW_ON_ERROR));
        self::assertSame($this->audited[1][1]['identifierHash'], $this->audited[2][1]['identifierHash'], 'The same account gives the same hash.');
    }

    public function testWrongPasswordSpendsOneHashOperation(): void
    {
        $this->addUser(self::PASSWORD);

        self::assertNull($this->signIn(self::EMAIL, 'wrong'));
        self::assertSame(['verify'], $this->hashCalls);
    }

    public function testAccountWithoutPasswordSpendsOneHashOperation(): void
    {
        $this->addUser(null);

        self::assertNull($this->signIn(self::EMAIL, self::PASSWORD));
        self::assertSame(['hash'], $this->hashCalls);
    }

    public function testDisabledAccountSpendsOneHashOperation(): void
    {
        $this->addUser(self::PASSWORD)->disable();

        self::assertNull($this->signIn(self::EMAIL, self::PASSWORD));
        self::assertSame(['hash'], $this->hashCalls);
    }

    public function testNoActiveMembershipFailsWithoutASession(): void
    {
        $this->addUser(self::PASSWORD);
        $this->membership = null;

        self::assertNull($this->signIn(self::EMAIL, self::PASSWORD));
        self::assertSame([], $this->sessions);
    }

    public function testIdentifierWithoutAtSignIsNotTreatedAsEmail(): void
    {
        $this->addUser(self::PASSWORD);

        self::assertNull($this->signIn('anna', self::PASSWORD));
        self::assertSame(['hash'], $this->hashCalls);
    }

    public function testRehashesAnOutdatedHashOnSuccess(): void
    {
        $user = $this->addUser('old:'.self::PASSWORD);

        self::assertNotNull($this->signIn(self::EMAIL, self::PASSWORD));
        self::assertSame('hash:'.self::PASSWORD, $user->passwordHash());
    }

    private function addUser(?string $password): User
    {
        $user = new User(UserId::fromUuid(Uuid::v7()), EmailAddress::fromString(self::EMAIL), 'Anna Beispiel', 'de-DE', new DateTimeImmutable());
        if (null !== $password) {
            $user->changePasswordHash(str_starts_with($password, 'old:') ? $password : 'hash:'.$password);
        }

        $this->users[$user->id()->toString()] = $user;

        return $user;
    }

    private function signIn(string $identifier, string $password): ?SessionPrincipal
    {
        $users = $this->userRepository();

        $handler = new LoginHandler(
            [new EmailIdentifierResolver($users)],
            $users,
            $this->sessionRepository(),
            $this->totpRepository(),
            $this->gate(),
            new class implements MfaRequirement {
                public function isRequired(MembershipId $membership, TenantId $tenant): bool
                {
                    return false;
                }
            },
            $this->hasher(),
            new TenantContext(self::createStub(TenantScope::class), self::createStub(PlatformAccessRecorder::class)),
            new class implements TransactionRunner {
                public function run(callable $operation): mixed
                {
                    return $operation();
                }
            },
            new class implements IdGenerator {
                public function generate(): UuidV7
                {
                    return Uuid::v7();
                }
            },
            new MockClock('2026-12-16 08:00:00'),
            $this->auditLog(),
            'test-secret',
        );

        return $handler(new LoginAttempt($identifier, $password, null, 'Mozilla/5.0 (X11; Linux x86_64; rv:121.0) Gecko/20100101 Firefox/121.0', '198.51.100.23'));
    }

    private function userRepository(): UserRepository
    {
        $test = $this;

        return new readonly class($test) implements UserRepository {
            public function __construct(private LoginHandlerTest $test)
            {
            }

            public function add(User $user): void
            {
            }

            public function find(UserId $id): ?User
            {
                return $this->test->userById($id);
            }

            public function findMany(array $ids): array
            {
                return array_values(array_filter(array_map($this->test->userById(...), $ids)));
            }

            public function findByEmail(EmailAddress $email): ?User
            {
                return $this->test->userByEmail($email);
            }
        };
    }

    public function userById(UserId $id): ?User
    {
        return $this->users[$id->toString()] ?? null;
    }

    public function userByEmail(EmailAddress $email): ?User
    {
        foreach ($this->users as $user) {
            if (true === $user->email()?->equals($email)) {
                return $user;
            }
        }

        return null;
    }

    public function recordSession(UserSession $session): void
    {
        $this->sessions[] = $session;
    }

    public function recordHashCall(string $call): void
    {
        $this->hashCalls[] = $call;
    }

    public function membership(): ?ActiveMembership
    {
        return $this->membership;
    }

    private function sessionRepository(): UserSessionRepository
    {
        return new readonly class($this) implements UserSessionRepository {
            public function __construct(private LoginHandlerTest $test)
            {
            }

            public function add(UserSession $session): void
            {
                $this->test->recordSession($session);
            }

            public function find(UserSessionId $id): ?UserSession
            {
                return null;
            }

            public function openForUser(UserId $user): array
            {
                return [];
            }

            public function purge(DateTimeImmutable $endedBefore, DateTimeImmutable $lastSeenBefore): int
            {
                return 0;
            }
        };
    }

    /** @var list<array{string, array<string, mixed>}> */
    private array $audited = [];

    /**
     * @param array<string, mixed> $metadata
     */
    public function recordAudit(string $action, array $metadata): void
    {
        $this->audited[] = [$action, $metadata];
    }

    private function auditLog(): AuditLog
    {
        return new readonly class($this) implements AuditLog {
            public function __construct(private LoginHandlerTest $test)
            {
            }

            public function record(AuditAction $action, array $metadata = [], ?string $subjectType = null, ?string $subjectId = null, TenantId|string|null $chain = null, ?AuditActor $actor = null): void
            {
                $this->test->recordAudit($action->value, $metadata);
            }
        };
    }

    private function totpRepository(): MfaTotpRepository
    {
        return new readonly class($this) implements MfaTotpRepository {
            public function __construct(private LoginHandlerTest $test)
            {
            }

            public function add(MfaTotp $totp): void
            {
            }

            public function findForUser(UserId $user): ?MfaTotp
            {
                return $this->test->totp();
            }

            public function remove(MfaTotp $totp): void
            {
            }

            public function all(): array
            {
                return [];
            }
        };
    }

    public function totp(): ?MfaTotp
    {
        return $this->totp;
    }

    private function gate(): MembershipGate
    {
        return new readonly class($this) implements MembershipGate {
            public function __construct(private LoginHandlerTest $test)
            {
            }

            public function activeMembership(UserId $user, ?string $tenantSlug): ?ActiveMembership
            {
                return $this->test->membership();
            }

            public function isActive(MembershipId $membership, TenantId $tenant): bool
            {
                return true;
            }

            public function activeTenants(UserId $user): array
            {
                return [];
            }

            public function activeMembershipIn(UserId $user, TenantId $tenant): ?ActiveMembership
            {
                return $this->test->membership();
            }
        };
    }

    private function hasher(): PasswordHasher
    {
        return new readonly class($this) implements PasswordHasher {
            public function __construct(private LoginHandlerTest $test)
            {
            }

            public function hash(#[SensitiveParameter] string $plainPassword): string
            {
                $this->test->recordHashCall('hash');

                return 'hash:'.$plainPassword;
            }

            public function verify(string $hash, #[SensitiveParameter] string $plainPassword): bool
            {
                $this->test->recordHashCall('verify');

                return \in_array($hash, ['hash:'.$plainPassword, 'old:'.$plainPassword], true);
            }

            public function needsRehash(string $hash): bool
            {
                return str_starts_with($hash, 'old:');
            }
        };
    }
}
