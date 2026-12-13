<?php

declare(strict_types=1);

namespace App\Shared\UI\Http;

use App\Shared\Infrastructure\Health\HeartbeatStore;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use OpenApi\Attributes as OA;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

final readonly class HealthController
{
    /** Heartbeat older than this means cron, scheduler or queue is stuck. */
    public const int MAX_HEARTBEAT_AGE_SECONDS = 180;

    public function __construct(
        private Connection $connection,
        private HeartbeatStore $heartbeats,
        private ClockInterface $clock,
        #[Autowire(env: 'HEALTH_READY_TOKEN')]
        private string $readyToken,
        #[Autowire('%env(resolve:STORAGE_DIR)%')]
        private string $storageDir,
    ) {
    }

    #[Route('/health', name: 'health_live', methods: ['GET'])]
    #[OA\Get(summary: 'Liveness probe', tags: ['Health'])]
    #[OA\Response(response: 200, description: 'The application is running.', content: new OA\JsonContent(properties: [new OA\Property(property: 'status', type: 'string', example: 'ok')]))]
    public function live(): JsonResponse
    {
        return new JsonResponse(['status' => 'ok'], headers: ['Cache-Control' => 'no-store']);
    }

    /**
     * Readiness with details. Hidden (404) without a valid token so that
     * nothing about the infrastructure is public.
     */
    #[Route('/health/ready', name: 'health_ready', methods: ['GET'])]
    public function ready(Request $request): JsonResponse
    {
        $token = $request->headers->get('X-Health-Token', '');
        if ('' === $this->readyToken || !hash_equals($this->readyToken, $token)) {
            throw new NotFoundHttpException();
        }

        $checks = [
            'database' => $this->checkDatabase(),
            'storage' => is_dir($this->storageDir) ? is_writable($this->storageDir) : is_writable(\dirname($this->storageDir)),
            'heartbeat' => $this->checkHeartbeat(),
        ];
        $lastHeartbeat = $this->heartbeats->lastHandledAt();
        $ok = !\in_array(false, $checks, true);

        return new JsonResponse([
            'status' => $ok ? 'ok' : 'degraded',
            'checks' => $checks,
            'heartbeatAgeSeconds' => $lastHeartbeat instanceof DateTimeImmutable ? $this->clock->now()->getTimestamp() - $lastHeartbeat->getTimestamp() : null,
        ], $ok ? 200 : 503, ['Cache-Control' => 'no-store']);
    }

    private function checkDatabase(): bool
    {
        try {
            $value = $this->connection->fetchOne('SELECT 1');

            return 1 === $value || '1' === $value;
        } catch (Throwable) {
            return false;
        }
    }

    private function checkHeartbeat(): bool
    {
        $last = $this->heartbeats->lastHandledAt();

        return $last instanceof DateTimeImmutable && $this->clock->now()->getTimestamp() - $last->getTimestamp() <= self::MAX_HEARTBEAT_AGE_SECONDS;
    }
}
