<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Mfa;

use App\Identity\Infrastructure\Mfa\SodiumMfaCrypto;
use App\Shared\Domain\Id\UserId;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Uid\Uuid;

#[Group('step-01')]
final class SodiumMfaCryptoTest extends TestCase
{
    public function testSecretRoundTripsOnlyForTheSameAccountAndKey(): void
    {
        $crypto = new SodiumMfaCrypto(base64_encode(str_repeat('k', 32)));
        $anna = UserId::fromUuid(Uuid::v7());

        $ciphertext = $crypto->encryptSecret('raw-secret-bytes', $anna);

        self::assertStringStartsWith('v2.', $ciphertext);
        self::assertStringNotContainsString('raw-secret-bytes', $ciphertext);
        self::assertNotSame($ciphertext, $crypto->encryptSecret('raw-secret-bytes', $anna), 'Every encryption uses a new nonce.');
        self::assertSame('raw-secret-bytes', $crypto->decryptSecret($ciphertext, $anna));

        try {
            $crypto->decryptSecret($ciphertext, UserId::fromUuid(Uuid::v7()));
            self::fail('A secret copied to another account must not decrypt.');
        } catch (RuntimeException) {
        }

        $this->expectException(RuntimeException::class);
        new SodiumMfaCrypto(base64_encode(str_repeat('x', 32)))->decryptSecret($ciphertext, $anna);
    }

    public function testRecoveryCodeHashDependsOnTheKey(): void
    {
        $first = new SodiumMfaCrypto(base64_encode(str_repeat('k', 32)));
        $second = new SodiumMfaCrypto(base64_encode(str_repeat('x', 32)));

        self::assertSame($first->hashRecoveryCode('abcdefghij'), $first->hashRecoveryCode('abcdefghij'));
        self::assertNotSame($first->hashRecoveryCode('abcdefghij'), $second->hashRecoveryCode('abcdefghij'));
        self::assertNotSame(hash('sha256', 'abcdefghij'), $first->hashRecoveryCode('abcdefghij'));
        self::assertSame(64, \strlen($first->hashRecoveryCode('abcdefghij')));
    }

    public function testRejectsAWeakOrMissingKey(): void
    {
        $this->expectException(RuntimeException::class);

        new SodiumMfaCrypto('');
    }

    public function testRotationKeepsOldSecretsAndCodesWorkingUntilReencrypted(): void
    {
        $old = base64_encode(str_repeat('o', 32));
        $new = base64_encode(str_repeat('n', 32));
        $anna = UserId::fromUuid(Uuid::v7());
        $before = new SodiumMfaCrypto($old);
        $ciphertext = $before->encryptSecret('raw-secret-bytes', $anna);
        $oldHash = $before->hashRecoveryCode('abcdefghij');

        $during = new SodiumMfaCrypto($new, $old);
        self::assertFalse($during->isCurrent($ciphertext));
        self::assertSame('raw-secret-bytes', $during->decryptSecret($ciphertext, $anna));
        self::assertContains($oldHash, $during->recoveryCodeHashCandidates('abcdefghij'));
        $reencrypted = $during->encryptSecret($during->decryptSecret($ciphertext, $anna), $anna);
        self::assertTrue($during->isCurrent($reencrypted));

        $after = new SodiumMfaCrypto($new);
        self::assertSame('raw-secret-bytes', $after->decryptSecret($reencrypted, $anna));
        $this->expectException(RuntimeException::class);
        $after->decryptSecret($ciphertext, $anna);
    }

    public function testReadsTheFirstFormatWithoutKeyId(): void
    {
        $key = base64_encode(str_repeat('k', 32));
        $crypto = new SodiumMfaCrypto($key);
        $anna = UserId::fromUuid(Uuid::v7());
        $v2 = $crypto->encryptSecret('raw', $anna);
        $v1 = 'v1.'.explode('.', $v2)[2];

        self::assertSame('raw', $crypto->decryptSecret($v1, $anna));
    }
}
