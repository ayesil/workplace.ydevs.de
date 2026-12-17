<?php

declare(strict_types=1);

namespace App\Tenant\UI\Http;

use App\Identity\Application\Api\AccountSummary;
use App\Identity\Application\Api\CurrentSession;
use App\Identity\Application\Api\IdentityFacade;
use App\Shared\Application\Module\Entitlements;
use App\Shared\Application\Permission\PermissionChecker;
use App\Tenant\Domain\Tenant;
use App\Tenant\Domain\TenantRepository;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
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
    ) {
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
    public function __invoke(): JsonResponse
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
