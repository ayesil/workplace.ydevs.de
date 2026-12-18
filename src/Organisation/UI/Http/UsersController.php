<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http;

use App\Organisation\Application\OrganisationPermissions;
use App\Organisation\Application\People\IssueStartPassword;
use App\Organisation\Application\People\ManageProfiles;
use App\Organisation\Application\People\UserDirectory;
use App\Organisation\Application\People\UserQuery;
use App\Organisation\Application\People\UserRow;
use App\Organisation\Application\Scope\OrganisationScopes;
use App\Organisation\Application\Structure\OrganisationProblem;
use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Location\LocationId;
use App\Organisation\Domain\Profile\ProfileData;
use App\Organisation\Domain\Team\TeamId;
use App\Organisation\UI\Http\Request\ProfileRequest;
use App\Organisation\UI\Http\Request\RoleAssignmentsRequest;
use App\Organisation\UI\Http\Request\UserListQuery;
use App\Shared\Application\Permission\PermissionChecker;
use App\Shared\Application\Permission\Scope;
use App\Shared\Domain\Id\MembershipId;
use App\Tenant\Application\Api\MemberLifecycle;
use App\Tenant\Application\Api\MemberRoles;
use DateTimeImmutable;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * People of the company (S03-B06). The ID is the membership ID: a person is
 * a member of this company. Responses never contain credentials or MFA data.
 */
