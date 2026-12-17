<?php

declare(strict_types=1);

namespace App\Platform\UI\Http;

use OpenApi\Attributes as OA;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final readonly class BreakGlassController
{
    /** Handled by BreakGlassAuthenticator; this action only runs if the authenticator is not active. */
    #[Route('/api/v1/auth/break-glass', name: BreakGlassAuthenticator::ROUTE, methods: ['POST'])]
    #[OA\Post(summary: 'Enter a tenant with a break-glass token (platform operator only)', tags: ['Auth'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['token'], properties: [new OA\Property(property: 'token', type: 'string')]))]
    #[OA\Response(response: 200, description: 'Read-only session in the granted tenant until the grant ends.', content: new OA\JsonContent(required: ['status'], properties: [new OA\Property(property: 'status', type: 'string', enum: ['break_glass'])]))]
    #[OA\Response(response: 404, description: 'Unknown, used or expired token.')]
    public function __invoke(): never
    {
        throw new NotFoundHttpException();
    }
}
