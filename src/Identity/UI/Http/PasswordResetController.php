<?php

declare(strict_types=1);

namespace App\Identity\UI\Http;

use App\Identity\Application\Password\InvalidPasswordReset;
use App\Identity\Application\Password\RequestPasswordReset;
use App\Identity\Application\Password\ResetPassword;
use App\Identity\UI\Http\Request\ForgotPasswordRequest;
use App\Identity\UI\Http\Request\ResetPasswordRequest;
use OpenApi\Attributes as OA;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final readonly class PasswordResetController
{
    public function __construct(
        private RequestPasswordReset $requestReset,
        private ResetPassword $resetPassword,
        #[Autowire(service: 'limiter.password_reset_identifier')]
        private RateLimiterFactoryInterface $identifierLimiter,
        #[Autowire(service: 'limiter.password_reset_ip')]
        private RateLimiterFactoryInterface $ipLimiter,
    ) {
    }

    #[Route('/api/v1/auth/password/forgot', name: 'api_auth_password_forgot', methods: ['POST'])]
    #[OA\Post(summary: 'Request a password reset link', tags: ['Auth'])]
    #[OA\Response(response: 202, description: 'Always returned, whether the address has an account or not.')]
    #[OA\Response(response: 422, description: 'The body is not valid.')]
    #[OA\Response(response: 429, description: 'Too many requests. See `Retry-After`.')]
    public function forgot(Request $request, #[MapRequestPayload] ForgotPasswordRequest $payload): Response
    {
        $this->consume($this->ipLimiter, $request->getClientIp() ?? 'unknown');
        $this->consume($this->identifierLimiter, hash('sha256', mb_strtolower(trim($payload->email))));

        ($this->requestReset)($payload->email);

        return new Response(status: Response::HTTP_ACCEPTED, headers: ['Cache-Control' => 'no-store']);
    }

    #[Route('/api/v1/auth/password/reset', name: 'api_auth_password_reset', methods: ['POST'])]
    #[OA\Post(summary: 'Set a new password with a reset link', tags: ['Auth'])]
    #[OA\Response(response: 204, description: 'The password is changed and every session of the account is ended.')]
    #[OA\Response(response: 422, description: 'Invalid or expired link (`token`), or the password breaks the policy (`password`).')]
    #[OA\Response(response: 429, description: 'Too many requests. See `Retry-After`.')]
    public function reset(Request $request, #[MapRequestPayload] ResetPasswordRequest $payload): Response
    {
        $this->consume($this->ipLimiter, $request->getClientIp() ?? 'unknown');

        try {
            ($this->resetPassword)($payload->token, $payload->password);
        } catch (InvalidPasswordReset $invalidPasswordReset) {
            $violations = new ConstraintViolationList();
            foreach ($invalidPasswordReset->violations as $field => $translationKey) {
                $violations->add(new ConstraintViolation($translationKey, $translationKey, [], null, $field, null));
            }

            throw new UnprocessableEntityHttpException('The password reset was rejected.', new ValidationFailedException(null, $violations));
        }

        return new Response(status: Response::HTTP_NO_CONTENT, headers: ['Cache-Control' => 'no-store']);
    }

    private function consume(RateLimiterFactoryInterface $factory, string $key): void
    {
        $limit = $factory->create($key)->consume();
        if (!$limit->isAccepted()) {
            throw new TooManyRequestsHttpException(max(1, $limit->getRetryAfter()->getTimestamp() - time()));
        }
    }
}
