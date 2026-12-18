<?php

declare(strict_types=1);

namespace App\Tenant\UI\Http\Request;

use SensitiveParameter;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class AcceptInvitationRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 120)]
        public string $displayName = '',
        #[Assert\NotBlank]
        #[SensitiveParameter]
        public string $password = '',
        #[Assert\IsTrue(message: 'validation.terms.required')]
        public bool $acceptTerms = false,
    ) {
    }
}
