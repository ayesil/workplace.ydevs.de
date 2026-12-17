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

        self::assertStringStartsWith('v1.', $ciphertext);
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
}
