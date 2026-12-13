<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Id;

use App\Shared\Domain\Id\IdGenerator;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Uid\UuidV7;

#[AsAlias(IdGenerator::class)]
final readonly class UuidV7IdGenerator implements IdGenerator
{
    public function __construct(private ClockInterface $clock)
    {
    }

    public function generate(): UuidV7
    {
        return new UuidV7(UuidV7::generate($this->clock->now()));
    }
}
