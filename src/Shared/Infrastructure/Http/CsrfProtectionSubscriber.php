<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Every state-changing API request needs the session's CSRF token in the
 * `X-CSRF-Token` header (S01-B14), including the login itself. Runs after
 * routing and before the firewall, so the login and logout are covered too.
 * Stateless routes (`_stateless`) carry no session cookie and are skipped.
 */
final readonly class CsrfProtectionSubscriber
{
    public const string TOKEN_ID = 'api';

    public const string HEADER = 'X-CSRF-Token';

    public function __construct(private CsrfTokenManagerInterface $tokens)
    {
    }

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 16)]
    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || $request->isMethodSafe() || !str_starts_with($request->getPathInfo(), '/api/')) {
            return;
        }

        if (true === $request->attributes->get('_stateless')) {
            return;
        }

        $value = $request->headers->get(self::HEADER, '');
        if ('' === $value || !$request->hasPreviousSession() || !$this->tokens->isTokenValid(new CsrfToken(self::TOKEN_ID, $value))) {
            throw new CsrfTokenInvalid();
        }
    }
}
