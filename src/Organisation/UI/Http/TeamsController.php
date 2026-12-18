<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http;

use App\Organisation\Application\OrganisationPermissions;
use App\Organisation\Application\Structure\ManageTeams;
use App\Organisation\Application\Structure\TeamChange;
use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Team\TeamId;
use App\Organisation\Domain\Team\TeamMember;
use App\Organisation\Domain\Team\TeamRepository;
use App\Organisation\Domain\UnitStatus;
use App\Organisation\UI\Http\Request\TeamMembersRequest;
use App\Organisation\UI\Http\Request\TeamRequest;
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

/** Teams (S03-B04). Every member may read them. */
final readonly class TeamsController
{
    public function __construct(
        private TeamRepository $teams,
        private ManageTeams $manage,
    ) {
    }

    #[Route('/api/v1/organisation/teams', name: 'api_organisation_teams', methods: ['GET'])]
    #[OA\Get(summary: 'List teams', tags: ['Organisation'])]
    #[OA\Response(response: 200, description: 'Teams sorted by name.', content: new OA\JsonContent(required: ['items'], properties: [
        new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/Team')),
    ]))]
    public function list(): JsonResponse
    {
        $counts = $this->teams->memberCounts();
        $items = [];
        foreach ($this->teams->all() as $team) {
            $items[] = Presenter::team($team, $counts[$team->id()->toString()] ?? 0);
        }

        return new JsonResponse(['items' => $items]);
    }

    #[Route('/api/v1/organisation/teams', name: 'api_organisation_teams_create', methods: ['POST'])]
    #[IsGranted(OrganisationPermissions::TEAM_MANAGE)]
    #[OA\Post(summary: 'Create a team', tags: ['Organisation'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/TeamInput'))]
    #[OA\Response(response: 201, description: 'Created.', content: new OA\JsonContent(ref: '#/components/schemas/Team'))]
    #[OA\Response(response: 409, description: '`unit-name-taken`.')]
    #[OA\Response(response: 422, description: 'Invalid field, `unknown-unit` or `unknown-member`.')]
    public function create(#[MapRequestPayload] TeamRequest $payload): JsonResponse
    {
        if (null === $payload->name) {
            throw new UnprocessableEntityHttpException('A name is required.');
        }

        $team = $this->manage->create(
            trim($payload->name),
            self::blankToNull($payload->description),
            null === $payload->homeDepartmentId ? null : DepartmentId::fromString($payload->homeDepartmentId),
            null === $payload->leadMembershipId ? null : MembershipId::fromString($payload->leadMembershipId),
        );

        return new JsonResponse(Presenter::team($team, 0), Response::HTTP_CREATED);
    }

    #[Route('/api/v1/organisation/teams/{id}', name: 'api_organisation_team', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    #[OA\Get(summary: 'Get a team with its members', tags: ['Organisation'])]
    #[OA\Response(response: 200, description: 'The team.', content: new OA\JsonContent(allOf: [
        new OA\Schema(ref: '#/components/schemas/Team'),
        new OA\Schema(required: ['memberIds'], properties: [new OA\Property(property: 'memberIds', type: 'array', items: new OA\Items(type: 'string', format: 'uuid'))]),
    ]))]
    #[OA\Response(response: 404, description: 'Not a team of the current tenant.')]
    public function show(string $id): JsonResponse
    {
        $team = $this->teams->get(TeamId::fromString($id));
        $members = array_map(static fn (TeamMember $member): string => $member->membershipId()->toString(), $this->teams->members($team->id()));

        return new JsonResponse(Presenter::team($team, \count($members)) + ['memberIds' => $members]);
    }

    #[Route('/api/v1/organisation/teams/{id}', name: 'api_organisation_team_update', requirements: ['id' => Requirement::UUID], methods: ['PATCH'])]
    #[IsGranted(OrganisationPermissions::TEAM_MANAGE)]
    #[OA\Patch(summary: 'Change or archive a team', tags: ['Organisation'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/TeamInput'))]
    #[OA\Response(response: 200, description: 'Updated.', content: new OA\JsonContent(ref: '#/components/schemas/Team'))]
    #[OA\Response(response: 404, description: 'Not a team of the current tenant.')]
    #[OA\Response(response: 409, description: '`unit-name-taken`.')]
    public function update(string $id, Request $request, #[MapRequestPayload] TeamRequest $payload): JsonResponse
    {
        $team = $this->manage->update(TeamId::fromString($id), new TeamChange(
            null === $payload->name ? null : trim($payload->name),
            self::blankToNull($payload->description),
            RequestFields::has($request, 'description'),
            null === $payload->homeDepartmentId ? null : DepartmentId::fromString($payload->homeDepartmentId),
            RequestFields::has($request, 'homeDepartmentId'),
            null === $payload->leadMembershipId ? null : MembershipId::fromString($payload->leadMembershipId),
            RequestFields::has($request, 'leadMembershipId'),
            null === $payload->status ? null : UnitStatus::from($payload->status),
        ));

        return new JsonResponse(Presenter::team($team, $this->teams->memberCounts()[$team->id()->toString()] ?? 0));
    }

    #[Route('/api/v1/organisation/teams/{id}/members', name: 'api_organisation_team_members', requirements: ['id' => Requirement::UUID], methods: ['PUT'])]
    #[IsGranted(OrganisationPermissions::TEAM_MANAGE)]
    #[OA\Put(summary: 'Replace the members of a team', tags: ['Organisation'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['membershipIds'], properties: [
        new OA\Property(property: 'membershipIds', type: 'array', items: new OA\Items(type: 'string', format: 'uuid'), maxItems: ManageTeams::MAX_MEMBERS),
    ]))]
    #[OA\Response(response: 204, description: 'Members replaced.')]
    #[OA\Response(response: 404, description: 'Not a team of the current tenant.')]
    #[OA\Response(response: 422, description: '`unknown-member` or too many members.')]
    public function members(string $id, #[MapRequestPayload] TeamMembersRequest $payload): Response
    {
        $this->manage->replaceMembers(TeamId::fromString($id), array_map(MembershipId::fromString(...), array_values(array_unique($payload->membershipIds))));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    #[Route('/api/v1/organisation/teams/{id}', name: 'api_organisation_team_delete', requirements: ['id' => Requirement::UUID], methods: ['DELETE'])]
    #[IsGranted(OrganisationPermissions::TEAM_MANAGE)]
    #[OA\Delete(summary: 'Delete a team', tags: ['Organisation'])]
    #[OA\Response(response: 204, description: 'Deleted.')]
    #[OA\Response(response: 404, description: 'Not a team of the current tenant.')]
    public function delete(string $id): Response
    {
        $this->manage->delete(TeamId::fromString($id));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    private static function blankToNull(?string $value): ?string
    {
        return null === $value || '' === trim($value) ? null : trim($value);
    }
}
