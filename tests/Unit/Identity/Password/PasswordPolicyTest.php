<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Password;

use App\Identity\Application\Password\BreachedPasswordChecker;
use App\Identity\Application\Password\PasswordPolicy;
use App\Identity\Application\Password\PasswordViolation;
use App\Identity\Infrastructure\Password\HibpBreachedPasswordChecker;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use SensitiveParameter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

#[Group('step-01')]
final class PasswordPolicyTest extends TestCase
{
    public function testLengthIsCountedInCharactersNotBytes(): void
    {
        $policy = $this->policy(false);

        self::assertSame([PasswordViolation::TooShort], $policy->violations('ääääääääääa', true));
        self::assertSame([], $policy->violations('äääääääääääa', true));
        self::assertSame([], $policy->violations(str_repeat('ü', 128), true));
        self::assertSame([PasswordViolation::TooLong], $policy->violations(str_repeat('ü', 129), true));
    }

    public function testNoCompositionRules(): void
    {
        self::assertSame([], $this->policy(false)->violations('alles kleine buchstaben', true));
    }

    public function testBreachCheckOnlyWhenRequested(): void
    {
        $policy = $this->policy(true);

        self::assertSame([PasswordViolation::Breached], $policy->violations('correct horse battery', true));
        self::assertSame([], $policy->violations('correct horse battery', false));
    }

    public function testUnknownBreachStatusAcceptsThePassword(): void
    {
        self::assertSame([], $this->policy(null)->violations('correct horse battery', true));
    }

    public function testHibpSendsOnlyTheHashPrefixAndAsksForPadding(): void
    {
        $hash = strtoupper(sha1('correct horse battery'));
        $urls = [];
        $sentHeaders = [];
        $client = new MockHttpClient(static function (string $method, string $url, array $options) use ($hash, &$urls, &$sentHeaders): MockResponse {
            $urls[] = $url;
            $sentHeaders = \is_array($options['headers'] ?? null) ? $options['headers'] : [];

            return new MockResponse("0123456789ABCDEF0123456789ABCDEF012:3\r\n".substr($hash, 5).":0\r\n");
        }, 'https://api.pwnedpasswords.com/');

        $result = new HibpBreachedPasswordChecker($client, new NullLogger())->isBreached('correct horse battery');

        self::assertFalse($result, 'A padding entry (count 0) is not a breach.');
        self::assertSame(['https://api.pwnedpasswords.com/range/'.substr($hash, 0, 5)], $urls);
        self::assertContains('Add-Padding: true', $sentHeaders);
    }

    public function testHibpReportsABreach(): void
    {
        $suffix = substr(strtoupper(sha1('Passwort123456')), 5);
        $client = new MockHttpClient(new MockResponse($suffix.":1234\r\n"), 'https://api.pwnedpasswords.com/');

        self::assertTrue(new HibpBreachedPasswordChecker($client, new NullLogger())->isBreached('Passwort123456'));
    }

    public function testHibpOutageReturnsUnknown(): void
    {
        $client = new MockHttpClient(new MockResponse('', ['error' => 'timeout']), 'https://api.pwnedpasswords.com/');

        self::assertNull(new HibpBreachedPasswordChecker($client, new NullLogger())->isBreached('Passwort123456'));
    }

    private function policy(?bool $breached): PasswordPolicy
    {
        return new PasswordPolicy(new readonly class($breached) implements BreachedPasswordChecker {
            public function __construct(private ?bool $breached)
            {
            }

            public function isBreached(#[SensitiveParameter] string $plainPassword): ?bool
            {
                return $this->breached;
            }
        });
    }
}
