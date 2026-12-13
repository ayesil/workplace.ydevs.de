<?php

declare(strict_types=1);

namespace App\Shared\Domain\Id;

use Symfony\Component\Uid\Uuid;

interface IdGenerator
{
    public function generate(): Uuid;
}
