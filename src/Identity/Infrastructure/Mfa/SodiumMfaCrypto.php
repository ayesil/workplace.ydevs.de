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
 * Format: `v2.<key id>.` + base64url(nonce || ciphertext). During a key
 * rotation `MFA_ENCRYPTION_KEY_PREVIOUS` still decrypts old secrets and
 * still matches recovery codes hashed with it (runbook: rotate the MFA key).
 */
#[AsAlias(MfaCrypto::class)]
final readonly class SodiumMfaCrypto implements MfaCrypto
{
    private const string CONTEXT = 'wp_mfa__';

    /** @var array<string, array{encryption: string, hash: string}> key ID => subkeys, current key first */
    private array $keys;

    private string $currentKeyId;

    public function __construct(
        #[Autowire(env: 'MFA_ENCRYPTION_KEY')]
        #[SensitiveParameter]
        string $key,
        #[Autowire(env: 'default::MFA_ENCRYPTION_KEY_PREVIOUS')]
        #[SensitiveParameter]
        ?string $previousKey = null,
    ) {
        $keys = [];
        foreach (array_filter([$key, $previousKey], static fn (?string $value): bool => null !== $value && '' !== $value) as $encoded) {
            $master = base64_decode($encoded, true);
            if (false === $master || \SODIUM_CRYPTO_KDF_KEYBYTES !== \strlen($master)) {
                throw new RuntimeException('MFA keys must be 32 random bytes, base64-encoded.');
            }

            $keys[substr(sodium_bin2hex(sodium_crypto_generichash($master, '', 16)), 0, 8)] = [
                'encryption' => sodium_crypto_kdf_derive_from_key(\SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES, 1, self::CONTEXT, $master),
                'hash' => sodium_crypto_kdf_derive_from_key(\SODIUM_CRYPTO_GENERICHASH_KEYBYTES, 2, self::CONTEXT, $master),
            ];
        }

        if ([] === $keys) {
            throw new RuntimeException('MFA_ENCRYPTION_KEY must be 32 random bytes, base64-encoded.');
        }

        $this->keys = $keys;
        $this->currentKeyId = array_key_first($keys);
    }

    public function encryptSecret(#[SensitiveParameter] string $secret, UserId $user): string
    {
        $nonce = random_bytes(\SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $ciphertext = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($secret, $user->toString(), $nonce, $this->keys[$this->currentKeyId]['encryption']);

        return 'v2.'.$this->currentKeyId.'.'.sodium_bin2base64($nonce.$ciphertext, \SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
    }

    public function decryptSecret(string $ciphertext, UserId $user): string
    {
        $parts = explode('.', $ciphertext);
        [$candidates, $payload] = match (true) {
            3 === \count($parts) && 'v2' === $parts[0] => [isset($this->keys[$parts[1]]) ? [$this->keys[$parts[1]]] : [], $parts[2]],
            2 === \count($parts) && 'v1' === $parts[0] => [array_values($this->keys), $parts[1]],
            default => throw new RuntimeException('Unknown MFA secret format.'),
        };

        $raw = sodium_base642bin($payload, \SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
        $nonce = substr($raw, 0, \SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        foreach ($candidates as $key) {
            $plain = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($raw, \SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES), $user->toString(), $nonce, $key['encryption']);
            if (false !== $plain) {
                return $plain;
            }
        }

        throw new RuntimeException('The MFA secret cannot be decrypted with the configured keys.');
    }

    public function isCurrent(string $ciphertext): bool
    {
        return str_starts_with($ciphertext, 'v2.'.$this->currentKeyId.'.');
    }

    public function hashRecoveryCode(#[SensitiveParameter] string $normalisedCode): string
    {
        return $this->hashWith($this->keys[$this->currentKeyId]['hash'], $normalisedCode);
    }

    public function recoveryCodeHashCandidates(#[SensitiveParameter] string $normalisedCode): array
    {
        return array_values(array_map(fn (array $key): string => $this->hashWith($key['hash'], $normalisedCode), $this->keys));
    }

    private function hashWith(string $key, string $code): string
    {
        return sodium_bin2hex(sodium_crypto_generichash($code, $key, 32));
    }
}
