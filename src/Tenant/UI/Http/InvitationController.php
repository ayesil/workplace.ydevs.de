<?php

declare(strict_types=1);

namespace App\Tenant\UI\Http;

use App\Tenant\Application\Invitation\InvitationPreview;
use App\Tenant\Application\Invitation\Invitations;
use App\Tenant\UI\Http\Request\AcceptInvitationRequest;
use OpenApi\Attributes as OA;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Public invitation lookup and acceptance (S02-B04, S02-F19). The
 * invitations themselves come with Organisation in Step 03; until then every
 * token is unknown. Rate-limited per IP against token guessing.
 */
final readonly class InvitationController
{
    public function __construct(
        private Invitations $invitations,
        #[Autowire(service: 'limiter.invitation_ip')]
        private RateLimiterFactoryInterface $limiter,
    ) {
    }

    #[Route('/api/v1/auth/invitations/{token}', name: 'api_auth_invitation', requirements: ['token' => '[A-Za-z0-9_-]{16,128}'], methods: ['GET'])]
    #[OA\Get(summary: 'Who invites to which company', tags: ['Auth'])]
    #[OA\Response(response: 200, description: 'A valid invitation.', content: new OA\JsonContent(required: ['tenantSlug', 'tenantName', 'inviterName', 'email'], properties: [
        new OA\Property(property: 'tenantSlug', type: 'string'),
        new OA\Property(property: 'tenantName', type: 'string'),
        new OA\Property(property: 'inviterName', type: 'string'),
        new OA\Property(property: 'email', type: ['string', 'null']),
    ]))]
    #[OA\Response(response: 404, description: 'Unknown, used or expired invitation (one answer for all).')]
    #[OA\Response(response: 429, description: 'Too many lookups from this address.')]
    public function show(string $token, Request $request): JsonResponse
    {
        $this->throttle($request);
        $preview = $this->invitations->preview($token);
        if (!$preview instanceof InvitationPreview) {
            throw new NotFoundHttpException();
        }

        return new JsonResponse([
            'tenantSlug' => $preview->tenantSlug,
            'tenantName' => $preview->tenantName,
            'inviterName' => $preview->inviterName,
            'email' => $preview->email,
        ]);
    }

    #[Route('/api/v1/auth/invitations/{token}/accept', name: 'api_auth_invitation_accept', requirements: ['token' => '[A-Za-z0-9_-]{16,128}'], methods: ['POST'])]
    #[OA\Post(summary: 'Accept an invitation: display name, password, terms', tags: ['Auth'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['displayName', 'password', 'acceptTerms'], properties: [
        new OA\Property(property: 'displayName', type: 'string'),
        new OA\Property(property: 'password', type: 'string', format: 'password'),
        new OA\Property(property: 'acceptTerms', type: 'boolean'),
    ]))]
    #[OA\Response(response: 204, description: 'Account created; sign in next.')]
    #[OA\Response(response: 404, description: 'Unknown, used or expired invitation.')]
    #[OA\Response(response: 422, description: 'Validation failed (password policy, terms).')]
    public function accept(string $token, Request $request, #[MapRequestPayload] AcceptInvitationRequest $payload): Response
    {
        $this->throttle($request);
        if (!$this->invitations->accept($token, $payload->displayName, $payload->password)) {
            throw new NotFoundHttpException();
        }

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    private function throttle(Request $request): void
    {
        $limit = $this->limiter->create($request->getClientIp() ?? 'unknown')->consume();
        if (!$limit->isAccepted()) {
            throw new TooManyRequestsHttpException(max(1, $limit->getRetryAfter()->getTimestamp() - time()));
        }
    }
}
