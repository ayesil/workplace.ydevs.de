<?php

declare(strict_types=1);

namespace App\Organisation\Application\Invitation;

use App\Organisation\Domain\Invitation\Invitation;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** How long invitations stay valid (S03-B07; 14 days unless configured). */
final readonly class InvitationValidity
{
    public function __construct(
        #[Autowire(env: 'default::int:INVITATION_VALID_DAYS')]
        private ?int $configured = null,
    ) {
    }

    public function days(): int
    {
        return max(1, min(60, $this->configured ?? Invitation::DEFAULT_VALID_DAYS));
    }
}
