<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Application\Api\CurrentSession;
use App\Identity\Application\Api\SessionPrincipal;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(CurrentSession::class)]
final readonly class SecurityCurrentSession implements CurrentSession
{
    public function __construct(private Security $security)
    {
    }

    public function principal(): ?SessionPrincipal
    {
        $user = $this->security->getUser();

        return $user instanceof AuthenticatedMember ? $user->principal() : null;
    }
}
