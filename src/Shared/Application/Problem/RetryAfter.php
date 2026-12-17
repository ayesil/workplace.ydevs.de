<?php

declare(strict_types=1);

namespace App\Shared\Application\Problem;

/** A 429 problem that tells the client when to try again (`Retry-After`). */
interface RetryAfter
{
    public function retryAfterSeconds(): int;
}
