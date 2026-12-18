<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http;

use App\Organisation\Application\OrganisationPermissions;
use App\Organisation\Application\People\ManageProfiles;
use App\Organisation\Application\People\UserDirectory;
use App\Organisation\Application\People\UserQuery;
use App\Organisation\Application\People\UserRow;
use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Location\LocationId;
use App\Organisation\Domain\Profile\ProfileData;
use App\Organisation\Domain\Team\TeamId;
use App\Organisation\UI\Http\Request\ProfileRequest;
use App\Organisation\UI\Http\Request\UserListQuery;
use App\Shared\Domain\Id\MembershipId;
use DateTimeImmutable;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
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
        ));

        return new JsonResponse(['items' => array_map(self::user(...), $result['items']), 'total' => $result['total'], 'page' => $query->page, 'perPage' => $query->perPage]);
    }

    #[Route('/api/v1/organisation/users/{id}', name: 'api_organisation_user', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    #[IsGranted(OrganisationPermissions::USER_READ)]
    #[OA\Get(summary: 'Get a person', tags: ['Organisation'])]
    #[OA\Response(response: 200, description: 'The person.', content: new OA\JsonContent(ref: '#/components/schemas/User'))]
    #[OA\Response(response: 404, description: 'Not a member of the current tenant.')]
    public function show(string $id): JsonResponse
    {
        return new JsonResponse(self::user($this->directory->get(MembershipId::fromString($id))));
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
        $current = $this->profiles->current($membership);
        $has = static fn (string $field): bool => RequestFields::has($request, $field);
        $clean = static fn (?string $value): ?string => null === $value || '' === trim($value) ? null : trim($value);

        $this->profiles->update($membership, new ProfileData(
            $has('jobTitle') ? $clean($payload->jobTitle) : $current->jobTitle,
            $has('departmentId') ? (null === $payload->departmentId ? null : DepartmentId::fromString($payload->departmentId)) : $current->department,
            $has('locationId') ? (null === $payload->locationId ? null : LocationId::fromString($payload->locationId)) : $current->location,
            $has('managerMembershipId') ? (null === $payload->managerMembershipId ? null : MembershipId::fromString($payload->managerMembershipId)) : $current->manager,
            $has('personnelNumber') ? $clean($payload->personnelNumber) : $current->personnelNumber,
            $has('startDate') ? (null === $payload->startDate ? null : new DateTimeImmutable($payload->startDate)) : $current->startDate,
        ));

        return new JsonResponse(self::user($this->directory->get($membership)));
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
