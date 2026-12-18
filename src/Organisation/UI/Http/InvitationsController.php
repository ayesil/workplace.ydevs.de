<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http;

use App\Organisation\Application\Invitation\InvitationCardRenderer;
use App\Organisation\Application\Invitation\IssuedInvitation;
use App\Organisation\Application\Invitation\ManageInvitations;
use App\Organisation\Application\Invitation\NewInvitation;
use App\Organisation\Application\OrganisationPermissions;
use App\Organisation\Domain\Company\CompanyRepository;
use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Invitation\Invitation;
use App\Organisation\Domain\Invitation\InvitationChannel;
use App\Organisation\Domain\Invitation\InvitationId;
use App\Organisation\Domain\Invitation\InvitationRepository;
use App\Organisation\Domain\Location\LocationId;
use App\Organisation\Domain\Team\TeamId;
use App\Organisation\UI\Http\Request\InvitationCardsRequest;
use App\Organisation\UI\Http\Request\InvitationRequest;
use App\Shared\Application\Tenancy\TenantContext;
use App\Tenant\Application\Api\TenantDirectory;
use OpenApi\Attributes as OA;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Invitations by e-mail, QR card or one-time code (S03-B07, B10). */
#[IsGranted(OrganisationPermissions::INVITATION_MANAGE)]
final readonly class InvitationsController
{
    public function __construct(
        private InvitationRepository $invitations,
        private ManageInvitations $manage,
        private InvitationCardRenderer $cards,
        private TenantDirectory $tenants,
        private TenantContext $tenantContext,
        private CompanyRepository $companies,
        private ClockInterface $clock,
    ) {
    }

    #[Route('/api/v1/organisation/invitations', name: 'api_organisation_invitations', methods: ['GET'])]
    #[OA\Get(summary: 'List invitations, newest first', tags: ['Organisation'])]
    #[OA\Response(response: 200, description: 'Invitations and the e-mail queue.', content: new OA\JsonContent(required: ['items', 'mailQueued'], properties: [
        new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/Invitation')),
        new OA\Property(property: 'mailQueued', description: 'E-mails still waiting for the hourly sending budget.', type: 'integer'),
    ]))]
    public function list(): JsonResponse
    {
        return new JsonResponse(['items' => array_map($this->invitation(...), $this->manage->visible()), 'mailQueued' => $this->invitations->queuedMailCount()]);
    }

    #[Route('/api/v1/organisation/invitations', name: 'api_organisation_invitations_create', methods: ['POST'])]
    #[OA\Post(summary: 'Invite a person', tags: ['Organisation'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/InvitationInput'))]
    #[OA\Response(response: 201, description: 'Created. `code` is set only for one-time codes and is shown only now.', content: new OA\JsonContent(ref: '#/components/schemas/IssuedInvitation'))]
    #[OA\Response(response: 403, description: 'Missing permission or a preset role the member cannot grant (`permission-delegation-denied`).')]
    #[OA\Response(response: 409, description: '`already-member`, `invitation-pending` or `personnel-number-taken`.')]
    #[OA\Response(response: 422, description: 'Invalid field, `invitation-email-required`, `email-required-for-role`, `unknown-role` or `unknown-unit`.')]
    public function create(#[MapRequestPayload] InvitationRequest $payload): JsonResponse
    {
        $blank = static fn (?string $value): ?string => null === $value || '' === trim($value) ? null : trim($value);
        $issued = $this->manage->create(new NewInvitation(
            InvitationChannel::from($payload->channel),
            $blank($payload->email),
            $blank($payload->firstName),
            $blank($payload->personnelNumber),
            null === $payload->departmentId ? null : DepartmentId::fromString($payload->departmentId),
            null === $payload->teamId ? null : TeamId::fromString($payload->teamId),
            array_values(array_unique($payload->roleIds)),
            null === $payload->locationId ? null : LocationId::fromString($payload->locationId),
        ));

        return new JsonResponse($this->issued($issued), Response::HTTP_CREATED, ['Cache-Control' => 'no-store']);
    }

    #[Route('/api/v1/organisation/invitations/{id}/resend', name: 'api_organisation_invitation_resend', requirements: ['id' => Requirement::UUID], methods: ['POST'])]
    #[OA\Post(summary: 'New link or code for an open invitation; the old one stops working', tags: ['Organisation'])]
    #[OA\Response(response: 200, description: 'Renewed.', content: new OA\JsonContent(ref: '#/components/schemas/IssuedInvitation'))]
    #[OA\Response(response: 404, description: 'Not an invitation of the current tenant.')]
    #[OA\Response(response: 409, description: '`invitation-closed`.')]
    public function resend(string $id): JsonResponse
    {
        return new JsonResponse($this->issued($this->manage->resend(InvitationId::fromString($id))), headers: ['Cache-Control' => 'no-store']);
    }

    #[Route('/api/v1/organisation/invitations/{id}', name: 'api_organisation_invitation_revoke', requirements: ['id' => Requirement::UUID], methods: ['DELETE'])]
    #[OA\Delete(summary: 'Revoke an open invitation', tags: ['Organisation'])]
    #[OA\Response(response: 204, description: 'Revoked.')]
    #[OA\Response(response: 404, description: 'Not an invitation of the current tenant.')]
    #[OA\Response(response: 409, description: '`invitation-closed`.')]
    public function revoke(string $id): Response
    {
        $this->manage->revoke(InvitationId::fromString($id));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /*
     * POST instead of the GET named in S03-B10: printing creates new secrets
     * and makes earlier cards of the same invitations invalid.
     */
    #[Route('/api/v1/organisation/invitations/cards', name: 'api_organisation_invitation_cards', methods: ['POST'])]
    #[OA\Post(summary: 'Print QR cards (PDF) for up to 200 open QR invitations', tags: ['Organisation'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['invitationIds'], properties: [
        new OA\Property(property: 'invitationIds', type: 'array', items: new OA\Items(type: 'string', format: 'uuid'), maxItems: ManageInvitations::MAX_CARDS),
    ]))]
    #[OA\Response(response: 200, description: 'A4 PDF, eight cards per page.', content: new OA\MediaType(mediaType: 'application/pdf', schema: new OA\Schema(type: 'string', format: 'binary')))]
    #[OA\Response(response: 404, description: 'An invitation is not one of the current tenant.')]
    #[OA\Response(response: 409, description: '`invitation-closed`: not an open QR invitation.')]
    public function cards(#[MapRequestPayload] InvitationCardsRequest $payload): Response
    {
        $cards = $this->manage->cards(array_map(InvitationId::fromString(...), array_values(array_unique($payload->invitationIds))));
        $tenant = $this->tenantContext->tenantId();
        $pdf = $this->cards->render(
            $this->companies->current()?->legalName() ?? $this->tenants->name($tenant) ?? '',
            $this->tenants->slug($tenant) ?? '',
            array_map(static fn (array $card): array => ['firstName' => $card['invitation']->firstName(), 'token' => $card['token'], 'code' => $card['code'], 'expiresAt' => $card['invitation']->expiresAt()], $cards),
            $this->companies->current()?->defaultLocale() ?? 'de',
        );

        return new Response($pdf, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="einladungskarten.pdf"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function issued(IssuedInvitation $issued): array
    {
        return ['invitation' => $this->invitation($issued->invitation), 'code' => $issued->code];
    }

    /**
     * @return array<string, mixed>
     */
    private function invitation(Invitation $invitation): array
    {
        return [
            'id' => $invitation->id()->toString(),
            'channel' => $invitation->channel()->value,
            'status' => $invitation->status($this->clock->now())->value,
            'email' => $invitation->email(),
            'firstName' => $invitation->firstName(),
            'personnelNumber' => $invitation->personnelNumber(),
            'departmentId' => $invitation->departmentId()?->toString(),
            'teamId' => $invitation->teamId()?->toString(),
            'locationId' => $invitation->locationId()?->toString(),
            'roleIds' => $invitation->roleIds(),
            'mailStatus' => $invitation->mailStatus()->value,
            'expiresAt' => $invitation->expiresAt()->format(\DATE_ATOM),
            'createdAt' => $invitation->createdAt()->format(\DATE_ATOM),
            'acceptedMembershipId' => $invitation->acceptedMembershipId()?->toString(),
        ];
    }
}
