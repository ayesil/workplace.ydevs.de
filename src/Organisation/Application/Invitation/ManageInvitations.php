<?php

declare(strict_types=1);

namespace App\Organisation\Application\Invitation;

use App\Identity\Application\Api\CurrentSession;
use App\Identity\Application\Api\IdentityFacade;
use App\Identity\Application\Api\SessionPrincipal;
use App\Organisation\Application\OrganisationPermissions;
use App\Organisation\Application\Scope\OrganisationScopes;
use App\Organisation\Application\Structure\OrganisationProblem;
use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Department\DepartmentRepository;
use App\Organisation\Domain\Invitation\InvalidInvitationTransition;
use App\Organisation\Domain\Invitation\Invitation;
use App\Organisation\Domain\Invitation\InvitationChannel;
use App\Organisation\Domain\Invitation\InvitationId;
use App\Organisation\Domain\Invitation\InvitationRepository;
use App\Organisation\Domain\Location\LocationId;
use App\Organisation\Domain\Location\LocationRepository;
use App\Organisation\Domain\Profile\OrgProfile;
use App\Organisation\Domain\Profile\OrgProfileRepository;
use App\Organisation\Domain\Team\TeamId;
use App\Organisation\Domain\Team\TeamRepository;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Permission\PermissionChecker;
use App\Shared\Application\Permission\PermissionGrant;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Tenant\Application\Api\MemberOnboarding;
use App\Tenant\Application\Roles\RoleProblem;
use Psr\Clock\ClockInterface;

