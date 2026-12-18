<?php

declare(strict_types=1);

namespace App\Identity\UI\Http\Security;

use App\Identity\Application\Api\LoginThrottle;
use App\Identity\Application\Api\SessionPrincipal;
use App\Identity\Application\Login\LoginAttempt;
use App\Identity\Application\Login\LoginHandler;
use App\Identity\Infrastructure\Security\AuthenticatedMember;
use App\Shared\Infrastructure\Http\RequestId;
use App\Shared\UI\Http\ProblemDetails\ProblemDetails;
use JsonException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

/**
 * `POST /api/v1/auth/login` with `{identifier, password, tenant?}` (S01-B13).
 * Rate limits apply per client IP and per hashed identifier before any
 * account lookup (S01-B33). Symfony regenerates the session ID on success.
 */
final class LoginAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    public const string ROUTE = 'api_auth_login';

    private const int MAX_IDENTIFIER_LENGTH = 254;

    private const int MAX_PASSWORD_LENGTH = 4096;

    public function __construct(
        private readonly LoginHandler $login,
        #[Autowire(service: 'limiter.login_ip')]
        private readonly RateLimiterFactoryInterface $ipLimiter,
        #[Autowire(service: 'limiter.login_identifier')]
        private readonly RateLimiterFactoryInterface $identifierLimiter,
        #[Autowire(service: 'limiter.login_identifier_hourly')]
        private readonly RateLimiterFactoryInterface $identifierHourlyLimiter,
    ) {
    }

    public function supports(Request $request): bool
    {
        return self::ROUTE === $request->attributes->get('_route') && $request->isMethod('POST');
    }

    public function authenticate(Request $request): SelfValidatingPassport
    {
        [$identifier, $password, $tenant] = $this->credentials($request);

        $this->consume($this->ipLimiter, $request->getClientIp() ?? 'unknown');
        // Two stages: 5 per 15 minutes, then 20 per hour, so the wait grows with
        // continued guessing (progressive delay, S01-B33).
        $this->consume($this->identifierLimiter, $this->identifierKey($identifier, $tenant));
        $this->consume($this->identifierHourlyLimiter, $this->identifierKey($identifier, $tenant));

        $principal = ($this->login)(new LoginAttempt($identifier, $password, $tenant, $request->headers->get('User-Agent'), $request->getClientIp()));
        if (!$principal instanceof SessionPrincipal) {
            throw new BadCredentialsException();
        }

        $this->identifierLimiter->create($this->identifierKey($identifier, $tenant))->reset();
        $this->identifierHourlyLimiter->create($this->identifierKey($identifier, $tenant))->reset();
        $member = AuthenticatedMember::fromPrincipal($principal);

        return new SelfValidatingPassport(new UserBadge($member->getUserIdentifier(), static fn (): AuthenticatedMember => $member));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): JsonResponse
    {
        $user = $token->getUser();
        $status = match (true) {
            $user instanceof AuthenticatedMember && $user->isMfaPending() => 'mfa_required',
            $user instanceof AuthenticatedMember && $user->isPasswordChangeRequired() => 'password_change_required',
            $user instanceof AuthenticatedMember && $user->isMfaEnrolmentRequired() => 'mfa_enrolment_required',
            default => 'authenticated',
        };

        return new JsonResponse(['status' => $status], Response::HTTP_OK, ['Cache-Control' => 'no-store']);
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): JsonResponse
    {
        return match (true) {
            $exception instanceof LoginRateLimited => $this->problem($request, 429, 'too-many-requests', 'Too many requests', ['Retry-After' => (string) $exception->retryAfterSeconds]),
            $exception instanceof MalformedLoginRequest => $this->problem($request, 400, 'bad-request', 'Bad request'),
            default => $this->problem($request, 401, 'invalid-credentials', 'Invalid credentials'),
        };
    }

    public function start(Request $request, ?AuthenticationException $authException = null): JsonResponse
    {
        return $this->problem($request, 401, 'unauthenticated', 'Authentication required');
    }

    /**
     * @return array{string, string, ?string}
     */
    private function credentials(Request $request): array
    {
        try {
            $data = json_decode($request->getContent(), true, 4, \JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new MalformedLoginRequest();
        }

        if (!\is_array($data)) {
            throw new MalformedLoginRequest();
        }

        $identifier = $data['identifier'] ?? null;
        $password = $data['password'] ?? null;
        $tenant = $data['tenant'] ?? null;
        if (!\is_string($identifier) || !\is_string($password) || (null !== $tenant && !\is_string($tenant))) {
            throw new MalformedLoginRequest();
        }

        if (mb_strlen($identifier) > self::MAX_IDENTIFIER_LENGTH || \strlen($password) > self::MAX_PASSWORD_LENGTH || (null !== $tenant && mb_strlen($tenant) > 64)) {
            throw new MalformedLoginRequest();
        }

        return [$identifier, $password, $tenant];
    }

    private function consume(RateLimiterFactoryInterface $factory, string $key): void
    {
        $limit = $factory->create($key)->consume();
        if (!$limit->isAccepted()) {
            throw new LoginRateLimited(max(1, $limit->getRetryAfter()->getTimestamp() - time()));
        }
    }

    /** The identifier is hashed so the limiter storage holds no personal data. */
    private function identifierKey(string $identifier, ?string $tenant): string
    {
        return LoginThrottle::key($identifier, $tenant);
    }

    /**
     * @param array<string, string> $headers
     */
    private function problem(Request $request, int $status, string $slug, string $title, array $headers = []): JsonResponse
    {
        $problem = new ProblemDetails(status: $status, slug: $slug, title: $title, instance: $request->getPathInfo(), requestId: RequestId::of($request));

        return new JsonResponse($problem->toArray(), $status, ['Content-Type' => ProblemDetails::CONTENT_TYPE, 'Cache-Control' => 'no-store'] + $headers);
    }
}
