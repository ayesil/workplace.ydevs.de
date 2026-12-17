<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Mfa;

use App\Identity\Domain\Mfa\Base32;
use App\Identity\Domain\Mfa\RecoveryCode;
use App\Identity\Domain\Mfa\Totp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('step-01')]
final class TotpTest extends TestCase
{
    private const string RFC_SECRET = '12345678901234567890';

    /**
     * RFC 6238 appendix B, SHA-1.
     *
     * @return iterable<string, array{int, string}>
     */
    public static function rfcVectors(): iterable
    {
        yield '59' => [59, '94287082'];
        yield '1111111109' => [1111111109, '07081804'];
        yield '1111111111' => [1111111111, '14050471'];
        yield '1234567890' => [1234567890, '89005924'];
        yield '2000000000' => [2000000000, '69279037'];
        yield '20000000000' => [20000000000, '65353130'];
    }

    #[DataProvider('rfcVectors')]
    public function testMatchesTheRfcTestVectors(int $timestamp, string $expected): void
    {
        self::assertSame($expected, Totp::code(self::RFC_SECRET, Totp::step($timestamp), 8));
        self::assertSame(substr($expected, 2), Totp::code(self::RFC_SECRET, Totp::step($timestamp)));
    }

    public function testAcceptsOneStepOfClockDrift(): void
    {
        $now = 1_800_000_000;
        $step = Totp::step($now);

        self::assertSame($step - 1, Totp::verify(self::RFC_SECRET, Totp::code(self::RFC_SECRET, $step - 1), $now, null));
        self::assertSame($step + 1, Totp::verify(self::RFC_SECRET, Totp::code(self::RFC_SECRET, $step + 1), $now, null));
        self::assertNull(Totp::verify(self::RFC_SECRET, Totp::code(self::RFC_SECRET, $step - 2), $now, null));
        self::assertNull(Totp::verify(self::RFC_SECRET, Totp::code(self::RFC_SECRET, $step + 2), $now, null));
    }

    public function testRejectsAReusedOrOlderStep(): void
    {
        $now = 1_800_000_000;
        $step = Totp::step($now);
        $code = Totp::code(self::RFC_SECRET, $step);

        self::assertNull(Totp::verify(self::RFC_SECRET, $code, $now, $step));
        self::assertNull(Totp::verify(self::RFC_SECRET, Totp::code(self::RFC_SECRET, $step - 1), $now, $step));
        self::assertSame($step + 1, Totp::verify(self::RFC_SECRET, Totp::code(self::RFC_SECRET, $step + 1), $now, $step));
    }

    public function testRejectsMalformedCodes(): void
    {
        self::assertNull(Totp::verify(self::RFC_SECRET, '12345', 1_800_000_000, null));
        self::assertNull(Totp::verify(self::RFC_SECRET, '12345a', 1_800_000_000, null));
        self::assertNull(Totp::verify(self::RFC_SECRET, '', 1_800_000_000, null));
    }

    public function testProvisioningUriFollowsTheKeyUriFormat(): void
    {
        $uri = Totp::provisioningUri('Workplace', 'anna@example.test', 'foobar');

        self::assertSame('otpauth://totp/Workplace:anna%40example.test?secret=MZXW6YTBOI&issuer=Workplace&algorithm=SHA1&digits=6&period=30', $uri);
    }

    /**
     * RFC 4648 section 10, without padding.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function base32Vectors(): iterable
    {
        yield 'empty' => ['', ''];
        yield 'f' => ['f', 'MY'];
        yield 'fo' => ['fo', 'MZXQ'];
        yield 'foo' => ['foo', 'MZXW6'];
        yield 'foob' => ['foob', 'MZXW6YQ'];
        yield 'fooba' => ['fooba', 'MZXW6YTB'];
        yield 'foobar' => ['foobar', 'MZXW6YTBOI'];
    }

    #[DataProvider('base32Vectors')]
    public function testBase32MatchesTheRfc(string $plain, string $encoded): void
    {
        self::assertSame($encoded, Base32::encode($plain));
        self::assertSame($plain, Base32::decode($encoded));
        self::assertSame($plain, Base32::decode(strtolower($encoded)));
    }

    public function testRecoveryCodesHaveTheDocumentedShape(): void
    {
        $codes = array_map(RecoveryCode::generate(...), range(1, 50));

        foreach ($codes as $code) {
            self::assertMatchesRegularExpression('/^[a-z2-7]{5}-[a-z2-7]{5}$/', $code);
        }

        self::assertCount(50, array_unique($codes));
        self::assertSame('abcdefghij', RecoveryCode::normalise(' ABCDE-fghij '));
        self::assertSame('abcdefghij', RecoveryCode::normalise('abcde fghij'));
    }
}
