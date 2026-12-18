<?php

declare(strict_types=1);

namespace App\Tenant\UI\Http;

use App\Tenant\Application\Entitlement\TenantEntitlements;
use App\Tenant\Application\TenantPermissions;
use App\Tenant\UI\Http\Request\EntitlementsRequest;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final readonly class EntitlementsController
{
    public function __construct(private TenantEntitlements $entitlements)
    {
    }

    #[Route('/api/v1/tenant/entitlements', name: 'api_tenant_entitlements', methods: ['GET'])]
    #[IsGranted(TenantPermissions::SETTINGS_VIEW)]
    #[OA\Get(summary: 'Modules and whether they are on', tags: ['Tenant'])]
    #[OA\Response(response: 200, description: 'Every registered module.', content: new OA\JsonContent(ref: '#/components/schemas/Entitlements'))]
    public function show(): JsonResponse
    {
        return new JsonResponse(['items' => $this->entitlements->overview()]);
    }

    #[Route('/api/v1/tenant/entitlements', name: 'api_tenant_entitlements_change', methods: ['PUT'])]
    #[IsGranted(TenantPermissions::ENTITLEMENT_MANAGE)]
    #[OA\Put(summary: 'Switch modules on or off', tags: ['Tenant'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['modules'], properties: [
        new OA\Property(property: 'modules', type: 'object', example: ['learning' => true], additionalProperties: new OA\AdditionalProperties(type: 'boolean')),
    ]))]
    #[OA\Response(response: 200, description: 'The new state.', content: new OA\JsonContent(ref: '#/components/schemas/Entitlements'))]
    #[OA\Response(response: 422, description: '`kernel-module`, `unknown-module`, `module-dependency-missing` (extension `missing`) or `module-required` (extension `requiredBy`).')]
    public function change(#[MapRequestPayload] EntitlementsRequest $payload): JsonResponse
    {
        $this->entitlements->change($payload->modules);

        return new JsonResponse(['items' => $this->entitlements->overview()]);
    }
}
