<?php

declare(strict_types=1);

namespace App\Identity\Application\Api;

interface CurrentSession
{
    /** Null for anonymous requests. */
    public function principal(): ?SessionPrincipal;
}
