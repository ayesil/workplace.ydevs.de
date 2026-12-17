<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Mfa;

use App\Identity\Application\Mfa\MfaCrypto;
use App\Shared\Domain\Id\UserId;
use RuntimeException;
use SensitiveParameter;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * XChaCha20-Poly1305 for TOTP secrets and keyed BLAKE2b for recovery codes,
 * both with subkeys derived from `MFA_ENCRYPTION_KEY` (ADR-0002: feature keys
 * are environment secrets). The account ID is the associated data, so a
 * ciphertext copied to another account fails to decrypt.
 *
 * Format: `v1.` + base64url(nonce || ciphertext). The version prefix allows a
 * key rotation later (runbook).
 */
#[AsAlias(MfaCrypto::class)]
final readonly class SodiumMfaCrypto implements MfaCrypto
{
    private const string VERSION = 'v1.';

    private const string CONTEXT = 'wp_mfa__';

    private string $encryptionKey;

    private string $hashKey;

    public function __construct(
        #[Autowire(env: 'MFA_ENCRYPTION_KEY')]
        #[SensitiveParameter]
        string $key,
    ) {
        $master = base64_decode($key, true);
        if (false === $master || \SODIUM_CRYPTO_KDF_KEYBYTES !== \strlen($master)) {
            throw new RuntimeException('MFA_ENCRYPTION_KEY must be 32 random bytes, base64-encoded.');
        }

        $this->encryptionKey = sodium_crypto_kdf_derive_from_key(\SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES, 1, self::CONTEXT, $master);
        $this->hashKey = sodium_crypto_kdf_derive_from_key(\SODIUM_CRYPTO_GENERICHASH_KEYBYTES, 2, self::CONTEXT, $master);
    }

    public function encryptSecret(#[SensitiveParameter] string $secret, UserId $user): string
    {
        $nonce = random_bytes(\SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $ciphertext = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($secret, $user->toString(), $nonce, $this->encryptionKey);

        return self::VERSION.sodium_bin2base64($nonce.$ciphertext, \SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
    }

    public function decryptSecret(string $ciphertext, UserId $user): string
    {
        if (!str_starts_with($ciphertext, self::VERSION)) {
            throw new RuntimeException('Unknown MFA secret format.');
        }

        $raw = sodium_base642bin(substr($ciphertext, \strlen(self::VERSION)), \SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
        $nonce = substr($raw, 0, \SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $plain = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($raw, \SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES), $user->toString(), $nonce, $this->encryptionKey);
        if (false === $plain) {
            throw new RuntimeException('The MFA secret cannot be decrypted with this key.');
        }

        return $plain;
    }

    public function hashRecoveryCode(#[SensitiveParameter] string $normalisedCode): string
    {
        return sodium_bin2hex(sodium_crypto_generichash($normalisedCode, $this->hashKey, 32));
    }
}
