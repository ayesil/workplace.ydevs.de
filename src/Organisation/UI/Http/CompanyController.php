<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http;

use App\Organisation\Application\OrganisationPermissions;
use App\Organisation\Application\Structure\CompanyChange;
use App\Organisation\Application\Structure\ManageCompany;
use App\Organisation\UI\Http\Request\CompanyRequest;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Company data (S03-B01). Every member may read it. */
final readonly class CompanyController
{
    public function __construct(private ManageCompany $company)
    {
    }

    #[Route('/api/v1/organisation/company', name: 'api_organisation_company', methods: ['GET'])]
    #[OA\Get(summary: 'Company data of the current tenant', tags: ['Organisation'])]
    #[OA\Response(response: 200, description: 'Company data.', content: new OA\JsonContent(ref: '#/components/schemas/Company'))]
    public function show(): JsonResponse
    {
        return new JsonResponse(Presenter::company($this->company->current()));
    }

    #[Route('/api/v1/organisation/company', name: 'api_organisation_company_update', methods: ['PATCH'])]
    #[IsGranted(OrganisationPermissions::COMPANY_UPDATE)]
    #[OA\Patch(summary: 'Change company data', tags: ['Organisation'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CompanyInput'))]
    #[OA\Response(response: 200, description: 'Updated.', content: new OA\JsonContent(ref: '#/components/schemas/Company'))]
    #[OA\Response(response: 422, description: 'Invalid field.')]
    public function update(Request $request, #[MapRequestPayload] CompanyRequest $payload): JsonResponse
    {
        $company = $this->company->update(new CompanyChange(
            null === $payload->legalName ? null : trim($payload->legalName),
            $payload->address?->toAddress(),
            null === $payload->vatId || '' === $payload->vatId ? null : $payload->vatId,
            RequestFields::has($request, 'vatId'),
            $payload->defaultLocale,
            $payload->timezone,
            $payload->anonymiseAfterMonths,
        ));

        return new JsonResponse(Presenter::company($company));
    }
}
