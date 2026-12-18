<?php

declare(strict_types=1);

namespace App\Organisation\Application\Invitation;

use App\Identity\Application\Api\IdentityFacade;
use App\Identity\Application\Api\SecurityPolicyProvider;
use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Invitation\Invitation;
use App\Organisation\Domain\Invitation\InvitationRepository;
use App\Organisation\Domain\Invitation\InvitationToken;
use App\Organisation\Domain\Location\LocationId;
use App\Organisation\Domain\Profile\OrgProfile;
use App\Organisation\Domain\Profile\OrgProfileRepository;
use App\Organisation\Domain\Profile\ProfileData;
use App\Organisation\Domain\Team\TeamId;
use App\Organisation\Domain\Team\TeamMember;
use App\Organisation\Domain\Team\TeamRepository;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditActor;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Tenancy\TenantId;
use App\Tenant\Application\Api\MemberOnboarding;
use App\Tenant\Application\Api\TenantDirectory;
use App\Tenant\Application\Invitation\InvitationPreview;
use App\Tenant\Application\Invitation\InvitationRejected;
use App\Tenant\Application\Invitation\Invitations;
use Psr\Clock\ClockInterface;
use SensitiveParameter;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * The public side of invitations (S03-B08), behind the Step 02 contract.
 * Unknown, used, revoked and expired secrets all answer null or false.
 */
