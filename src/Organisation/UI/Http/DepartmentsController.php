<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http;

use App\Organisation\Application\OrganisationPermissions;
use App\Organisation\Application\Structure\ManageDepartments;
use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Department\DepartmentRepository;
use App\Organisation\Domain\UnitStatus;
use App\Organisation\UI\Http\Request\DepartmentRequest;
use App\Organisation\UI\Http\Request\MoveDepartmentRequest;
use App\Shared\Domain\Id\MembershipId;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** The department tree (S03-B03). Every member may read it. */
final readonly class DepartmentsController
{
    public function __construct(
        private DepartmentRepository $departments,
        private ManageDepartments $manage,
    ) {
    }

    #[Route('/api/v1/organisation/departments', name: 'api_organisation_departments', methods: ['GET'])]
    #[OA\Get(summary: 'List departments as a flat tree', tags: ['Organisation'])]
    #[OA\Response(response: 200, description: 'Departments in tree order: every parent before its children.', content: new OA\JsonContent(required: ['items'], properties: [
        new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/Department')),
    ]))]
    public function list(): JsonResponse
    {
        return new JsonResponse(['items' => array_map(Presenter::department(...), $this->departments->all())]);
    }

    #[Route('/api/v1/organisation/departments', name: 'api_organisation_departments_create', methods: ['POST'])]
    #[IsGranted(OrganisationPermissions::DEPARTMENT_MANAGE)]
    #[OA\Post(summary: 'Create a department', tags: ['Organisation'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/DepartmentInput'))]
    #[OA\Response(response: 201, description: 'Created.', content: new OA\JsonContent(ref: '#/components/schemas/Department'))]
    #[OA\Response(response: 409, description: '`unit-name-taken` (same name below the same parent).')]
    #[OA\Response(response: 422, description: 'Invalid field, `unknown-unit`, `unknown-member` or `department-too-deep`.')]
    public function create(#[MapRequestPayload] DepartmentRequest $payload): JsonResponse
    {
        if (null === $payload->name) {
            throw new UnprocessableEntityHttpException('A name is required.');
        }

        $department = $this->manage->create(
            trim($payload->name),
            null === $payload->parentId ? null : DepartmentId::fromString($payload->parentId),
            self::blankToNull($payload->code),
            null === $payload->headMembershipId ? null : MembershipId::fromString($payload->headMembershipId),
        );

        return new JsonResponse(Presenter::department($department), Response::HTTP_CREATED);
    }

    #[Route('/api/v1/organisation/departments/{id}', name: 'api_organisation_department', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    #[OA\Get(summary: 'Get a department', tags: ['Organisation'])]
    #[OA\Response(response: 200, description: 'The department.', content: new OA\JsonContent(ref: '#/components/schemas/Department'))]
    #[OA\Response(response: 404, description: 'Not a department of the current tenant.')]
    public function show(string $id): JsonResponse
    {
        return new JsonResponse(Presenter::department($this->departments->get(DepartmentId::fromString($id))));
    }

    #[Route('/api/v1/organisation/departments/{id}', name: 'api_organisation_department_update', requirements: ['id' => Requirement::UUID], methods: ['PATCH'])]
    #[IsGranted(OrganisationPermissions::DEPARTMENT_MANAGE)]
    #[OA\Patch(summary: 'Rename, change the head or archive a department', tags: ['Organisation'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/DepartmentInput'))]
    #[OA\Response(response: 200, description: 'Updated.', content: new OA\JsonContent(ref: '#/components/schemas/Department'))]
    #[OA\Response(response: 404, description: 'Not a department of the current tenant.')]
    #[OA\Response(response: 409, description: '`unit-name-taken`.')]
    public function update(string $id, Request $request, #[MapRequestPayload] DepartmentRequest $payload): JsonResponse
    {
        $department = $this->manage->update(
            DepartmentId::fromString($id),
            null === $payload->name ? null : trim($payload->name),
            self::blankToNull($payload->code),
            RequestFields::has($request, 'code'),
            null === $payload->headMembershipId ? null : MembershipId::fromString($payload->headMembershipId),
            RequestFields::has($request, 'headMembershipId'),
            null === $payload->status ? null : UnitStatus::from($payload->status),
        );

        return new JsonResponse(Presenter::department($department));
    }

    #[Route('/api/v1/organisation/departments/{id}/move', name: 'api_organisation_department_move', requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    #[IsGranted(OrganisationPermissions::DEPARTMENT_MANAGE)]
    #[OA\Post(summary: 'Move a department below another one (or to the top level)', tags: ['Organisation'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(properties: [new OA\Property(property: 'parentId', type: ['string', 'null'], format: 'uuid')]))]
    #[OA\Response(response: 200, description: 'Moved.', content: new OA\JsonContent(ref: '#/components/schemas/Department'))]
    #[OA\Response(response: 409, description: '`unit-name-taken` below the new parent.')]
    #[OA\Response(response: 422, description: '`department-cycle`, `department-too-deep` or `unknown-unit`.')]
    public function move(string $id, #[MapRequestPayload] MoveDepartmentRequest $payload): JsonResponse
    {
        $department = $this->manage->move(DepartmentId::fromString($id), null === $payload->parentId ? null : DepartmentId::fromString($payload->parentId));

        return new JsonResponse(Presenter::department($department));
    }

    #[Route('/api/v1/organisation/departments/{id}', name: 'api_organisation_department_delete', requirements: ['id' => Requirement::UUID], methods: ['DELETE'])]
    #[IsGranted(OrganisationPermissions::DEPARTMENT_MANAGE)]
    #[OA\Delete(summary: 'Delete an unused department without sub-departments', tags: ['Organisation'])]
    #[OA\Response(response: 204, description: 'Deleted.')]
    #[OA\Response(response: 404, description: 'Not a department of the current tenant.')]
    #[OA\Response(response: 409, description: '`unit-in-use`: it has sub-departments or teams; archive it instead.')]
    public function delete(string $id): Response
    {
        $this->manage->delete(DepartmentId::fromString($id));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    private static function blankToNull(?string $value): ?string
    {
        return null === $value || '' === trim($value) ? null : trim($value);
    }
}
