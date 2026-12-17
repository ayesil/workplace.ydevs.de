<?php

declare(strict_types=1);

namespace App\Shared\Application\Privacy;

interface PersonalDataRegistry
{
    /**
     * @return list<PersonalDataField> sorted by entity and field
     */
    public function fields(): array;
}
