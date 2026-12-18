<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http;

use App\Organisation\Application\Privacy\PrivacyModule;
use App\Organisation\Application\Privacy\SubjectErasure;
use App\Organisation\Domain\Privacy\ErasureReport;
use App\Organisation\Domain\Privacy\ErasureReportRepository;
use App\Organisation\UI\Http\Request\ErasureRequest;
use App\Shared\Domain\Id\MembershipId;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Erasure of one person's data and the erasure reports (S03-B19). */
final readonly class PrivacyErasureController
{
    public function __construct(
        private SubjectErasure $erasure,
        private ErasureReportRepository $reports,
    ) {
    }

    #[Route('/api/v1/privacy/subjects/{membershipId}/erasure', name: 'api_privacy_subject_erasure', requirements: ['membershipId' => Requirement::UUID], methods: ['POST'])]
    #[IsGranted(PrivacyModule::SUBJECT_ERASE)]
    #[OA\Post(description: 'Needs re-authentication within 10 minutes and the display name typed as confirmation. Content stays and shows "Ehemalige:r Mitarbeiter:in".', summary: 'Erase the data of a deactivated person', tags: ['Privacy'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['confirmation', 'reason'], properties: [
        new OA\Property(property: 'confirmation', type: 'string', maxLength: 120),
        new OA\Property(property: 'reason', description: 'Legal basis and reason, without names.', type: 'string', maxLength: 500),
    ]))]
    #[OA\Response(response: 201, description: 'The erasure report.', content: new OA\JsonContent(ref: '#/components/schemas/ErasureReport'))]
    #[OA\Response(response: 403, description: '`reauthentication-required`.')]
    #[OA\Response(response: 404, description: 'Not a member of the current tenant.')]
    #[OA\Response(response: 409, description: '`erasure-needs-deactivation`.')]
    #[OA\Response(response: 422, description: '`erasure-confirmation-mismatch`, `cannot-erase-self` or an invalid field.')]
    public function erase(string $membershipId, #[MapRequestPayload] ErasureRequest $payload): JsonResponse
    {
        $report = $this->erasure->request(MembershipId::fromString($membershipId), $payload->confirmation, $payload->reason);

        return new JsonResponse(self::report($report), Response::HTTP_CREATED);
    }

    #[Route('/api/v1/privacy/erasures', name: 'api_privacy_erasures', methods: ['GET'])]
    #[IsGranted(PrivacyModule::REGISTRY_READ)]
    #[OA\Get(summary: 'The latest 100 erasure reports', tags: ['Privacy'])]
    #[OA\Response(response: 200, description: 'Newest first.', content: new OA\JsonContent(required: ['items'], properties: [
        new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/ErasureReport')),
    ]))]
    public function list(): JsonResponse
    {
        return new JsonResponse(['items' => array_map(self::report(...), $this->reports->latest(100))]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function report(ErasureReport $report): array
    {
        return [
            'id' => $report->id()->toRfc4122(),
            'membershipId' => $report->subjectMembershipId()->toRfc4122(),
            'requestedBy' => $report->requestedBy()?->toRfc4122(),
            'trigger' => $report->trigger()->value,
            'reason' => $report->reason(),
            'counts' => (object) $report->counts(),
            'executedAt' => $report->executedAt()->format(\DATE_ATOM),
        ];
    }
}
