<?php

declare(strict_types=1);

namespace App\Identity\UI\Http;

use App\Identity\Application\Api\CurrentSession;
use App\Identity\Application\Api\SessionPrincipal;
use App\Identity\Application\IdentityPermissions;
use App\Identity\Application\Password\ChangePassword;
use App\Identity\Application\Password\InvalidPasswordReset;
use App\Identity\Infrastructure\Security\AuthenticatedMember;
use App\Identity\UI\Http\Request\PasswordConfirmationRequest;
use App\Identity\UI\Http\Security\LoginAuthenticator;
use OpenApi\Attributes as OA;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final readonly class MyPasswordController
{
    public function __construct(
        private CurrentSession $currentSession,
        private ChangePassword $changePassword,
        private Security $security,
    ) {
    }

    #[Route('/api/v1/me/password', name: 'api_me_password', methods: ['POST'])]
    #[IsGranted(IdentityPermissions::PASSWORD_CHANGE_OWN)]
    #[OA\Post(summary: 'Change the own password (needs re-authentication)', tags: ['Me'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['password'], properties: [new OA\Property(property: 'password', description: 'The new password (12–128 characters).', type: 'string', format: 'password')]))]
    #[OA\Response(response: 204, description: 'Changed. Every other session of the account is ended. A session that signed in with a start password becomes a full session with a new ID.')]
    #[OA\Response(response: 403, description: 'Re-authentication needed (`reauthentication-required`).')]
    #[OA\Response(response: 422, description: 'The password breaks the policy (`password` field).')]
    public function change(Request $request, #[MapRequestPayload] PasswordConfirmationRequest $payload): Response
    {
        $principal = $this->currentSession->principal() ?? throw new UnauthorizedHttpException('Session');

        try {
            ($this->changePassword)($principal, $payload->password);
        } catch (InvalidPasswordReset $invalidPasswordReset) {
            $violations = new ConstraintViolationList();
            foreach ($invalidPasswordReset->violations as $field => $key) {
                $violations->add(new ConstraintViolation($key, $key, [], null, $field, null));
            }

            throw new UnprocessableEntityHttpException('The password was rejected.', new ValidationFailedException(null, $violations));
        }

        if ($principal->passwordChangeRequired) {
            $this->security->login(AuthenticatedMember::fromPrincipal(new SessionPrincipal($principal->sessionId, $principal->userId, $principal->membershipId, $principal->tenantId, mfaEnrolmentRequired: $principal->mfaEnrolmentRequired)), LoginAuthenticator::class);
            $request->getSession()->migrate(true);
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
