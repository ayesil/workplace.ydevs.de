<?php

declare(strict_types=1);

namespace App\Tenant\UI\Http;

use App\Shared\Application\Permission\PermissionRegistry;
use App\Shared\Domain\Id\MembershipId;
use App\Tenant\Application\Roles\ManageRoles;
use App\Tenant\Application\TenantPermissions;
use App\Tenant\Domain\Role\Role;
use App\Tenant\Domain\Role\RoleId;
use App\Tenant\Domain\Role\RoleRepository;
use App\Tenant\UI\Http\Request\MembershipRolesRequest;
use App\Tenant\UI\Http\Request\RoleRequest;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final readonly class RolesController
{
    public function __construct(
        private RoleRepository $roles,
        private ManageRoles $manage,
        private PermissionRegistry $registry,
    ) {
    }

    #[Route('/api/v1/permissions', name: 'api_permissions', methods: ['GET'])]
    #[IsGranted(TenantPermissions::ROLE_VIEW)]
    #[OA\Get(summary: 'List all permissions', tags: ['Roles'])]
    #[OA\Response(response: 200, description: 'Registered permissions, sorted by name.', content: new OA\JsonContent(required: ['items'], properties: [
        new OA\Property(property: 'items', type: 'array', items: new OA\Items(required: ['name', 'module', 'description', 'administrative'], properties: [
            new OA\Property(property: 'name', type: 'string', example: 'tenant.role.manage'),
            new OA\Property(property: 'module', type: 'string', example: 'tenant'),
            new OA\Property(property: 'description', type: 'string'),
            new OA\Property(property: 'administrative', type: 'boolean'),
        ], type: 'object')),
    ]))]
    public function permissions(): JsonResponse
    {
        $items = [];
        foreach ($this->registry->all() as $definition) {
            $items[] = ['name' => $definition->name, 'module' => $definition->module(), 'description' => $definition->description, 'administrative' => $definition->administrative];
        }

        return new JsonResponse(['items' => $items]);
    }

    #[Route('/api/v1/roles', name: 'api_roles', methods: ['GET'])]
    #[IsGranted(TenantPermissions::ROLE_VIEW)]
    #[OA\Get(summary: 'List roles', tags: ['Roles'])]
    #[OA\Response(response: 200, description: 'Roles of the current tenant, sorted by name.', content: new OA\JsonContent(required: ['items'], properties: [
        new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/Role')),
    ]))]
    public function list(): JsonResponse
    {
        $counts = $this->roles->memberCounts();

        return new JsonResponse(['items' => array_map(fn (Role $role): array => $this->role($role, $counts), $this->roles->all())]);
    }

    #[Route('/api/v1/roles', name: 'api_roles_create', methods: ['POST'])]
    #[IsGranted(TenantPermissions::ROLE_MANAGE)]
    #[OA\Post(summary: 'Create a custom role', tags: ['Roles'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['name'], properties: [
        new OA\Property(property: 'name', type: 'string', maxLength: 80),
        new OA\Property(property: 'permissions', type: 'array', items: new OA\Items(type: 'string')),
    ]))]
    #[OA\Response(response: 201, description: 'Created.', content: new OA\JsonContent(ref: '#/components/schemas/Role'))]
    #[OA\Response(response: 403, description: 'Missing permission, or a permission the member does not hold (`permission-delegation-denied`).')]
    #[OA\Response(response: 409, description: 'Name taken (`role-name-taken`).')]
    #[OA\Response(response: 422, description: 'Invalid body or unknown permission.')]
    public function create(#[MapRequestPayload] RoleRequest $payload): JsonResponse
    {
        if (null === $payload->name) {
            throw new UnprocessableEntityHttpException('A name is required.');
        }

        $role = $this->manage->create($payload->name, array_values(array_unique($payload->permissions ?? [])));

        return new JsonResponse($this->role($role, []), Response::HTTP_CREATED);
    }

    #[Route('/api/v1/roles/{id}', name: 'api_role', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    #[IsGranted(TenantPermissions::ROLE_VIEW)]
    #[OA\Get(summary: 'Get a role', tags: ['Roles'])]
    #[OA\Response(response: 200, description: 'The role.', content: new OA\JsonContent(ref: '#/components/schemas/Role'))]
    #[OA\Response(response: 404, description: 'Not a role of the current tenant.')]
    public function show(string $id): JsonResponse
    {
        return new JsonResponse($this->role($this->roles->get(RoleId::fromString($id)), $this->roles->memberCounts()));
    }

    #[Route('/api/v1/roles/{id}', name: 'api_role_update', requirements: ['id' => Requirement::UUID], methods: ['PATCH'])]
    #[IsGranted(TenantPermissions::ROLE_MANAGE)]
    #[OA\Patch(summary: 'Rename a role or replace its permissions', tags: ['Roles'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(properties: [
        new OA\Property(property: 'name', type: 'string', maxLength: 80),
        new OA\Property(property: 'permissions', type: 'array', items: new OA\Items(type: 'string')),
    ]))]
    #[OA\Response(response: 200, description: 'Updated.', content: new OA\JsonContent(ref: '#/components/schemas/Role'))]
    #[OA\Response(response: 403, description: 'Missing permission or delegation denied.')]
    #[OA\Response(response: 409, description: '`owner-role-locked`, `role-name-taken` or `last-role-manager`.')]
    public function update(string $id, #[MapRequestPayload] RoleRequest $payload): JsonResponse
    {
        $role = $this->manage->update(RoleId::fromString($id), $payload->name, null === $payload->permissions ? null : array_values(array_unique($payload->permissions)));

        return new JsonResponse($this->role($role, $this->roles->memberCounts()));
    }

    #[Route('/api/v1/memberships/{id}/roles', name: 'api_membership_roles', requirements: ['id' => Requirement::UUID], methods: ['PUT'])]
    #[IsGranted(TenantPermissions::ROLE_MANAGE)]
    #[OA\Put(summary: 'Replace the roles of a membership', tags: ['Roles'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['roleIds'], properties: [
        new OA\Property(property: 'roleIds', type: 'array', items: new OA\Items(type: 'string', format: 'uuid')),
    ]))]
    #[OA\Response(response: 204, description: 'Roles replaced.')]
    #[OA\Response(response: 403, description: 'Missing permission or delegation denied.')]
    #[OA\Response(response: 404, description: 'Membership or role not in the current tenant.')]
    #[OA\Response(response: 409, description: '`last-role-manager`.')]
    public function assign(string $id, #[MapRequestPayload] MembershipRolesRequest $payload): Response
    {
        $this->manage->assign(MembershipId::fromString($id), array_map(RoleId::fromString(...), array_values(array_unique($payload->roleIds))));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /**
     * @param array<string, int> $counts
     *
     * @return array<string, mixed>
     */
    private function role(Role $role, array $counts): array
    {
        return [
            'id' => $role->id()->toString(),
            'name' => $role->name(),
            'template' => $role->template(),
            'permissions' => $role->permissionNames(),
            'memberCount' => $counts[$role->id()->toString()] ?? 0,
        ];
    }
}
