<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Setup;

interface SetupStateRepository
{
    public function add(SetupState $state): void;

    /** The state of the current tenant. */
    public function find(): ?SetupState;
}
