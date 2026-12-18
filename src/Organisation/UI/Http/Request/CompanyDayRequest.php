<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CompanyDayRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Date]
        public string $date = '',
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 80)]
        public string $name = '',
        #[Assert\Uuid]
        public ?string $locationId = null,
    ) {
    }
}
