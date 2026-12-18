<?php

declare(strict_types=1);

namespace App\Tenant\UI\Http;

use App\Identity\Application\Api\AccountSummary;
use App\Identity\Application\Api\CurrentSession;
use App\Identity\Application\Api\IdentityFacade;
use App\Shared\Application\Module\Entitlements;
use App\Shared\Application\Permission\PermissionChecker;
use App\Shared\Domain\Tenancy\TenantId;
use App\Tenant\Application\Api\TenantDirectory;
use App\Tenant\Application\Branding\TenantBranding;
use App\Tenant\Domain\Tenant;
use App\Tenant\Domain\TenantRepository;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The signed-in person and the active membership (S01-B23). `permissions` and
 * `modules` are for display only; the server checks every action itself.
 */
final readonly class MeController
{
    public function __construct(
        private CurrentSession $currentSession,
        private IdentityFacade $identity,
        private TenantRepository $tenants,
        private PermissionChecker $permissions,
        private Entitlements $entitlements,
        private TenantDirectory $directory,
        private TenantBranding $branding,
    ) {
    }

    /** Shows the company name on the tenant login URL `/{slug}/login`. Tenant login URLs are public. */
    #[Route('/api/v1/auth/tenants/{slug}', name: 'api_auth_tenant', requirements: ['slug' => '[a-z0-9-]{3,40}'], methods: ['GET'])]
    #[OA\Get(summary: 'Public name of a tenant for its login page', tags: ['Auth'])]
    #[OA\Response(response: 200, description: 'The tenant exists and is active.', content: new OA\JsonContent(required: ['slug', 'name', 'preset', 'accentColour', 'logoUrl'], properties: [
        new OA\Property(property: 'slug', type: 'string'),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'preset', type: 'string'),
        new OA\Property(property: 'accentColour', type: ['string', 'null']),
        new OA\Property(property: 'logoUrl', type: ['string', 'null']),
    ]))]
    #[OA\Response(response: 404, description: 'Unknown or suspended tenant.')]
    public function tenantLogin(string $slug): JsonResponse
    {
        $tenant = $this->directory->activeTenantId($slug);
        $name = $tenant instanceof TenantId ? $this->directory->name($tenant) : null;
        if (null === $name) {
            throw new NotFoundHttpException();
        }

        return new JsonResponse(['slug' => $slug, 'name' => $name] + $this->branding->ofTenant($tenant)->toArray('/api/v1/auth/tenants/'.$slug.'/logo'));
    }

    /** The logo on the public tenant login page and the invitation page (S02-F18, S02-F19). */
    #[Route('/api/v1/auth/tenants/{slug}/logo', name: 'api_auth_tenant_logo', requirements: ['slug' => '[a-z0-9-]{3,40}'], methods: ['GET'])]
    #[OA\Get(summary: 'Public logo of an active tenant', tags: ['Auth'])]
    #[OA\Response(response: 200, description: 'PNG or sanitised SVG.')]
    #[OA\Response(response: 404, description: 'Unknown or suspended tenant, or no logo.')]
    public function tenantLogo(string $slug): Response
    {
        $tenant = $this->directory->activeTenantId($slug);
        if (!$tenant instanceof TenantId) {
            throw new NotFoundHttpException();
        }

        return BrandingController::logoResponse($this->branding->logo($tenant));
    }

    #[Route('/api/v1/me/memberships', name: 'api_me_memberships', methods: ['GET'])]
    #[OA\Get(summary: 'Active memberships of the own account, for the tenant switcher', tags: ['Me'])]
    #[OA\Response(response: 200, description: 'One entry per active tenant; the current one is marked.', content: new OA\JsonContent(required: ['items'], properties: [
        new OA\Property(property: 'items', type: 'array', items: new OA\Items(required: ['membershipId', 'tenantId', 'slug', 'name', 'current'], properties: [
            new OA\Property(property: 'membershipId', type: 'string', format: 'uuid'),
            new OA\Property(property: 'tenantId', type: 'string', format: 'uuid'),
            new OA\Property(property: 'slug', type: 'string'),
            new OA\Property(property: 'name', type: 'string'),
            new OA\Property(property: 'current', type: 'boolean'),
        ], type: 'object')),
    ]))]
    public function memberships(): JsonResponse
    {
        $principal = $this->currentSession->principal() ?? throw new UnauthorizedHttpException('Session');
        $items = array_map(static fn (array $entry): array => $entry + ['current' => $entry['membershipId'] === $principal->membershipId->toString()], $this->directory->activeMembershipsOf($principal->userId));

        return new JsonResponse(['items' => $items], headers: ['Cache-Control' => 'no-store']);
    }

    #[Route('/api/v1/me', name: 'api_me', methods: ['GET'])]
    #[OA\Get(summary: 'The signed-in user and the active membership', tags: ['Me'])]
    #[OA\Response(response: 200, description: 'Current session.', content: new OA\JsonContent(required: ['user', 'membership', 'tenant', 'permissions', 'modules'], properties: [
        new OA\Property(property: 'user', required: ['id', 'displayName', 'email', 'locale'], properties: [
            new OA\Property(property: 'id', type: 'string', format: 'uuid'),
            new OA\Property(property: 'displayName', type: 'string'),
            new OA\Property(property: 'email', type: 'string', format: 'email', nullable: true),
            new OA\Property(property: 'locale', type: 'string'),
        ], type: 'object'),
        new OA\Property(property: 'membership', required: ['id'], properties: [new OA\Property(property: 'id', type: 'string', format: 'uuid')], type: 'object'),
        new OA\Property(property: 'tenant', required: ['id', 'slug', 'name'], properties: [
            new OA\Property(property: 'id', type: 'string', format: 'uuid'),
            new OA\Property(property: 'slug', type: 'string'),
            new OA\Property(property: 'name', type: 'string'),
        ], type: 'object'),
        new OA\Property(property: 'permissions', type: 'array', items: new OA\Items(type: 'string')),
        new OA\Property(property: 'modules', type: 'array', items: new OA\Items(type: 'string')),
    ]))]
    #[OA\Response(response: 401, description: 'Not signed in or the session has expired.')]
    public function me(): JsonResponse
    {
        $principal = $this->currentSession->principal() ?? throw new UnauthorizedHttpException('Session');
        $account = $this->identity->accountSummary($principal->userId);
        $tenant = $this->tenants->find($principal->tenantId);
        if (!$account instanceof AccountSummary || !$tenant instanceof Tenant) {
            throw new UnauthorizedHttpException('Session');
        }

        return new JsonResponse([
            'user' => [
                'id' => $account->id->toString(),
                'displayName' => $account->displayName,
                'email' => $account->email,
                'locale' => $account->locale,
            ],
            'membership' => ['id' => $principal->membershipId->toString()],
            'tenant' => ['id' => $tenant->id()->toString(), 'slug' => $tenant->slug()->value, 'name' => $tenant->name()],
            'permissions' => $this->permissions->granted(),
            'modules' => $this->entitlements->enabledModules(),
        ], headers: ['Cache-Control' => 'no-store']);
    }
}
