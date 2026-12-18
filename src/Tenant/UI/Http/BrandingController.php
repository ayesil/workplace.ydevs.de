<?php

declare(strict_types=1);

namespace App\Tenant\UI\Http;

use App\Shared\Application\Tenancy\TenantContext;
use App\Tenant\Application\Branding\BrandingProblem;
use App\Tenant\Application\Branding\LogoSanitiser;
use App\Tenant\Application\Branding\TenantBranding;
use App\Tenant\Application\TenantPermissions;
use App\Tenant\UI\Http\Request\BrandingRequest;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Tenant branding (S02-B01 … B03): read by every member, changed with `tenant.branding.manage`. */
final readonly class BrandingController
{
    public const string LOGO_PATH = '/api/v1/tenant/branding/logo';

    public function __construct(
        private TenantBranding $branding,
        private TenantContext $tenantContext,
    ) {
    }

    #[Route('/api/v1/tenant/branding', name: 'api_tenant_branding', methods: ['GET'])]
    #[OA\Get(summary: 'Branding of the active tenant', tags: ['Tenant'])]
    #[OA\Response(response: 200, description: 'Default preset, accent colour and logo URL.', content: new OA\JsonContent(ref: '#/components/schemas/Branding'))]
    public function show(): JsonResponse
    {
        return new JsonResponse($this->branding->current()->toArray(self::LOGO_PATH));
    }

    #[Route('/api/v1/tenant/branding', name: 'api_tenant_branding_change', methods: ['PUT'])]
    #[IsGranted(TenantPermissions::BRANDING_MANAGE)]
    #[OA\Put(summary: 'Change default preset and accent colour', tags: ['Tenant'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['preset'], properties: [
        new OA\Property(property: 'preset', type: 'string', enum: ['calm-teal', 'graphite-indigo', 'warm-sage']),
        new OA\Property(property: 'accentColour', type: ['string', 'null'], example: '#0F6E8C'),
    ]))]
    #[OA\Response(response: 200, description: 'The new branding.', content: new OA\JsonContent(ref: '#/components/schemas/Branding'))]
    #[OA\Response(response: 422, description: '`unknown-preset`, or `accent-contrast-insufficient` with `suggestion`.')]
    public function change(#[MapRequestPayload] BrandingRequest $payload): JsonResponse
    {
        return new JsonResponse($this->branding->update($payload->preset, $payload->accentColour)->toArray(self::LOGO_PATH));
    }

    #[Route(self::LOGO_PATH, name: 'api_tenant_branding_logo', methods: ['GET'])]
    #[OA\Get(summary: 'Logo of the active tenant', tags: ['Tenant'])]
    #[OA\Response(response: 200, description: 'PNG or sanitised SVG.')]
    #[OA\Response(response: 404, description: 'No logo.')]
    public function logo(): Response
    {
        return self::logoResponse($this->branding->logo($this->tenantContext->tenantId()));
    }

    #[Route(self::LOGO_PATH, name: 'api_tenant_branding_logo_change', methods: ['POST'])]
    #[IsGranted(TenantPermissions::BRANDING_MANAGE)]
    #[OA\Post(summary: 'Upload a new logo (multipart field `logo`)', tags: ['Tenant'])]
    #[OA\RequestBody(required: true, content: new OA\MediaType(mediaType: 'multipart/form-data', schema: new OA\Schema(required: ['logo'], properties: [
        new OA\Property(property: 'logo', type: 'string', format: 'binary'),
    ])))]
    #[OA\Response(response: 200, description: 'The new branding.', content: new OA\JsonContent(ref: '#/components/schemas/Branding'))]
    #[OA\Response(response: 422, description: '`logo-invalid` or `logo-too-large`.')]
    public function uploadLogo(Request $request): JsonResponse
    {
        $file = $request->files->get('logo');
        if (!$file instanceof UploadedFile || !$file->isValid()) {
            throw BrandingProblem::invalidLogo();
        }
        if ($file->getSize() > LogoSanitiser::MAX_BYTES) {
            throw BrandingProblem::logoTooLarge();
        }

        return new JsonResponse($this->branding->replaceLogo($file->getContent())->toArray(self::LOGO_PATH));
    }

    #[Route(self::LOGO_PATH, name: 'api_tenant_branding_logo_remove', methods: ['DELETE'])]
    #[IsGranted(TenantPermissions::BRANDING_MANAGE)]
    #[OA\Delete(summary: 'Remove the logo', tags: ['Tenant'])]
    #[OA\Response(response: 200, description: 'The new branding.', content: new OA\JsonContent(ref: '#/components/schemas/Branding'))]
    public function removeLogo(): JsonResponse
    {
        return new JsonResponse($this->branding->removeLogo()->toArray(self::LOGO_PATH));
    }

    /**
     * @param array{content: string, mime: string}|null $logo
     */
    public static function logoResponse(?array $logo): Response
    {
        if (null === $logo) {
            throw new NotFoundHttpException();
        }

        return new Response($logo['content'], Response::HTTP_OK, [
            'Content-Type' => $logo['mime'],
            'Content-Disposition' => 'inline; filename="logo"',
            // The URL carries the content hash (?v=…), so the file may be cached long.
            'Cache-Control' => 'private, max-age=31536000, immutable',
        ]);
    }
}
