<?php

declare(strict_types=1);

namespace App\Identity\UI\Http;

use App\Identity\Application\Api\CurrentSession;
use App\Identity\Application\Api\SessionPrincipal;
use App\Identity\Application\IdentityPermissions;
use App\Identity\Application\Mfa\ManageTotp;
use App\Identity\Application\Mfa\MfaProblem;
use App\Identity\Application\Mfa\VerifyMfaChallenge;
use App\Identity\Application\Session\Reauthentication;
use App\Identity\Infrastructure\Security\AuthenticatedMember;
use App\Identity\UI\Http\Request\MfaCodeRequest;
use App\Identity\UI\Http\Request\PasswordConfirmationRequest;
use App\Identity\UI\Http\Security\LoginAuthenticator;
use OpenApi\Attributes as OA;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final readonly class MfaController
{
    public function __construct(
        private CurrentSession $currentSession,
        private ManageTotp $totp,
        private VerifyMfaChallenge $verify,
        private Reauthentication $reauthentication,
        private Security $security,
        #[Autowire(service: 'limiter.reauthenticate')]
        private RateLimiterFactoryInterface $reauthenticateLimiter,
    ) {
    }

    #[Route('/api/v1/auth/mfa/verify', name: 'api_auth_mfa_verify', methods: ['POST'])]
    #[OA\Post(summary: 'Complete the sign-in with a TOTP or recovery code', tags: ['Auth'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['code'], properties: [new OA\Property(property: 'code', description: '6-digit TOTP code or a recovery code such as `abcde-fghij`.', type: 'string')]))]
    #[OA\Response(response: 200, description: 'Signed in. The session ID is new and CSRF tokens are rotated.', content: new OA\JsonContent(required: ['status'], properties: [new OA\Property(property: 'status', type: 'string', enum: ['authenticated'])]))]
    #[OA\Response(response: 429, description: 'Fifth wrong code (`mfa-attempts-exceeded`): the session is ended; sign in again.')]
    #[OA\Response(response: 403, description: 'No sign-in waiting for a code.')]
    #[OA\Response(response: 422, description: 'Wrong code (`mfa-invalid-code`).')]
    public function verify(Request $request, #[MapRequestPayload] MfaCodeRequest $payload): Response
    {
        $principal = $this->principal();

        try {
            ($this->verify)($principal, $payload->code);
        } catch (MfaProblem $mfaProblem) {
            if (429 === $mfaProblem->problemStatus()) {
                $this->security->logout(false);
                $request->getSession()->invalidate();
            }

            throw $mfaProblem;
        }

        $member = AuthenticatedMember::fromPrincipal(new SessionPrincipal($principal->sessionId, $principal->userId, $principal->membershipId, $principal->tenantId, passwordChangeRequired: $principal->passwordChangeRequired));

        // A new token with ROLE_MEMBER. Symfony keeps the session ID when the
        // user identifier stays the same, so the ID is renewed here: the
        // session just gained access.
        $response = $this->security->login($member, LoginAuthenticator::class) ?? new JsonResponse(['status' => 'authenticated']);
        $request->getSession()->migrate(true);

        return $response;
    }

    #[Route('/api/v1/auth/reauthenticate', name: 'api_auth_reauthenticate', methods: ['POST'])]
    #[OA\Post(summary: 'Confirm the password before a sensitive action', tags: ['Auth'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['password'], properties: [new OA\Property(property: 'password', type: 'string', format: 'password')]))]
    #[OA\Response(response: 204, description: 'Sensitive actions are allowed for the next 10 minutes.')]
    #[OA\Response(response: 401, description: 'Wrong password (`invalid-credentials`).')]
    #[OA\Response(response: 429, description: 'Too many attempts. See `Retry-After`.')]
    public function reauthenticate(#[MapRequestPayload] PasswordConfirmationRequest $payload): Response
    {
        $principal = $this->principal();
        $limit = $this->reauthenticateLimiter->create($principal->sessionId->toString())->consume();
        if (!$limit->isAccepted()) {
            throw new TooManyRequestsHttpException(max(1, $limit->getRetryAfter()->getTimestamp() - time()));
        }

        if (!$this->reauthentication->confirm($principal, $payload->password)) {
            throw MfaProblem::invalidPassword();
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    #[Route('/api/v1/me/mfa', name: 'api_me_mfa', methods: ['GET'])]
    #[IsGranted(IdentityPermissions::MFA_MANAGE_OWN)]
    #[OA\Get(summary: 'MFA status of the own account', tags: ['Me'])]
    #[OA\Response(response: 200, description: 'Status.', content: new OA\JsonContent(required: ['enabled', 'recoveryCodesLeft'], properties: [
        new OA\Property(property: 'enabled', type: 'boolean'),
        new OA\Property(property: 'recoveryCodesLeft', type: 'integer'),
    ]))]
    public function status(): JsonResponse
    {
        return new JsonResponse($this->totp->status($this->principal()), headers: ['Cache-Control' => 'no-store']);
    }

    #[Route('/api/v1/me/mfa/totp', name: 'api_me_mfa_totp_start', methods: ['POST'])]
    #[IsGranted(IdentityPermissions::MFA_MANAGE_OWN)]
    #[OA\Post(summary: 'Start the TOTP enrolment', tags: ['Me'])]
    #[OA\Response(response: 201, description: 'Scan the QR code or type the key, then confirm with a code.', content: new OA\JsonContent(required: ['manualKey', 'provisioningUri', 'qrCode'], properties: [
        new OA\Property(property: 'manualKey', type: 'string', example: 'JBSW Y3DP EHPK 3PXP'),
        new OA\Property(property: 'provisioningUri', type: 'string', example: 'otpauth://totp/Workplace:anna%40example.test?secret=…'),
        new OA\Property(property: 'qrCode', description: 'SVG image as a data URI.', type: 'string'),
    ]))]
    #[OA\Response(response: 409, description: 'MFA is already enabled (`mfa-already-enabled`).')]
    public function start(): JsonResponse
    {
        $enrolment = $this->totp->start($this->principal());

        return new JsonResponse([
            'manualKey' => $enrolment->manualKey,
            'provisioningUri' => $enrolment->provisioningUri,
            'qrCode' => $enrolment->qrCode,
        ], Response::HTTP_CREATED, ['Cache-Control' => 'no-store']);
    }

    #[Route('/api/v1/me/mfa/totp/confirm', name: 'api_me_mfa_totp_confirm', methods: ['POST'])]
    #[IsGranted(IdentityPermissions::MFA_MANAGE_OWN)]
    #[OA\Post(summary: 'Activate TOTP with a first code', tags: ['Me'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['code'], properties: [new OA\Property(property: 'code', type: 'string', pattern: '^\d{6}$')]))]
    #[OA\Response(response: 200, description: 'Enabled. The recovery codes are shown only this once. A session that had to enrol MFA becomes a full session with a new ID.', content: new OA\JsonContent(required: ['recoveryCodes'], properties: [new OA\Property(property: 'recoveryCodes', type: 'array', items: new OA\Items(type: 'string'), maxItems: 10, minItems: 10)]))]
    #[OA\Response(response: 409, description: 'No enrolment to confirm (`mfa-no-pending-enrolment`).')]
    #[OA\Response(response: 422, description: 'Wrong code (`mfa-invalid-code`).')]
    public function confirm(Request $request, #[MapRequestPayload] MfaCodeRequest $payload): JsonResponse
    {
        $principal = $this->principal();
        $codes = $this->totp->confirm($principal, $payload->code);

        if ($principal->mfaEnrolmentRequired) {
            // The restricted session becomes a full one, with a new session ID.
            $this->security->login(AuthenticatedMember::fromPrincipal(new SessionPrincipal($principal->sessionId, $principal->userId, $principal->membershipId, $principal->tenantId)), LoginAuthenticator::class);
            $request->getSession()->migrate(true);
        }

        return new JsonResponse(['recoveryCodes' => $codes], headers: ['Cache-Control' => 'no-store']);
    }

    #[Route('/api/v1/me/mfa/totp', name: 'api_me_mfa_totp_disable', methods: ['DELETE'])]
    #[IsGranted(IdentityPermissions::MFA_MANAGE_OWN)]
    #[OA\Delete(summary: 'Disable TOTP (needs re-authentication)', tags: ['Me'])]
    #[OA\Response(response: 204, description: 'Disabled; the recovery codes are deleted.')]
    #[OA\Response(response: 403, description: 'Re-authentication needed (`reauthentication-required`).')]
    #[OA\Response(response: 409, description: 'MFA is not enabled (`mfa-not-enabled`).')]
    public function disable(): Response
    {
        $principal = $this->principal();
        $this->reauthentication->require($principal);
        $this->totp->disable($principal);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    #[Route('/api/v1/me/mfa/recovery-codes', name: 'api_me_mfa_recovery_codes', methods: ['POST'])]
    #[IsGranted(IdentityPermissions::MFA_MANAGE_OWN)]
    #[OA\Post(summary: 'Replace the recovery codes (needs re-authentication)', tags: ['Me'])]
    #[OA\Response(response: 200, description: 'New codes, shown only this once; the old ones stop working.', content: new OA\JsonContent(required: ['recoveryCodes'], properties: [new OA\Property(property: 'recoveryCodes', type: 'array', items: new OA\Items(type: 'string'), maxItems: 10, minItems: 10)]))]
    #[OA\Response(response: 403, description: 'Re-authentication needed (`reauthentication-required`).')]
    #[OA\Response(response: 409, description: 'MFA is not enabled (`mfa-not-enabled`).')]
    public function regenerate(): JsonResponse
    {
        $principal = $this->principal();
        $this->reauthentication->require($principal);

        return new JsonResponse(['recoveryCodes' => $this->totp->regenerateRecoveryCodes($principal)], headers: ['Cache-Control' => 'no-store']);
    }

    private function principal(): SessionPrincipal
    {
        return $this->currentSession->principal() ?? throw new UnauthorizedHttpException('Session');
    }
}
