<?php

declare(strict_types=1);

namespace App\Organisation\Infrastructure\Doctrine;

use App\Organisation\Application\Invitation\InvitationQueueProbe;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/** Reads only a flag, no tenant data, so it does not go through the tenant filter. */
#[AsAlias(InvitationQueueProbe::class)]
final readonly class DbalInvitationQueueProbe implements InvitationQueueProbe
{
    public function __construct(private Connection $connection)
    {
    }

    public function hasQueuedMail(): bool
    {
        return false !== $this->connection->fetchOne("SELECT 1 FROM organisation_invitation WHERE mail_status = 'queued' AND status = 'pending' LIMIT 1");
    }
}
