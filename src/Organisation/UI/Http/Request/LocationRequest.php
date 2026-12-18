<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http\Request;

use App\Organisation\Domain\Location\Bundesland;
use App\Organisation\Domain\UnitStatus;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class LocationRequest
{
    public function __construct(
        #[Assert\Length(min: 1, max: 80, normalizer: 'trim')]
        public ?string $name = null,
        #[Assert\Choice(callback: [self::class, 'bundeslaender'])]
        public ?string $bundesland = null,
        #[Assert\Timezone]
        public ?string $timezone = null,
        #[Assert\Valid]
        public ?AddressInput $address = null,
        #[Assert\Choice(callback: [self::class, 'statuses'])]
        public ?string $status = null,
    ) {
    }

    /**
     * @return list<string>
     */
    public static function bundeslaender(): array
    {
        return array_map(static fn (Bundesland $state): string => $state->value, Bundesland::cases());
    }

    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return array_map(static fn (UnitStatus $status): string => $status->value, UnitStatus::cases());
    }
}
