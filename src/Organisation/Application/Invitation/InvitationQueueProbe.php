<?php

declare(strict_types=1);

namespace App\Organisation\Application\Invitation;

/** A cheap check that runs every minute, so the platform access is recorded only when there is work. */
interface InvitationQueueProbe
{
    public function hasQueuedMail(): bool;
}
