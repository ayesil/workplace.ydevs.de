<?php

declare(strict_types=1);

namespace App\Tenant\UI\Http;

use App\Tenant\Application\Invitation\InvitationPreview;
use App\Tenant\Application\Invitation\InvitationRejected;
use App\Tenant\Application\Invitation\Invitations;
use App\Tenant\UI\Http\Request\AcceptInvitationRequest;
use App\Tenant\UI\Http\Request\RedeemInvitationCodeRequest;
use OpenApi\Attributes as OA;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Public invitation lookup and acceptance (S02-B04, S02-F19). The
 * invitations themselves belong to Organisation (Step 03). Rate-limited per
 * IP against token and code guessing.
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
    #[OA\Response(response: 200, description: 'A valid invitation.', content: new OA\JsonContent(required: ['tenantSlug', 'tenantName', 'inviterName', 'email', 'personnelNumber'], properties: [
        new OA\Property(property: 'tenantSlug', type: 'string'),
        new OA\Property(property: 'tenantName', type: 'string'),
        new OA\Property(property: 'inviterName', type: 'string'),
        new OA\Property(property: 'email', type: ['string', 'null']),
        new OA\Property(property: 'personnelNumber', description: 'Set when the company signs this person in with a personnel number.', type: ['string', 'null']),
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
            'personnelNumber' => $preview->personnelNumber,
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
        try {
            $accepted = $this->invitations->accept($token, trim($payload->displayName), $payload->password);
        } catch (InvitationRejected $rejected) {
            $violations = new ConstraintViolationList();
            foreach ($rejected->violations as $field => $translationKey) {
                $violations->add(new ConstraintViolation($translationKey, $translationKey, [], null, $field, null));
            }

            throw new UnprocessableEntityHttpException('The invitation was not accepted.', new ValidationFailedException(null, $violations));
        }
        if (!$accepted) {
            throw new NotFoundHttpException();
        }

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/api/v1/auth/invitations/code', name: 'api_auth_invitation_code', methods: ['POST'])]
    #[OA\Post(summary: 'Exchange the code of a QR card or a one-time code for an invitation link token', tags: ['Auth'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['tenant', 'code'], properties: [
        new OA\Property(property: 'tenant', description: 'Company slug from the login URL.', type: 'string'),
        new OA\Property(property: 'code', type: 'string', example: 'K7M2QX'),
    ]))]
    #[OA\Response(response: 200, description: 'Continue with `/invite#<token>`.', content: new OA\JsonContent(required: ['token'], properties: [new OA\Property(property: 'token', type: 'string')]))]
    #[OA\Response(response: 404, description: 'Unknown, used or expired code (one answer for all).')]
    #[OA\Response(response: 429, description: 'Too many attempts from this address.')]
    public function redeemCode(Request $request, #[MapRequestPayload] RedeemInvitationCodeRequest $payload): JsonResponse
    {
        $this->throttle($request);
        $token = $this->invitations->tokenForCode($payload->tenant, $payload->code);
        if (null === $token) {
            throw new NotFoundHttpException();
        }

        return new JsonResponse(['token' => $token], headers: ['Cache-Control' => 'no-store']);
    }

    private function throttle(Request $request): void
    {
        $limit = $this->limiter->create($request->getClientIp() ?? 'unknown')->consume();
        if (!$limit->isAccepted()) {
            throw new TooManyRequestsHttpException(max(1, $limit->getRetryAfter()->getTimestamp() - time()));
        }
    }
}
