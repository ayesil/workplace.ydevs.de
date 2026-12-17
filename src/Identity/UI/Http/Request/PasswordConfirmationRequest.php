<?php

declare(strict_types=1);

namespace App\Identity\UI\Http\Request;

use SensitiveParameter;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class PasswordConfirmationRequest
{
    public function __construct(
        #[SensitiveParameter]
        #[Assert\NotBlank(message: 'validation.required')]
        #[Assert\Length(max: 4096, maxMessage: 'validation.too_long')]
        public string $password = '',
    ) {
    }
}
