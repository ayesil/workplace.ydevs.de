<?php

declare(strict_types=1);

namespace App\Identity\Application\Mfa;

use SensitiveParameter;

final readonly class TotpEnrolment
{
    public function __construct(
        #[SensitiveParameter]
        public string $manualKey,
        #[SensitiveParameter]
        public string $provisioningUri,
        public string $qrCode,
    ) {
    }
}
