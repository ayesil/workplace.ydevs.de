<?php

declare(strict_types=1);

namespace App\Organisation\Application\People;

use App\Identity\Application\Api\IdentityFacade;
use App\Identity\Application\Api\LoginThrottle;
use App\Organisation\Application\Invitation\InvitationValidity;
use App\Organisation\Application\Structure\OrganisationProblem;
use App\Organisation\Domain\Profile\OrgProfileRepository;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Tenant\Application\Api\TenantDirectory;
use DateTimeImmutable;
use Psr\Clock\ClockInterface;

/**
 * Admin or HR sets a start password for a person without e-mail address
 * (S03-B09, S03-P05): it unlocks the account, works once until the expiry
 * and must be changed at the next sign-in.
 */
final readonly class IssueStartPassword
{
    public function __construct(
        private IdentityFacade $identity,
        private LoginThrottle $throttle,
        private TenantDirectory $tenants,
        private OrgProfileRepository $profiles,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private InvitationValidity $validity,
        private ClockInterface $clock,
        private AuditLog $audit,
    ) {
    }

    /**
     * @return array{password: string, expiresAt: DateTimeImmutable}
     */
    public function __invoke(MembershipId $membership): array
    {
        return $this->transactions->run(function () use ($membership): array {
            $user = $this->tenants->activeUserOf($membership);
            if (!$user instanceof UserId) {
                throw ResourceNotFound::of('Membership');
            }
            $expiresAt = $this->clock->now()->modify(\sprintf('+%d days', $this->validity->days()));
            $password = $this->identity->issueStartPassword($user, $expiresAt);
            if (null === $password) {
                throw OrganisationProblem::startPasswordForEmailAccount();
            }

            $personnelNumber = $this->profiles->forMembership($membership)?->personnelNumber();
            $slug = $this->tenants->slug($this->tenantContext->tenantId());
            if (null !== $personnelNumber && null !== $slug) {
                $this->throttle->reset($personnelNumber, $slug);
            }
            $this->audit->record(AuditAction::StartPasswordIssued, [], 'Membership', $membership->toString());

            return ['password' => $password, 'expiresAt' => $expiresAt];
        });
    }
}
