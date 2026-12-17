<?php

declare(strict_types=1);

namespace App\Platform\Infrastructure\Security;

use App\Platform\Application\BreakGlassReadOnly;
use App\Shared\Application\Security\ReadOnlyOperator;
use App\Shared\Application\Tenancy\TenantContext;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * For a break-glass session: enters the granted tenant and rejects every
 * state-changing request except signing out (S01-B34, S01-S12).
 */
final readonly class ReadOnlyOperatorListener
{
    public function __construct(
        private Security $security,
        private TenantContext $tenantContext,
    ) {
    }

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 7)]
    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !str_starts_with($request->getPathInfo(), '/api/')) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof ReadOnlyOperator) {
            return;
        }

        if (!$request->isMethodSafe() && '/api/v1/auth/logout' !== $request->getPathInfo()) {
            throw BreakGlassReadOnly::create();
        }

        $this->tenantContext->enter($user->tenantId());
    }
}
