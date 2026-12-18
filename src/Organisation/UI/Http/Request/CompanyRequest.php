<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CompanyRequest
{
    public function __construct(
        #[Assert\Length(min: 1, max: 160, normalizer: 'trim')]
        public ?string $legalName = null,
        #[Assert\Valid]
        public ?AddressInput $address = null,
        #[Assert\Regex('/^[A-Z]{2}[A-Z0-9]{2,13}$/', message: 'validation.vat_id.format')]
        public ?string $vatId = null,
        #[Assert\Choice(choices: ['de', 'en'])]
        public ?string $defaultLocale = null,
        #[Assert\Timezone]
        public ?string $timezone = null,
        #[Assert\Range(min: 1, max: 36)]
        public ?int $anonymiseAfterMonths = null,
    ) {
    }
}
