<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http;

use App\Organisation\Application\OrganisationPermissions;
use App\Organisation\Application\Setup\DepartmentTemplates;
use App\Organisation\Application\Setup\SetupAnswers;
use App\Organisation\Application\Setup\SetupWizard;
use App\Organisation\Domain\Setup\SetupState;
use App\Organisation\UI\Http\Request\SetupRequest;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Setup wizard (S03-B13, spec §4.1). */
#[IsGranted(OrganisationPermissions::SETUP_MANAGE)]
final readonly class SetupController
{
    public function __construct(private SetupWizard $wizard)
    {
    }

    #[Route('/api/v1/organisation/setup', name: 'api_organisation_setup', methods: ['GET'])]
    #[OA\Get(summary: 'Saved wizard answers and the suggestions per industry', tags: ['Organisation'])]
    #[OA\Response(response: 200, description: 'The state.', content: new OA\JsonContent(ref: '#/components/schemas/SetupState'))]
    public function show(): JsonResponse
    {
        return new JsonResponse($this->present($this->wizard->state()));
    }

    #[Route('/api/v1/organisation/setup', name: 'api_organisation_setup_save', methods: ['PUT'])]
    #[OA\Put(summary: 'Save the answers and the current step', tags: ['Organisation'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['step', 'answers'], properties: [
        new OA\Property(property: 'step', type: 'integer', maximum: 7, minimum: 1),
        new OA\Property(property: 'answers', ref: '#/components/schemas/SetupAnswers'),
    ]))]
    #[OA\Response(response: 200, description: 'Saved.', content: new OA\JsonContent(ref: '#/components/schemas/SetupState'))]
    #[OA\Response(response: 422, description: 'Invalid answer.')]
    public function save(#[MapRequestPayload] SetupRequest $payload): JsonResponse
    {
        return new JsonResponse($this->present($this->wizard->save($payload->step, SetupAnswers::fromArray($payload->answers))));
    }

    #[Route('/api/v1/organisation/setup/apply', name: 'api_organisation_setup_apply', methods: ['POST'])]
    #[OA\Post(description: 'Idempotent: applying again creates nothing twice.', summary: 'Create the suggested structure', tags: ['Organisation'])]
    #[OA\Response(response: 200, description: 'Counts of what was created now.', content: new OA\JsonContent(required: ['created', 'state'], properties: [
        new OA\Property(property: 'created', required: ['locations', 'departments', 'modules', 'invitations'], properties: [
            new OA\Property(property: 'locations', type: 'integer'),
            new OA\Property(property: 'departments', type: 'integer'),
            new OA\Property(property: 'modules', type: 'integer'),
            new OA\Property(property: 'invitations', type: 'integer'),
        ], type: 'object'),
        new OA\Property(property: 'state', ref: '#/components/schemas/SetupState'),
    ]))]
    #[OA\Response(response: 422, description: '`unknown-module`, `module-dependency-missing`.')]
    public function apply(): JsonResponse
    {
        $created = $this->wizard->apply();

        return new JsonResponse(['created' => $created, 'state' => $this->present($this->wizard->state())]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(?SetupState $state): array
    {
        return [
            'step' => $state?->step() ?? 1,
            'answers' => SetupAnswers::fromArray($state?->answers() ?? [])->toArray(),
            'appliedAt' => $state?->appliedAt()?->format(\DATE_ATOM),
            'departmentTemplates' => DepartmentTemplates::INDUSTRIES,
            'sizes' => DepartmentTemplates::SIZES,
        ];
    }
}
