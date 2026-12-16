<?php

declare(strict_types=1);

namespace App\Identity\UI\Http\Request;

use SensitiveParameter;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ResetPasswordRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'validation.required')]
        #[Assert\Length(max: 100, maxMessage: 'validation.too_long')]
        public string $token = '',
        #[SensitiveParameter]
        #[Assert\NotBlank(message: 'validation.required')]
        #[Assert\Length(max: 4096, maxMessage: 'validation.too_long')]
        public string $password = '',
    ) {
    }
}
