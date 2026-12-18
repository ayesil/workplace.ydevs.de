<?php

declare(strict_types=1);

namespace App\Organisation\Infrastructure\Privacy;

use App\Organisation\Application\Privacy\ExportCrypto;
use RuntimeException;
use SensitiveParameter;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * XChaCha20-Poly1305 with `PRIVACY_EXPORT_KEY` (ADR-0002: feature keys are
 * environment secrets). Exports live at most 7 days, so a key change only
 * makes open exports unreadable; there is no previous key.
 */
#[AsAlias(ExportCrypto::class)]
final readonly class SodiumExportCrypto implements ExportCrypto
{
    private string $key;

    public function __construct(
        #[Autowire(env: 'PRIVACY_EXPORT_KEY')]
        #[SensitiveParameter]
        string $key,
    ) {
        $decoded = base64_decode($key, true);
        if (false === $decoded || \SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES !== \strlen($decoded)) {
            throw new RuntimeException('PRIVACY_EXPORT_KEY must be 32 random bytes, base64-encoded.');
        }
        $this->key = $decoded;
    }

    public function encrypt(#[SensitiveParameter] string $plain, string $exportId): string
    {
        $nonce = random_bytes(\SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);

        return $nonce.sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($plain, $exportId, $nonce, $this->key);
    }

    public function decrypt(string $cipher, string $exportId): string
    {
        $nonce = substr($cipher, 0, \SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $plain = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($cipher, \SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES), $exportId, $nonce, $this->key);
        if (false === $plain) {
            throw new RuntimeException('The export cannot be decrypted.');
        }

        return $plain;
    }
}
