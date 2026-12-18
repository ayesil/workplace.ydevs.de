<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http\Request;

use App\Organisation\Application\Setup\DepartmentTemplates;
use App\Organisation\Domain\Location\Bundesland;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class SetupRequest
{
    /**
     * @param array<string, mixed> $answers
     */
    public function __construct(
        #[Assert\Range(min: 1, max: 7)]
        public int $step = 1,
        #[Assert\Collection(fields: [
            'industry' => new Assert\Optional([new Assert\Choice(callback: [DepartmentTemplates::class, 'industries'])]),
            'size' => new Assert\Optional([new Assert\Choice(choices: DepartmentTemplates::SIZES)]),
            'locations' => new Assert\Optional([new Assert\Count(max: 20), new Assert\All([new Assert\Collection(fields: [
                'name' => [new Assert\NotBlank(normalizer: 'trim'), new Assert\Length(max: 80)],
                'bundesland' => [new Assert\NotBlank(), new Assert\Choice(callback: [self::class, 'bundeslaender'])],
            ])])]),
            'departments' => new Assert\Optional([new Assert\Count(max: 50), new Assert\All([new Assert\NotBlank(normalizer: 'trim'), new Assert\Length(max: 80)])]),
            'modules' => new Assert\Optional([new Assert\Count(max: 40), new Assert\All([new Assert\Type('string'), new Assert\Length(max: 40)])]),
            'admins' => new Assert\Optional([new Assert\Count(max: 10), new Assert\All([new Assert\Collection(fields: [
                'email' => [new Assert\NotBlank(), new Assert\Email(), new Assert\Length(max: 180)],
                'role' => [new Assert\Choice(choices: ['admin', 'hr'])],
            ])])]),
        ])]
        public array $answers = [],
    ) {
    }

    /**
     * @return list<string>
     */
    public static function bundeslaender(): array
    {
        return array_map(static fn (Bundesland $state): string => $state->value, Bundesland::cases());
    }
}
