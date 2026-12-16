<?php

declare(strict_types=1);

namespace App\Identity\UI\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ForgotPasswordRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'validation.required')]
        #[Assert\Length(max: 254, maxMessage: 'validation.too_long')]
        public string $email = '',
    ) {
    }
}
