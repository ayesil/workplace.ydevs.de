<?php

declare(strict_types=1);

namespace App\Identity\UI\Http;

use App\Identity\Application\Api\CurrentSession;
use App\Identity\Application\Api\SessionPrincipal;
use App\Identity\Application\IdentityPermissions;
use App\Identity\Application\Session\MySessions;
use App\Identity\Domain\Session\UserSession;
use App\Identity\Domain\Session\UserSessionId;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final readonly class MySessionsController
{
    public function __construct(
        private CurrentSession $currentSession,
        private MySessions $sessions,
    ) {
    }

    #[Route('/api/v1/me/sessions', name: 'api_me_sessions', methods: ['GET'])]
    #[IsGranted(IdentityPermissions::SESSION_MANAGE_OWN)]
    #[OA\Get(summary: 'List own sessions in the current tenant', tags: ['Me'])]
    #[OA\Response(response: 200, description: 'Valid sessions, most recently used first.', content: new OA\JsonContent(required: ['items'], properties: [
        new OA\Property(property: 'items', type: 'array', items: new OA\Items(required: ['id', 'current', 'createdAt', 'lastSeenAt', 'device', 'network', 'mfaPassed'], properties: [
            new OA\Property(property: 'id', type: 'string', format: 'uuid'),
            new OA\Property(property: 'current', type: 'boolean'),
            new OA\Property(property: 'createdAt', type: 'string', format: 'date-time'),
            new OA\Property(property: 'lastSeenAt', type: 'string', format: 'date-time'),
            new OA\Property(property: 'device', type: 'string', example: 'Firefox on Windows'),
            new OA\Property(property: 'network', type: 'string', example: '203.0.113.0/24', nullable: true),
            new OA\Property(property: 'mfaPassed', type: 'boolean'),
        ], type: 'object')),
    ]))]
    #[OA\Response(response: 401, description: 'Not signed in.')]
    public function list(): JsonResponse
    {
        $principal = $this->principal();

        return new JsonResponse(['items' => array_map(static fn (UserSession $session): array => [
            'id' => $session->id()->toString(),
            'current' => $session->id()->equals($principal->sessionId),
            'createdAt' => $session->createdAt()->format(\DATE_ATOM),
            'lastSeenAt' => $session->lastSeenAt()->format(\DATE_ATOM),
            'device' => $session->userAgentFamily(),
            'network' => $session->ipPrefix(),
            'mfaPassed' => $session->mfaPassed(),
        ], $this->sessions->list($principal))], headers: ['Cache-Control' => 'no-store']);
    }

    #[Route('/api/v1/me/sessions/{id}', name: 'api_me_session_revoke', requirements: ['id' => Requirement::UUID], methods: ['DELETE'])]
    #[IsGranted(IdentityPermissions::SESSION_MANAGE_OWN)]
    #[OA\Delete(summary: 'Sign out one own session', tags: ['Me'])]
    #[OA\Response(response: 204, description: 'The session is ended; its next request returns 401.')]
    #[OA\Response(response: 404, description: 'Not an open session of the current member.')]
    public function revoke(string $id): Response
    {
        $this->sessions->revoke($this->principal(), UserSessionId::fromString($id));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    #[Route('/api/v1/me/sessions', name: 'api_me_sessions_revoke_others', methods: ['DELETE'])]
    #[IsGranted(IdentityPermissions::SESSION_MANAGE_OWN)]
    #[OA\Delete(summary: 'Sign out all other own sessions', tags: ['Me'])]
    #[OA\Response(response: 200, description: 'Every session except the current one is ended.', content: new OA\JsonContent(required: ['revoked'], properties: [new OA\Property(property: 'revoked', type: 'integer')]))]
    public function revokeOthers(): JsonResponse
    {
        return new JsonResponse(['revoked' => $this->sessions->revokeOthers($this->principal())]);
    }

    private function principal(): SessionPrincipal
    {
        return $this->currentSession->principal() ?? throw new UnauthorizedHttpException('Session');
    }
}
