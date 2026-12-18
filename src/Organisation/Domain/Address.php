<?php

declare(strict_types=1);

namespace App\Organisation\Domain;

use Doctrine\ORM\Mapping as ORM;

/** A postal address of a company or a location; every part is optional. */
#[ORM\Embeddable]
final class Address
{
    public function __construct(
        #[ORM\Column(length: 120, nullable: true)]
        public ?string $street = null,
        #[ORM\Column(length: 10, nullable: true)]
        public ?string $postalCode = null,
        #[ORM\Column(length: 80, nullable: true)]
        public ?string $city = null,
        #[ORM\Column(length: 2, nullable: true)]
        public ?string $country = 'DE',
    ) {
    }

    /**
     * @return array{street: string|null, postalCode: string|null, city: string|null, country: string|null}
     */
    public function toArray(): array
    {
        return ['street' => $this->street, 'postalCode' => $this->postalCode, 'city' => $this->city, 'country' => $this->country];
    }
}
