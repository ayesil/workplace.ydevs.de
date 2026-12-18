<?php

declare(strict_types=1);

namespace App\Tenant\UI\Http\Request;

use SensitiveParameter;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class RedeemInvitationCodeRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 63)]
        public string $tenant = '',
        #[Assert\NotBlank]
        #[Assert\Length(max: 12)]
        #[SensitiveParameter]
        public string $code = '',
    ) {
    }
}