/** Create, resend, revoke and print invitations (S03-B07, B10). */
final readonly class ManageInvitations
{
    public const int MAX_CARDS = 200;

    public function __construct(
        private InvitationRepository $invitations,
        private DepartmentRepository $departments,
        private TeamRepository $teams,
        private OrgProfileRepository $profiles,
        private MemberOnboarding $onboarding,
        private IdentityFacade $identity,
        private CurrentSession $session,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private ClockInterface $clock,
        private AuditLog $audit,
        private InvitationValidity $validity,
        private IdGenerator $ids,
        private LocationRepository $locations,
        private PermissionChecker $permissions,
        private OrganisationScopes $scopes,
    ) {
    }

    /**
     * Invitations the current member may see: all with a company-wide grant,
     * otherwise those with a preset unit inside the scope and the own ones.
     *
     * @return list<Invitation>
     */
    public function visible(): array
    {
        return array_values(array_filter($this->invitations->all(), $this->isVisible(...)));
    }

    public function get(InvitationId $id): Invitation
    {
        $invitation = $this->invitations->get($id);
        if (!$this->isVisible($invitation)) {
            throw ResourceNotFound::of('Invitation');
        }

        return $invitation;
    }

    /** False when the address already belongs to a member or has a pending invitation. */
    public function canInvite(string $email): bool
    {
        $email = mb_strtolower(trim($email));
        $existing = $this->identity->accountIdByEmail($email);
        if ($existing instanceof UserId && $this->onboarding->isMember($existing)) {
            return false;
        }

        return !$this->invitations->findPendingForEmail($email, $this->clock->now()) instanceof Invitation;
    }

    public function create(NewInvitation $new): IssuedInvitation
    {
        return $this->transactions->run(function () use ($new): IssuedInvitation {
            $email = null === $new->email ? null : mb_strtolower(trim($new->email));
            if (InvitationChannel::Email === $new->channel && null === $email) {
                throw InvitationProblem::emailRequired();
            }
            $now = $this->clock->now();
            if (null !== $email) {
                $existing = $this->identity->accountIdByEmail($email);
                if ($existing instanceof UserId && $this->onboarding->isMember($existing)) {
                    throw RoleProblem::alreadyMember();
                }
                if ($this->invitations->findPendingForEmail($email, $now) instanceof Invitation) {
                    throw InvitationProblem::pendingForEmail();
                }
            }
            $this->assertUnits($new);
            if (!$this->scopes->coversUnits($this->grant(), $new->department, $new->team, $new->location)) {
                throw OrganisationProblem::outOfScope();
            }
            if (null !== $new->personnelNumber && $this->profiles->findByPersonnelNumber($new->personnelNumber) instanceof OrgProfile) {
                throw OrganisationProblem::personnelNumberTaken();
            }
            $this->onboarding->assertGrantable($new->roleIds, null !== $email);

            $principal = $this->session->principal();
            $invitation = new Invitation(
                InvitationId::fromUuid($this->ids->generate()),
                $this->tenantContext->tenantId(),
                $new->channel,
                $email,
                null === $new->firstName ? null : trim($new->firstName),
                $new->personnelNumber,
                $new->department,
                $new->team,
                $new->roleIds,
                $principal instanceof SessionPrincipal ? $principal->membershipId->uuid() : null,
                $now->modify(\sprintf('+%d days', $this->validity->days())),
                $now,
            );
            $invitation->presetLocation($new->location);
            $this->invitations->add($invitation);

            // E-mail links are issued when the queued mail is sent.
            $code = null;
            if (InvitationChannel::Email !== $new->channel) {
                $issued = InvitationSecrets::issue($invitation, true);
                $this->invitations->replaceTokens($invitation, ...$issued['rows']);
                $code = $issued['code'];
            }
            $this->audit->record(AuditAction::InvitationCreated, ['channel' => $new->channel->value, 'roleCount' => \count($new->roleIds)], 'Invitation', $invitation->id()->toString());

            return new IssuedInvitation($invitation, InvitationChannel::Code === $new->channel ? $code : null);
        });
    }

    /** A new link (e-mail: queued again) or a new code; the old secrets stop working. */
    public function resend(InvitationId $id): IssuedInvitation
    {
        return $this->transactions->run(function () use ($id): IssuedInvitation {
            $invitation = $this->get($id);
            $now = $this->clock->now();
            try {
                $invitation->renew($now->modify(\sprintf('+%d days', $this->validity->days())), $now);
            } catch (InvalidInvitationTransition) {
                throw InvitationProblem::closed();
            }

            $code = null;
            if (InvitationChannel::Email === $invitation->channel()) {
                $this->invitations->removeTokens($invitation);
            } else {
                $issued = InvitationSecrets::issue($invitation, true);
                $this->invitations->replaceTokens($invitation, ...$issued['rows']);
                $code = $issued['code'];
            }
            $this->audit->record(AuditAction::InvitationResent, ['channel' => $invitation->channel()->value], 'Invitation', $id->toString());

            return new IssuedInvitation($invitation, InvitationChannel::Code === $invitation->channel() ? $code : null);
        });
    }

    public function revoke(InvitationId $id): void
    {
        $this->transactions->run(function () use ($id): void {
            $invitation = $this->get($id);
            try {
                $invitation->revoke($this->clock->now());
            } catch (InvalidInvitationTransition) {
                throw InvitationProblem::closed();
            }
            $this->invitations->removeTokens($invitation);
            $this->audit->record(AuditAction::InvitationRevoked, ['channel' => $invitation->channel()->value], 'Invitation', $id->toString());
        });
    }

    /**
     * Fresh secrets for printing QR cards; previously printed cards of these
     * invitations stop working.
     *
     * @param list<InvitationId> $ids
     *
     * @return list<array{invitation: Invitation, token: string, code: string}>
     */
    public function cards(array $ids): array
    {
        if (\count($ids) > self::MAX_CARDS) {
            throw InvitationProblem::tooManyCards();
        }

        return $this->transactions->run(function () use ($ids): array {
            $now = $this->clock->now();
            $cards = [];
            foreach ($ids as $id) {
                $invitation = $this->get($id);
                if (InvitationChannel::Qr !== $invitation->channel() || !$invitation->isUsable($now)) {
                    throw InvitationProblem::closed();
                }
                $issued = InvitationSecrets::issue($invitation, true);
                $this->invitations->replaceTokens($invitation, ...$issued['rows']);
                $cards[] = ['invitation' => $invitation, 'token' => $issued['token'], 'code' => (string) $issued['code']];
            }
            $this->audit->record(AuditAction::InvitationCardsPrinted, ['count' => \count($cards)], 'Invitation', null);

            return $cards;
        });
    }

    private function grant(): PermissionGrant
    {
        return $this->permissions->grant(OrganisationPermissions::INVITATION_MANAGE);
    }

    private function isVisible(Invitation $invitation): bool
    {
        $grant = $this->grant();
        if ($grant->everywhere) {
            return true;
        }
        $principal = $this->session->principal();
        $inviter = $invitation->invitedBy();
        if ($principal instanceof SessionPrincipal && $inviter instanceof MembershipId && $inviter->equals($principal->membershipId)) {
            return true;
        }

        return $grant->any() && ($invitation->departmentId() instanceof DepartmentId || $invitation->teamId() instanceof TeamId || $invitation->locationId() instanceof LocationId) && $this->scopes->coversUnits($grant, $invitation->departmentId(), $invitation->teamId(), $invitation->locationId());
    }

    private function assertUnits(NewInvitation $new): void
    {
        try {
            if ($new->department instanceof DepartmentId) {
                $this->departments->get($new->department);
            }
            if ($new->team instanceof TeamId) {
                $this->teams->get($new->team);
            }
            if ($new->location instanceof LocationId) {
                $this->locations->get($new->location);
            }
        } catch (ResourceNotFound) {
            throw OrganisationProblem::unknownUnit();
        }
    }
}
