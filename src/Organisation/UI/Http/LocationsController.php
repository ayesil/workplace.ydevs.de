<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http;

use App\Organisation\Application\OrganisationPermissions;
use App\Organisation\Application\Structure\ManageLocations;
use App\Organisation\Domain\Location\Bundesland;
use App\Organisation\Domain\Location\LocationId;
use App\Organisation\Domain\Location\LocationRepository;
use App\Organisation\Domain\UnitStatus;
use App\Organisation\UI\Http\Request\LocationRequest;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Locations (S03-B02). Every member may read them; audiences and pickers need them. */
final readonly class LocationsController
{
    public function __construct(
        private LocationRepository $locations,
        private ManageLocations $manage,
    ) {
    }

    #[Route('/api/v1/organisation/locations', name: 'api_organisation_locations', methods: ['GET'])]
    #[OA\Get(summary: 'List locations', tags: ['Organisation'])]
    #[OA\Response(response: 200, description: 'Locations sorted by name.', content: new OA\JsonContent(required: ['items'], properties: [
        new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/Location')),
    ]))]
    public function list(): JsonResponse
    {
        return new JsonResponse(['items' => array_map(Presenter::location(...), $this->locations->all())]);
    }

    #[Route('/api/v1/organisation/locations', name: 'api_organisation_locations_create', methods: ['POST'])]
    #[IsGranted(OrganisationPermissions::LOCATION_MANAGE)]
    #[OA\Post(summary: 'Create a location', tags: ['Organisation'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/LocationInput'))]
    #[OA\Response(response: 201, description: 'Created.', content: new OA\JsonContent(ref: '#/components/schemas/Location'))]
    #[OA\Response(response: 409, description: '`unit-name-taken`.')]
    #[OA\Response(response: 422, description: 'Invalid field.')]
    public function create(#[MapRequestPayload] LocationRequest $payload): JsonResponse
    {
        if (null === $payload->name || null === $payload->bundesland) {
            throw new UnprocessableEntityHttpException('Name and Bundesland are required.');
        }

        $location = $this->manage->create(trim($payload->name), Bundesland::from($payload->bundesland), $payload->timezone ?? 'Europe/Berlin', $payload->address?->toAddress());

        return new JsonResponse(Presenter::location($location), Response::HTTP_CREATED);
    }

    #[Route('/api/v1/organisation/locations/{id}', name: 'api_organisation_location', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    #[OA\Get(summary: 'Get a location', tags: ['Organisation'])]
    #[OA\Response(response: 200, description: 'The location.', content: new OA\JsonContent(ref: '#/components/schemas/Location'))]
    #[OA\Response(response: 404, description: 'Not a location of the current tenant.')]
    public function show(string $id): JsonResponse
    {
        return new JsonResponse(Presenter::location($this->locations->get(LocationId::fromString($id))));
    }

    #[Route('/api/v1/organisation/locations/{id}', name: 'api_organisation_location_update', requirements: ['id' => Requirement::UUID], methods: ['PATCH'])]
    #[IsGranted(OrganisationPermissions::LOCATION_MANAGE)]
    #[OA\Patch(summary: 'Change or archive a location', tags: ['Organisation'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/LocationInput'))]
    #[OA\Response(response: 200, description: 'Updated.', content: new OA\JsonContent(ref: '#/components/schemas/Location'))]
    #[OA\Response(response: 404, description: 'Not a location of the current tenant.')]
    #[OA\Response(response: 409, description: '`unit-name-taken`.')]
    public function update(string $id, #[MapRequestPayload] LocationRequest $payload): JsonResponse
    {
        $location = $this->manage->update(
            LocationId::fromString($id),
            null === $payload->name ? null : trim($payload->name),
            null === $payload->bundesland ? null : Bundesland::from($payload->bundesland),
            $payload->timezone,
            $payload->address?->toAddress(),
            null === $payload->status ? null : UnitStatus::from($payload->status),
        );

        return new JsonResponse(Presenter::location($location));
    }

    #[Route('/api/v1/organisation/locations/{id}', name: 'api_organisation_location_delete', requirements: ['id' => Requirement::UUID], methods: ['DELETE'])]
    #[IsGranted(OrganisationPermissions::LOCATION_MANAGE)]
    #[OA\Delete(summary: 'Delete an unused location', tags: ['Organisation'])]
    #[OA\Response(response: 204, description: 'Deleted.')]
    #[OA\Response(response: 404, description: 'Not a location of the current tenant.')]
    #[OA\Response(response: 409, description: '`unit-in-use`: archive it instead.')]
    public function delete(string $id): Response
    {
        $this->manage->delete(LocationId::fromString($id));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