final readonly class UsersController
{
    public function __construct(
        private UserDirectory $directory,
        private ManageProfiles $profiles,
        private PermissionChecker $permissions,
        private OrganisationScopes $scopes,
        private MemberRoles $roles,
        private MemberLifecycle $lifecycle,
        private IssueStartPassword $startPassword,
    ) {
    }

    #[Route('/api/v1/organisation/users', name: 'api_organisation_users', methods: ['GET'])]
    #[IsGranted(OrganisationPermissions::USER_READ)]
    #[OA\Get(summary: 'List people', tags: ['Organisation'])]
    #[OA\Parameter(name: 'q', description: 'Search in name, personnel number and e-mail.', in: 'query', schema: new OA\Schema(type: 'string', maxLength: 100))]
    #[OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['invited', 'active', 'suspended']))]
    #[OA\Parameter(name: 'departmentId', description: 'The department and its sub-departments.', in: 'query', schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Parameter(name: 'teamId', in: 'query', schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Parameter(name: 'locationId', in: 'query', schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Parameter(name: 'roleId', in: 'query', schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Parameter(name: 'sort', in: 'query', schema: new OA\Schema(type: 'string', default: 'name', enum: UserQuery::SORTS))]
    #[OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1, minimum: 1))]
    #[OA\Parameter(name: 'perPage', in: 'query', schema: new OA\Schema(type: 'integer', default: 25, maximum: UserQuery::MAX_PER_PAGE, minimum: 1))]
    #[OA\Response(response: 200, description: 'One page of people.', content: new OA\JsonContent(required: ['items', 'total', 'page', 'perPage'], properties: [
        new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/User')),
        new OA\Property(property: 'total', type: 'integer'),
        new OA\Property(property: 'page', type: 'integer'),
        new OA\Property(property: 'perPage', type: 'integer'),
    ]))]
    #[OA\Response(response: 422, description: 'Invalid filter or `unknown-unit`.')]
    public function list(#[MapQueryString] UserListQuery $query = new UserListQuery()): JsonResponse
    {
        $result = $this->directory->list(new UserQuery(
            $query->q,
            $query->status,
            null === $query->departmentId ? null : DepartmentId::fromString($query->departmentId),
            null === $query->teamId ? null : TeamId::fromString($query->teamId),
            null === $query->locationId ? null : LocationId::fromString($query->locationId),
            $query->roleId,
            $query->sort,
            $query->page,
            $query->perPage,
        ), $this->permissions->grant(OrganisationPermissions::USER_READ));

        return new JsonResponse(['items' => array_map(self::user(...), $result['items']), 'total' => $result['total'], 'page' => $query->page, 'perPage' => $query->perPage]);
    }

    #[Route('/api/v1/organisation/users/{id}', name: 'api_organisation_user', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    #[IsGranted(OrganisationPermissions::USER_READ)]
    #[OA\Get(summary: 'Get a person', tags: ['Organisation'])]
    #[OA\Response(response: 200, description: 'The person.', content: new OA\JsonContent(ref: '#/components/schemas/User'))]
    #[OA\Response(response: 404, description: 'Not a member of the current tenant.')]
    public function show(string $id): JsonResponse
    {
        return new JsonResponse(self::user($this->readable(MembershipId::fromString($id))));
    }

    #[Route('/api/v1/organisation/users/{id}', name: 'api_organisation_user_update', requirements: ['id' => Requirement::UUID], methods: ['PATCH'])]
    #[IsGranted(OrganisationPermissions::USER_MANAGE)]
    #[OA\Patch(summary: 'Change the profile of a person', tags: ['Organisation'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ProfileInput'))]
    #[OA\Response(response: 200, description: 'Updated.', content: new OA\JsonContent(ref: '#/components/schemas/User'))]
    #[OA\Response(response: 404, description: 'Not a member of the current tenant.')]
    #[OA\Response(response: 409, description: '`personnel-number-taken`.')]
    #[OA\Response(response: 422, description: 'Invalid field, `unknown-unit`, `unknown-member` or `manager-cycle`.')]
    public function update(string $id, Request $request, #[MapRequestPayload] ProfileRequest $payload): JsonResponse
    {
        $membership = MembershipId::fromString($id);
        $this->manageable($membership, OrganisationPermissions::USER_MANAGE);
        $current = $this->profiles->current($membership);
        $has = static fn (string $field): bool => RequestFields::has($request, $field);
        $clean = static fn (?string $value): ?string => null === $value || '' === trim($value) ? null : trim($value);

        $changed = new ProfileData(
            $has('jobTitle') ? $clean($payload->jobTitle) : $current->jobTitle,
            $has('departmentId') ? (null === $payload->departmentId ? null : DepartmentId::fromString($payload->departmentId)) : $current->department,
            $has('locationId') ? (null === $payload->locationId ? null : LocationId::fromString($payload->locationId)) : $current->location,
            $has('managerMembershipId') ? (null === $payload->managerMembershipId ? null : MembershipId::fromString($payload->managerMembershipId)) : $current->manager,
            $has('personnelNumber') ? $clean($payload->personnelNumber) : $current->personnelNumber,
            $has('startDate') ? (null === $payload->startDate ? null : new DateTimeImmutable($payload->startDate)) : $current->startDate,
        );
        // A scoped admin cannot move a person out of the managed part of the company.
        if (!$this->scopes->covers($this->permissions->grant(OrganisationPermissions::USER_MANAGE), $changed, $this->readable($membership)->teamIds)) {
            throw OrganisationProblem::outOfScope();
        }
        $this->profiles->update($membership, $changed);

        return new JsonResponse(self::user($this->readable($membership)));
    }

    #[Route('/api/v1/organisation/users/{id}/roles', name: 'api_organisation_user_roles', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    #[IsGranted(OrganisationPermissions::USER_READ)]
    #[OA\Get(summary: 'Role assignments of a person, with scope', tags: ['Organisation'])]
    #[OA\Response(response: 200, description: 'Assignments.', content: new OA\JsonContent(required: ['items'], properties: [
        new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/RoleAssignment')),
    ]))]
    #[OA\Response(response: 404, description: 'Not a member of the current tenant, or outside the own scope.')]
    public function roles(string $id): JsonResponse
    {
        $membership = MembershipId::fromString($id);
        $this->readable($membership);

        return new JsonResponse(['items' => array_map(static fn (array $item): array => [
            'roleId' => $item['roleId'],
            'roleName' => $item['roleName'],
            'template' => $item['template'],
            'scopeType' => $item['scope']?->type,
            'scopeId' => $item['scope']?->id,
        ], $this->roles->of($membership))]);
    }

    #[Route('/api/v1/organisation/users/{id}/roles', name: 'api_organisation_user_roles_update', requirements: ['id' => Requirement::UUID], methods: ['PUT'])]
    #[IsGranted(OrganisationPermissions::ROLE_ASSIGN_SCOPED)]
    #[OA\Put(summary: 'Replace the role assignments of a person (S03-B11)', tags: ['Organisation'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['assignments'], properties: [
        new OA\Property(property: 'assignments', type: 'array', items: new OA\Items(ref: '#/components/schemas/RoleAssignmentInput'), maxItems: 30),
    ]))]
    #[OA\Response(response: 204, description: 'Replaced.')]
    #[OA\Response(response: 403, description: '`permission-delegation-denied`: a role or scope beyond the own rights.')]
    #[OA\Response(response: 404, description: 'Not a member of the current tenant, or outside the own scope.')]
    #[OA\Response(response: 409, description: '`last-role-manager`.')]
    #[OA\Response(response: 422, description: '`unknown-role`, `unknown-scope` or `email-required-for-role`.')]
    public function updateRoles(string $id, #[MapRequestPayload] RoleAssignmentsRequest $payload): Response
    {
        $membership = MembershipId::fromString($id);
        $this->readable($membership);
        $wanted = [];
        foreach ($payload->assignments as $item) {
            $type = isset($item['scopeType']) && \is_string($item['scopeType']) ? $item['scopeType'] : null;
            $scopeId = isset($item['scopeId']) && \is_string($item['scopeId']) ? $item['scopeId'] : null;
            if ((null === $type) !== (null === $scopeId)) {
                throw new UnprocessableEntityHttpException('A scope needs a type and an ID.');
            }
            $wanted[] = ['roleId' => \is_string($item['roleId'] ?? null) ? $item['roleId'] : '', 'scope' => null === $type || null === $scopeId ? null : new Scope($type, $scopeId)];
        }
        $this->roles->replace($membership, $wanted, OrganisationPermissions::ROLE_ASSIGN_SCOPED);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    #[Route('/api/v1/organisation/users/{id}/deactivate', name: 'api_organisation_user_deactivate', requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    #[IsGranted(OrganisationPermissions::USER_DEACTIVATE)]
    #[OA\Post(summary: 'Deactivate a person: sign-in blocked, sessions end, history kept', tags: ['Organisation'])]
    #[OA\Response(response: 200, description: 'Deactivated.', content: new OA\JsonContent(ref: '#/components/schemas/User'))]
    #[OA\Response(response: 403, description: '`out-of-scope`.')]
    #[OA\Response(response: 404, description: 'Not a member of the current tenant, or outside the own scope.')]
    #[OA\Response(response: 409, description: '`cannot-deactivate-self` or `last-role-manager`.')]
    public function deactivate(string $id): JsonResponse
    {
        $membership = MembershipId::fromString($id);
        $this->manageable($membership, OrganisationPermissions::USER_DEACTIVATE);
        $this->lifecycle->deactivate($membership);

        return new JsonResponse(self::user($this->readable($membership)));
    }

    #[Route('/api/v1/organisation/users/{id}/reactivate', name: 'api_organisation_user_reactivate', requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    #[IsGranted(OrganisationPermissions::USER_DEACTIVATE)]
    #[OA\Post(summary: 'Reactivate a deactivated person', tags: ['Organisation'])]
    #[OA\Response(response: 200, description: 'Active again.', content: new OA\JsonContent(ref: '#/components/schemas/User'))]
    #[OA\Response(response: 403, description: '`out-of-scope`.')]
    #[OA\Response(response: 404, description: 'Not a member of the current tenant, or outside the own scope.')]
    public function reactivate(string $id): JsonResponse
    {
        $membership = MembershipId::fromString($id);
        $this->manageable($membership, OrganisationPermissions::USER_DEACTIVATE);
        $this->lifecycle->reactivate($membership);

        return new JsonResponse(self::user($this->readable($membership)));
    }

    #[Route('/api/v1/organisation/users/{id}/start-password', name: 'api_organisation_user_start_password', requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    #[IsGranted(OrganisationPermissions::USER_MANAGE)]
    #[OA\Post(summary: 'Set a start password for a person without e-mail address; also unlocks the sign-in', tags: ['Organisation'])]
    #[OA\Response(response: 200, description: 'Shown only in this response. Valid once until `expiresAt`; must be changed at the next sign-in.', content: new OA\JsonContent(required: ['password', 'expiresAt'], properties: [
        new OA\Property(property: 'password', type: 'string', example: 'kx7m-2pqa-9rtz-h4wc'),
        new OA\Property(property: 'expiresAt', type: 'string', format: 'date-time'),
    ]))]
    #[OA\Response(response: 403, description: '`out-of-scope`.')]
    #[OA\Response(response: 404, description: 'Not an active member of the current tenant, or outside the own scope.')]
    #[OA\Response(response: 422, description: '`start-password-email-account`.')]
    public function startPassword(string $id): JsonResponse
    {
        $membership = MembershipId::fromString($id);
        $this->manageable($membership, OrganisationPermissions::USER_MANAGE);
        $issued = ($this->startPassword)($membership);

        return new JsonResponse(['password' => $issued['password'], 'expiresAt' => $issued['expiresAt']->format(\DATE_ATOM)], headers: ['Cache-Control' => 'no-store']);
    }

    /** 404 when the person is not visible to the current member (no hint that it exists). */
    private function readable(MembershipId $membership): UserRow
    {
        return $this->directory->get($membership, $this->permissions->grant(OrganisationPermissions::USER_READ));
    }

    /** Visible, and inside the scope of $permission; otherwise 404 or 403. */
    private function manageable(MembershipId $membership, string $permission): void
    {
        $row = $this->readable($membership);
        if (!$this->scopes->coversRow($this->permissions->grant($permission), $row)) {
            throw OrganisationProblem::outOfScope();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function user(UserRow $row): array
    {
        $roles = [];
        foreach ($row->roles as $roleId => $name) {
            $roles[] = ['id' => $roleId, 'name' => $name];
        }

        return [
            'id' => $row->membershipId->toString(),
            'displayName' => $row->displayName,
            'email' => $row->email,
            'status' => $row->status,
            'joinedAt' => $row->joinedAt?->format(\DATE_ATOM),
            'roles' => $roles,
            'jobTitle' => $row->profile->jobTitle,
            'departmentId' => $row->profile->department?->toString(),
            'locationId' => $row->profile->location?->toString(),
            'managerMembershipId' => $row->profile->manager?->toString(),
            'personnelNumber' => $row->profile->personnelNumber,
            'startDate' => $row->profile->startDate?->format('Y-m-d'),
            'teamIds' => $row->teamIds,
        ];
    }
}
