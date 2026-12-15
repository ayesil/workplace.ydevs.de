<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Console;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\HttpKernel\KernelInterface;

final readonly class CronTickRunner
{
    public function __construct(private KernelInterface $kernel)
    {
    }

    public function run(int $timeLimit): int
    {
        $application = new Application($this->kernel);
        $application->setAutoExit(false);

        $command = $application->find('app:cron:tick');

        return $command->run(new ArrayInput(['--time-limit' => (string) $timeLimit]), new NullOutput());
    }
}
