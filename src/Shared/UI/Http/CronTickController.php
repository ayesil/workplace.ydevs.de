<?php

declare(strict_types=1);

namespace App\Shared\UI\Http;

use App\Shared\Infrastructure\Console\CronTickRunner;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final readonly class CronTickController
{
    public function __construct(
        private CronTickRunner $runner,
        #[Autowire(service: 'monolog.logger.cron')]
        private LoggerInterface $logger,
        #[Autowire(env: 'CRON_HTTP_USER')]
        private string $username,
        #[Autowire(env: 'CRON_HTTP_PASSWORD')]
        private string $password,
        #[Autowire(env: 'int:CRON_HTTP_TIME_LIMIT')]
        private int $timeLimit,
    ) {
    }

    #[Route('/_internal/cron/tick', name: 'internal_cron_tick', methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        if (!$request->isSecure() || '' === $this->username || '' === $this->password) {
            throw new NotFoundHttpException();
        }

        $validUser = hash_equals($this->username, $request->getUser() ?? '');
        $validPassword = hash_equals($this->password, $request->getPassword() ?? '');
        if (!$validUser || !$validPassword) {
            throw new NotFoundHttpException();
        }

        $startedAt = hrtime(true);
        $exitCode = $this->runner->run(min(50, max(1, $this->timeLimit)));
        $durationMilliseconds = (int) ((hrtime(true) - $startedAt) / 1_000_000);
        if (0 !== $exitCode) {
            $this->logger->error('Scheduled cron tick failed.', ['exit_code' => $exitCode, 'duration_ms' => $durationMilliseconds]);

            return new Response('', Response::HTTP_SERVICE_UNAVAILABLE, ['Cache-Control' => 'no-store']);
        }

        $this->logger->info('Scheduled cron tick completed.', ['duration_ms' => $durationMilliseconds]);

        return new Response('', Response::HTTP_NO_CONTENT, ['Cache-Control' => 'no-store']);
    }
}
