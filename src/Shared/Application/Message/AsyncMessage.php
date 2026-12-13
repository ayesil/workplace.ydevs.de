<?php

declare(strict_types=1);

namespace App\Shared\Application\Message;

/**
 * Marker for messages handled asynchronously. They are routed to the `async`
 * transport and processed by the cron tick (phase 1) or workers (phase 2).
 */
interface AsyncMessage
{
}
