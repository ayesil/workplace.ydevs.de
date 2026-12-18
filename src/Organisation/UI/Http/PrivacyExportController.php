<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http;

use App\Organisation\Application\Privacy\PrivacyModule;
use App\Organisation\Application\Privacy\SubjectExports;
use App\Organisation\Domain\Privacy\SubjectExport;
use App\Shared\Domain\Id\MembershipId;
use OpenApi\Attributes as OA;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

/** Subject data exports (S03-B18). */
#[IsGranted(PrivacyModule::SUBJECT_EXPORT)]
final readonly class PrivacyExportController
{
    private const int LINK_SECONDS = 600;

    public function __construct(
        private SubjectExports $exports,
        private UriSigner $signer,
        private UrlGeneratorInterface $urls,
        private ClockInterface $clock,
    ) {
    }

    #[Route('/api/v1/privacy/subjects/{membershipId}/exports', name: 'api_privacy_subject_export', requirements: ['membershipId' => Requirement::UUID], methods: ['POST'])]
    #[OA\Post(description: 'Built within minutes; the requester gets an e-mail.', summary: 'Queue a data export of one person', tags: ['Privacy'])]
    #[OA\Response(response: 202, description: 'Queued.', content: new OA\JsonContent(ref: '#/components/schemas/SubjectExport'))]
    #[OA\Response(response: 404, description: 'Not a member of the current tenant.')]
    public function request(string $membershipId): JsonResponse
    {
        return new JsonResponse(self::export($this->exports->request(MembershipId::fromString($membershipId))), Response::HTTP_ACCEPTED);
    }

    #[Route('/api/v1/privacy/exports', name: 'api_privacy_exports', methods: ['GET'])]
    #[OA\Get(summary: 'Exports the current member requested', tags: ['Privacy'])]
    #[OA\Response(response: 200, description: 'Newest first.', content: new OA\JsonContent(required: ['items'], properties: [
        new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/SubjectExport')),
    ]))]
    public function list(): JsonResponse
    {
        return new JsonResponse(['items' => array_map(self::export(...), $this->exports->mine())]);
    }

    #[Route('/api/v1/privacy/exports/{id}/link', name: 'api_privacy_export_link', requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    #[OA\Post(summary: 'A signed download link, valid 10 minutes', tags: ['Privacy'])]
    #[OA\Response(response: 200, description: 'The link.', content: new OA\JsonContent(required: ['url', 'expiresAt'], properties: [
        new OA\Property(property: 'url', type: 'string'),
        new OA\Property(property: 'expiresAt', type: 'string', format: 'date-time'),
    ]))]
    #[OA\Response(response: 404, description: 'Not an export of the current member.')]
    public function link(string $id): JsonResponse
    {
        $export = $this->exports->get(Uuid::fromString($id));
        $expiresAt = $this->clock->now()->modify(\sprintf('+%d seconds', self::LINK_SECONDS));
        $url = $this->signer->sign($this->urls->generate('api_privacy_export_download', ['id' => $export->id()->toRfc4122()], UrlGeneratorInterface::ABSOLUTE_URL), $expiresAt);

        return new JsonResponse(['url' => $url, 'expiresAt' => $expiresAt->format(\DATE_ATOM)]);
    }

    #[Route('/api/v1/privacy/exports/{id}/download', name: 'api_privacy_export_download', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    #[OA\Get(description: 'Needs the signed link and the session of the requester.', summary: 'Download the export once', tags: ['Privacy'])]
    #[OA\Response(response: 200, description: 'The ZIP.', content: new OA\MediaType(mediaType: 'application/zip', schema: new OA\Schema(type: 'string', format: 'binary')))]
    #[OA\Response(response: 404, description: 'Invalid or expired link, or not an export of the current member.')]
    #[OA\Response(response: 409, description: '`export-not-ready`.')]
    #[OA\Response(response: 410, description: '`export-gone`: downloaded already or expired.')]
    public function download(string $id, Request $request): Response
    {
        if (!$this->signer->checkRequest($request)) {
            throw new NotFoundHttpException('Invalid or expired link.');
        }
        $zip = $this->exports->download(Uuid::fromString($id));

        $response = new Response($zip, Response::HTTP_OK, ['Content-Type' => 'application/zip', 'Cache-Control' => 'no-store']);
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, 'datenauskunft-'.$this->clock->now()->format('Y-m-d').'.zip'));

        return $response;
    }

    /**
     * @return array<string, mixed>
     */
    private static function export(SubjectExport $export): array
    {
        return [
            'id' => $export->id()->toRfc4122(),
            'membershipId' => $export->subjectMembershipId()->toRfc4122(),
            'status' => $export->status()->value,
            'createdAt' => $export->createdAt()->format(\DATE_ATOM),
            'readyAt' => $export->readyAt()?->format(\DATE_ATOM),
            'expiresAt' => $export->expiresAt()->format(\DATE_ATOM),
        ];
    }
}
