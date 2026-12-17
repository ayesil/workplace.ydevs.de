<?php

declare(strict_types=1);

namespace App\Identity\Application\Login;

use SensitiveParameter;

final readonly class LoginAttempt
{
    public function __construct(
        public string $identifier,
        #[SensitiveParameter]
        public string $password,
        public ?string $tenantSlug,
        public ?string $userAgent,
        public ?string $clientIp,
    ) {
    }
}
