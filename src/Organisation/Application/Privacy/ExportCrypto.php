<?php

declare(strict_types=1);

namespace App\Organisation\Application\Privacy;

use SensitiveParameter;

/** Encryption at rest of subject exports (S03-S07); the export ID binds the ciphertext. */
interface ExportCrypto
{
    public function encrypt(#[SensitiveParameter] string $plain, string $exportId): string;

    public function decrypt(string $cipher, string $exportId): string;
}
