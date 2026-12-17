<?php

declare(strict_types=1);

namespace App\Tenant\UI\Http\Request;

use App\Tenant\Domain\Role\Role;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class RoleRequest
{
    /**
     * @param list<string>|null $permissions
     */
    public function __construct(
        #[Assert\NotBlank(message: 'validation.required', allowNull: true)]
        #[Assert\Length(max: Role::MAX_NAME_LENGTH, maxMessage: 'validation.too_long')]
        public ?string $name = null,
        #[Assert\Count(max: 500)]
        #[Assert\All([new Assert\Type('string'), new Assert\Length(max: 120)])]
        public ?array $permissions = null,
    ) {
    }
}
