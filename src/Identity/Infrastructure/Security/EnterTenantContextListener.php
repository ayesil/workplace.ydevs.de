<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Application\Api\CurrentSession;
use App\Identity\Application\Api\SessionPrincipal;
use App\Shared\Application\Tenancy\TenantContext;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Sets the tenant from the authenticated membership, never from client input
 * (ADR-0005). Runs right after the firewall (priority 8), on API routes only.
 */
final readonly class EnterTenantContextListener
{
    public function __construct(
        private CurrentSession $currentSession,
        private TenantContext $tenantContext,
    ) {
    }

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 7)]
    public function onRequest(RequestEvent $event): void
    {
        // Reading the token marks the session as used, which makes every
        // response private. Only the API needs the tenant context.
        if (!$event->isMainRequest() || !str_starts_with($event->getRequest()->getPathInfo(), '/api/')) {
            return;
        }

        // The tenant switch works in two tenants one after the other and
        // scopes each step itself (SwitchTenant).
        if (false === $event->getRequest()->attributes->get('_tenant_context')) {
            return;
        }

        $principal = $this->currentSession->principal();
        if ($principal instanceof SessionPrincipal) {
            $this->tenantContext->enter($principal->tenantId);
        }
    }
}
