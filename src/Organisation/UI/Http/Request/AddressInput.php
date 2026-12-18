<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http\Request;

use App\Organisation\Domain\Address;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class AddressInput
{
    public function __construct(
        #[Assert\Length(max: 120)]
        public ?string $street = null,
        #[Assert\Length(max: 10)]
        public ?string $postalCode = null,
        #[Assert\Length(max: 80)]
        public ?string $city = null,
        #[Assert\Country]
        public ?string $country = 'DE',
    ) {
    }

    public function toAddress(): Address
    {
        $clean = static fn (?string $value): ?string => null === $value || '' === trim($value) ? null : trim($value);

        return new Address($clean($this->street), $clean($this->postalCode), $clean($this->city), $clean($this->country));
    }
}
