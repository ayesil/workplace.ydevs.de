<?php

declare(strict_types=1);

namespace App\Identity\UI\Http;

use App\Identity\Application\Api\CurrentSession;
use App\Identity\Application\Api\SessionPrincipal;
use App\Identity\Application\Session\EndSession;
use App\Identity\Domain\Session\SessionEndReason;
use App\Identity\Infrastructure\Security\AuthenticatedMember;
use App\Identity\UI\Http\Security\LoginAuthenticator;
use App\Shared\Application\Security\ReadOnlyOperator;
use App\Shared\Infrastructure\Http\CsrfProtectionSubscriber;
use OpenApi\Attributes as OA;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final readonly class AuthController
{
    public function __construct(
        private CsrfTokenManagerInterface $csrfTokens,
        private CurrentSession $currentSession,
        private EndSession $endSession,
        private Security $security,
    ) {
    }

    /** The SPA sends this token in the `X-CSRF-Token` header of every state-changing request (S01-B14). */
    #[Route('/api/v1/auth/csrf', name: 'api_auth_csrf', methods: ['GET'])]
    #[OA\Get(summary: 'Get a CSRF token', tags: ['Auth'])]
    #[OA\Response(response: 200, description: 'A token for the current session.', content: new OA\JsonContent(required: ['token'], properties: [new OA\Property(property: 'token', type: 'string')]))]
    public function csrf(Request $request): JsonResponse
    {
        // The token lives in the session, so the session must exist.
        $request->getSession()->start();

        return new JsonResponse(['token' => $this->csrfTokens->getToken(CsrfProtectionSubscriber::TOKEN_ID)->getValue()], headers: ['Cache-Control' => 'no-store']);
    }

    /**
     * What the SPA should show after a reload: the sign-in, the MFA step, the
     * MFA enrolment an admin must do first, or the app.
     */
    #[Route('/api/v1/auth/session', name: 'api_auth_session', methods: ['GET'])]
    #[OA\Get(summary: 'State of the current session', tags: ['Auth'])]
    #[OA\Response(response: 200, description: 'Always 200.', content: new OA\JsonContent(required: ['state'], properties: [new OA\Property(property: 'state', type: 'string', enum: ['anonymous', 'mfa_pending', 'password_change_required', 'mfa_enrolment_required', 'active', 'break_glass'])]))]
    public function session(): JsonResponse
    {
        $user = $this->security->getUser();
        $state = match (true) {
            $user instanceof AuthenticatedMember && $user->isMfaPending() => 'mfa_pending',
            $user instanceof AuthenticatedMember && $user->isPasswordChangeRequired() => 'password_change_required',
            $user instanceof AuthenticatedMember && $user->isMfaEnrolmentRequired() => 'mfa_enrolment_required',
            $user instanceof AuthenticatedMember => 'active',
            $user instanceof ReadOnlyOperator => 'break_glass',
            default => 'anonymous',
        };

        return new JsonResponse(['state' => $state], headers: ['Cache-Control' => 'no-store']);
    }

    /** Handled by LoginAuthenticator; this action only runs if the authenticator is not active. */
    #[Route('/api/v1/auth/login', name: LoginAuthenticator::ROUTE, methods: ['POST'])]
    #[OA\Post(summary: 'Sign in with e-mail address or personnel number', tags: ['Auth'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['identifier', 'password'], properties: [
        new OA\Property(property: 'identifier', description: 'E-mail address, or personnel number together with `tenant`.', type: 'string', maxLength: 254),
        new OA\Property(property: 'password', type: 'string', format: 'password'),
        new OA\Property(property: 'tenant', description: 'Tenant slug from the tenant login URL.', type: 'string', nullable: true),
    ]))]
    #[OA\Response(response: 200, description: 'Signed in. The session ID is new and CSRF tokens are rotated, so fetch a new token before the next state-changing request. `mfa_required`: send the code to `/api/v1/auth/mfa/verify`. `password_change_required`: signed in with a start password; only `/api/v1/me/password` works until a new password is set. `mfa_enrolment_required`: the tenant requires MFA for this admin; only the own MFA endpoints work until TOTP is confirmed.', content: new OA\JsonContent(required: ['status'], properties: [new OA\Property(property: 'status', type: 'string', enum: ['authenticated', 'mfa_required', 'password_change_required', 'mfa_enrolment_required'])]))]
    #[OA\Response(response: 400, description: 'Malformed request body.')]
    #[OA\Response(response: 401, description: 'Invalid credentials. The response is the same for every reason.')]
    #[OA\Response(response: 403, description: 'Missing or invalid CSRF token.')]
    #[OA\Response(response: 429, description: 'Too many attempts. See `Retry-After`.')]
    public function login(): never
    {
        throw new UnauthorizedHttpException('Session');
    }

    #[Route('/api/v1/auth/logout', name: 'api_auth_logout', methods: ['POST'])]
    #[OA\Post(summary: 'Sign out', tags: ['Auth'])]
    #[OA\Response(response: 204, description: 'Signed out. Also returned when no one was signed in.')]
    #[OA\Response(response: 403, description: 'Missing or invalid CSRF token.')]
    public function logout(Request $request): Response
    {
        $principal = $this->currentSession->principal();
        if ($principal instanceof SessionPrincipal) {
            ($this->endSession)($principal, SessionEndReason::Logout);
            $this->security->logout(false);
        }

        if ($request->hasSession()) {
            $request->getSession()->invalidate();
        }

        return new Response(status: Response::HTTP_NO_CONTENT, headers: ['Cache-Control' => 'no-store']);
    }
}