#[AsAlias(Invitations::class)]
final readonly class AcceptInvitations implements Invitations
{
    public function __construct(
        private InvitationRepository $invitations,
        private OrgProfileRepository $profiles,
        private TeamRepository $teams,
        private TenantDirectory $tenants,
        private MemberOnboarding $onboarding,
        private IdentityFacade $identity,
        private SecurityPolicyProvider $policies,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private IdGenerator $ids,
        private ClockInterface $clock,
        private AuditLog $audit,
    ) {
    }

    public function preview(#[SensitiveParameter] string $token): ?InvitationPreview
    {
        $found = $this->invitations->findToken(InvitationSecrets::tokenHash($token));
        if (!$found instanceof InvitationToken || InvitationToken::KIND_LINK !== $found->kind()) {
            return null;
        }

        return $this->tenantContext->runAsTenant($found->tenantId(), function () use ($found): ?InvitationPreview {
            $invitation = $this->usable($found);
            $slug = $this->tenants->slug($found->tenantId());
            if (!$invitation instanceof Invitation || null === $slug) {
                return null;
            }

            return new InvitationPreview($slug, $this->tenants->name($found->tenantId()) ?? '', $this->inviterName($invitation), $invitation->email(), $invitation->personnelNumber());
        });
    }

    public function tokenForCode(string $tenantSlug, #[SensitiveParameter] string $code): ?string
    {
        $tenant = $this->tenants->activeTenantId($tenantSlug);
        if (!$tenant instanceof TenantId) {
            return null;
        }
        $found = $this->invitations->findToken(InvitationSecrets::codeHash($tenant, $code));
        if (!$found instanceof InvitationToken || InvitationToken::KIND_CODE !== $found->kind() || !$found->tenantId()->equals($tenant)) {
            return null;
        }

        return $this->tenantContext->runAsTenant($tenant, fn (): ?string => $this->transactions->run(function () use ($found, $tenant): ?string {
            $invitation = $this->usable($found);
            if (!$invitation instanceof Invitation) {
                return null;
            }
            // A new link token next to the existing code: the card keeps working until it is used.
            $token = InvitationSecrets::newToken();
            $this->invitations->replaceLinkToken($invitation, new InvitationToken(InvitationSecrets::tokenHash($token), $tenant, $invitation->id(), InvitationToken::KIND_LINK));

            return $token;
        }));
    }

    public function accept(#[SensitiveParameter] string $token, string $displayName, #[SensitiveParameter] string $password): bool
    {
        $found = $this->invitations->findToken(InvitationSecrets::tokenHash($token));
        if (!$found instanceof InvitationToken || InvitationToken::KIND_LINK !== $found->kind()) {
            return false;
        }

        return $this->tenantContext->runAsTenant($found->tenantId(), fn (): bool => $this->transactions->run(function () use ($found, $displayName, $password): bool {
            $invitation = $this->usable($found);
            if (!$invitation instanceof Invitation) {
                return false;
            }

            $user = $this->account($invitation, $displayName, $password);
            $membership = $this->onboarding->join($user, $invitation->roleIds());
            $this->applyPresets($invitation, $membership);

            $invitation->accept($membership, $this->clock->now());
            $this->invitations->removeTokens($invitation);
            $this->audit->record(AuditAction::InvitationAccepted, ['channel' => $invitation->channel()->value], 'Invitation', $invitation->id()->toString(), actor: AuditActor::member($user, $membership));

            return true;
        }));
    }

    private function usable(InvitationToken $token): ?Invitation
    {
        try {
            $invitation = $this->invitations->get($token->invitationId());
        } catch (ResourceNotFound) {
            return null;
        }

        return $invitation->isUsable($this->clock->now()) ? $invitation : null;
    }

    /**
     * An e-mail invitation for an address with an account links that account:
     * the person proves it with the existing password (no takeover through an
     * invitation). Otherwise a new account is created.
     */
    private function account(Invitation $invitation, string $displayName, #[SensitiveParameter] string $password): UserId
    {
        $email = $invitation->email();
        $existing = null === $email ? null : $this->identity->accountIdByEmail($email);
        if ($existing instanceof UserId) {
            if (!$this->identity->hasPassword($existing)) {
                $this->assertPassword($password);
                $this->identity->setInitialPassword($existing, $password);

                return $existing;
            }
            if (!$this->identity->verifyPassword($existing, $password)) {
                throw new InvitationRejected(['password' => 'validation.password.existing_account']);
            }

            return $existing;
        }

        $this->assertPassword($password);

        return $this->identity->createAccount($email, $displayName, 'de-DE', $password);
    }

    private function assertPassword(#[SensitiveParameter] string $password): void
    {
        $violation = $this->identity->passwordViolation($password, $this->policies->forTenant($this->tenantContext->tenantId())->breachedPasswordCheck);
        if (null !== $violation) {
            throw new InvitationRejected(['password' => $violation]);
        }
    }

    private function applyPresets(Invitation $invitation, MembershipId $membership): void
    {
        $now = $this->clock->now();
        $personnelNumber = $invitation->personnelNumber();
        if (null !== $personnelNumber && $this->profiles->findByPersonnelNumber($personnelNumber) instanceof OrgProfile) {
            // Given to someone else after the invitation was created: the admin sets a new one.
            $personnelNumber = null;
        }
        if ($invitation->departmentId() instanceof DepartmentId || $invitation->locationId() instanceof LocationId || null !== $personnelNumber) {
            $profile = new OrgProfile($this->ids->generate(), $this->tenantContext->tenantId(), $membership, $now);
            $profile->change(new ProfileData(department: $invitation->departmentId(), location: $invitation->locationId(), personnelNumber: $personnelNumber), $now);
            $this->profiles->add($profile);
        }
        $team = $invitation->teamId();
        if ($team instanceof TeamId) {
            try {
                $this->teams->get($team);
                $this->teams->addMember(new TeamMember($this->ids->generate(), $this->tenantContext->tenantId(), $team, $membership, $now));
            } catch (ResourceNotFound) {
                // The team was deleted after the invitation was created.
            }
        }
    }

    private function inviterName(Invitation $invitation): string
    {
        $inviter = $invitation->invitedBy();
        $user = $inviter instanceof MembershipId ? $this->tenants->activeUserOf($inviter) : null;

        return ($user instanceof UserId ? $this->identity->accountSummary($user)?->displayName : null) ?? ($this->tenants->name($invitation->tenantId()) ?? '');
    }
}
