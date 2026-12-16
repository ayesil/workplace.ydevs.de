<?php

declare(strict_types=1);

namespace App\Shared\Application\Privacy;

use App\Shared\Domain\Privacy\PersonalDataCategory;

final readonly class PersonalDataField
{
    public function __construct(
        public string $entity,
        public string $field,
        public PersonalDataCategory $category,
        public string $retention,
        public bool $tenantOwned,
    ) {
    }

    /**
     * @return array{entity: string, field: string, category: string, retention: string, tenantOwned: bool}
     */
    public function toArray(): array
    {
        return [
            'entity' => $this->entity,
            'field' => $this->field,
            'category' => $this->category->value,
            'retention' => $this->retention,
            'tenantOwned' => $this->tenantOwned,
        ];
    }
}
