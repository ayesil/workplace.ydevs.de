<?php

declare(strict_types=1);

namespace App\Identity\UI\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SwitchTenantRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'validation.required')]
        #[Assert\Uuid(message: 'validation.invalid')]
        public string $tenantId = '',
    ) {
    }
}
