<?php

declare(strict_types=1);

namespace App\Platform\UI\Http;

use App\Platform\Domain\BreakGlassGrant;
use App\Platform\Domain\BreakGlassGrantRepository;
use App\Platform\Infrastructure\Security\BreakGlassOperator;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Infrastructure\Http\RequestId;
use App\Shared\UI\Http\ProblemDetails\ProblemDetails;
use JsonException;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

/**
 * `POST /api/v1/auth/break-glass` with `{token}` from `app:platform:break-glass`.
 * An unknown, used or expired token answers 404, as if nothing existed.
 */
final class BreakGlassAuthenticator extends AbstractAuthenticator
{
    public const string ROUTE = 'api_auth_break_glass';

    public function __construct(
        private readonly BreakGlassGrantRepository $grants,
        private readonly TransactionRunner $transactions,
        private readonly ClockInterface $clock,
    ) {
    }

    public function supports(Request $request): bool
    {
        return self::ROUTE === $request->attributes->get('_route') && $request->isMethod('POST');
    }

    public function authenticate(Request $request): SelfValidatingPassport
    {
        try {
            $data = json_decode($request->getContent(), true, 3, \JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new BadCredentialsException();
        }

        $token = \is_array($data) ? ($data['token'] ?? null) : null;
        if (!\is_string($token) || '' === $token || \strlen($token) > 100) {
            throw new BadCredentialsException();
        }

        $grant = $this->transactions->run(function () use ($token): ?BreakGlassGrant {
            $grant = $this->grants->findByEntryTokenHash(BreakGlassGrant::hashToken($token));

            return $grant instanceof BreakGlassGrant && $grant->enter($this->clock->now()) ? $grant : null;
        });
        if (!$grant instanceof BreakGlassGrant) {
            throw new BadCredentialsException();
        }

        $operator = new BreakGlassOperator($grant->id()->toRfc4122(), $grant->operatorId()->toString(), $grant->tenantId()->toString());

        return new SelfValidatingPassport(new UserBadge($operator->getUserIdentifier(), static fn (): BreakGlassOperator => $operator));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): JsonResponse
    {
        return new JsonResponse(['status' => 'break_glass'], Response::HTTP_OK, ['Cache-Control' => 'no-store']);
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): JsonResponse
    {
        $problem = new ProblemDetails(status: 404, slug: 'not-found', title: 'Resource not found', instance: $request->getPathInfo(), requestId: RequestId::of($request));

        return new JsonResponse($problem->toArray(), 404, ['Content-Type' => ProblemDetails::CONTENT_TYPE, 'Cache-Control' => 'no-store']);
    }
}
