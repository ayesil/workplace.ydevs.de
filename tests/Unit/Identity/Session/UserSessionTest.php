<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Session;

use App\Identity\Domain\Session\IpPrefix;
use App\Identity\Domain\Session\SessionEndReason;
use App\Identity\Domain\Session\UserAgentFamily;
use App\Identity\Domain\Session\UserSession;
use App\Identity\Domain\Session\UserSessionId;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Tenancy\TenantId;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

#[Group('step-01')]
final class UserSessionTest extends TestCase
{
    private const int IDLE = 1800;

    private const int ABSOLUTE = 43200;

    public function testIsValidWithinBothLimits(): void
    {
        $session = $this->session('2026-12-16 08:00:00');

        self::assertNull($session->expiryAt(new DateTimeImmutable('2026-12-16 08:29:59'), self::IDLE, self::ABSOLUTE));
    }

    public function testIdleLimitCountsFromTheLastActivity(): void
    {
        $session = $this->session('2026-12-16 08:00:00');
        self::assertSame(SessionEndReason::IdleTimeout, $session->expiryAt(new DateTimeImmutable('2026-12-16 08:30:00'), self::IDLE, self::ABSOLUTE));

        self::assertTrue($session->touch(new DateTimeImmutable('2026-12-16 08:20:00')));
        self::assertNull($session->expiryAt(new DateTimeImmutable('2026-12-16 08:49:59'), self::IDLE, self::ABSOLUTE));
    }

    public function testAbsoluteLimitWinsOverActivity(): void
    {
        $session = $this->session('2026-12-16 08:00:00');
        $session->touch(new DateTimeImmutable('2026-12-16 19:59:00'));

        self::assertSame(SessionEndReason::AbsoluteTimeout, $session->expiryAt(new DateTimeImmutable('2026-12-16 20:00:00'), self::IDLE, self::ABSOLUTE));
    }

    public function testTouchWritesAtMostOncePerInterval(): void
    {
        $session = $this->session('2026-12-16 08:00:00');

        self::assertFalse($session->touch(new DateTimeImmutable('2026-12-16 08:00:59')));
        self::assertEquals(new DateTimeImmutable('2026-12-16 08:00:00'), $session->lastSeenAt());
        self::assertTrue($session->touch(new DateTimeImmutable('2026-12-16 08:01:00')));
        self::assertEquals(new DateTimeImmutable('2026-12-16 08:01:00'), $session->lastSeenAt());
    }

    public function testEndedSessionKeepsItsFirstReason(): void
    {
        $session = $this->session('2026-12-16 08:00:00');
        $session->end(SessionEndReason::Logout, new DateTimeImmutable('2026-12-16 08:05:00'));
        $session->end(SessionEndReason::Revoked, new DateTimeImmutable('2026-12-16 08:06:00'));

        self::assertTrue($session->isEnded());
        self::assertSame(SessionEndReason::Logout, $session->endReason());
        self::assertSame(SessionEndReason::Logout, $session->expiryAt(new DateTimeImmutable('2026-12-16 08:07:00'), self::IDLE, self::ABSOLUTE));
    }

    /**
     * @return iterable<string, array{?string, ?string}>
     */
    public static function addresses(): iterable
    {
        yield 'IPv4' => ['203.0.113.77', '203.0.113.0/24'];
        yield 'IPv6' => ['2001:db8:abcd:12:1:2:3:4', '2001:db8:abcd::/48'];
        yield 'invalid' => ['not-an-ip', null];
        yield 'missing' => [null, null];
    }

    #[DataProvider('addresses')]
    public function testStoresOnlyTheNetworkPrefix(?string $address, ?string $expected): void
    {
        self::assertSame($expected, IpPrefix::fromAddress($address)?->value);
    }

    /**
     * @return iterable<string, array{?string, string}>
     */
    public static function userAgents(): iterable
    {
        yield 'Edge' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36 Edg/120.0', 'Edge on Windows'];
        yield 'Firefox' => ['Mozilla/5.0 (X11; Linux x86_64; rv:121.0) Gecko/20100101 Firefox/121.0', 'Firefox on Linux'];
        yield 'Safari iPhone' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.2 Mobile/15E148 Safari/604.1', 'Safari on iOS'];
        yield 'Chrome Android' => ['Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Mobile Safari/537.36', 'Chrome on Android'];
        yield 'Opera macOS' => ['Mozilla/5.0 (Macintosh; Intel Mac OS X 14_2) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36 OPR/106.0', 'Opera on macOS'];
        yield 'missing' => [null, 'Browser on unknown system'];
    }

    #[DataProvider('userAgents')]
    public function testDescribesTheBrowserCoarsely(?string $header, string $expected): void
    {
        self::assertSame($expected, UserAgentFamily::fromHeader($header)->value);
    }

    private function session(string $createdAt): UserSession
    {
        return new UserSession(
            UserSessionId::fromUuid(Uuid::v7()),
            TenantId::fromUuid(Uuid::v7()),
            UserId::fromUuid(Uuid::v7()),
            MembershipId::fromUuid(Uuid::v7()),
            UserAgentFamily::fromHeader(null),
            null,
            new DateTimeImmutable($createdAt),
        );
    }
}
