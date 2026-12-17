<?php

declare(strict_types=1);

namespace App\Identity\Application\Mfa;

use App\Shared\Domain\Id\UserId;
use SensitiveParameter;

interface MfaCrypto
{
    /** Authenticated encryption bound to the account, so a secret copied to another account does not decrypt. */
    public function encryptSecret(#[SensitiveParameter] string $secret, UserId $user): string;

    public function decryptSecret(string $ciphertext, UserId $user): string;

    /** True when $ciphertext uses the current key (key rotation, `app:mfa:reencrypt`). */
    public function isCurrent(string $ciphertext): bool;

    /** Keyed hash of a normalised recovery code; a database dump alone cannot test guesses. */
    public function hashRecoveryCode(#[SensitiveParameter] string $normalisedCode): string;

    /**
     * Hashes with the current and, during a rotation, the previous key.
     *
     * @return list<string>
     */
    public function recoveryCodeHashCandidates(#[SensitiveParameter] string $normalisedCode): array;
}
