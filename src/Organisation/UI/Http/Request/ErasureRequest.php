<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ErasureRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 120)]
        public string $confirmation = '',
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 500)]
        public string $reason = '',
    ) {
    }
}
