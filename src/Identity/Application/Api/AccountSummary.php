<?php

declare(strict_types=1);

namespace App\Identity\Application\Api;

use App\Shared\Domain\Id\UserId;

final readonly class AccountSummary
{
    public function __construct(
        public UserId $id,
        public string $displayName,
        public ?string $email,
        public string $locale,
    ) {
    }
}
