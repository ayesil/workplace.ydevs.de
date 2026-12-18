<?php

declare(strict_types=1);

namespace App\Tenant\Application\Api;

use App\Identity\Application\Api\CurrentSession;
use App\Identity\Application\Api\SessionPrincipal;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Id\MembershipId;
use App\Tenant\Application\Roles\RoleProblem;
use App\Tenant\Application\TenantPermissions;
use App\Tenant\Domain\InvalidMembershipTransition;
use App\Tenant\Domain\MembershipRepository;
use App\Tenant\Domain\MembershipStatus;
use App\Tenant\Domain\Role\RoleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Deactivate and reactivate members (S03-B15). A deactivated member keeps
 * history and content; the session check ends open sessions on the next
 * request because the membership is no longer active.
 */
final readonly class MemberLifecycle
{
    public function __construct(
        private MembershipRepository $memberships,
        private RoleRepository $roles,
        private CurrentSession $session,
        private TransactionRunner $transactions,
        private EntityManagerInterface $entityManager,
        private ClockInterface $clock,
        private AuditLog $audit,
    ) {
    }

    /**
     * @throws RoleProblem
     */
    public function deactivate(MembershipId $id): void
    {
        $principal = $this->session->principal();
        if ($principal instanceof SessionPrincipal && $principal->membershipId->equals($id)) {
            throw RoleProblem::cannotDeactivateSelf();
        }

        $this->transactions->run(function () use ($id): void {
            $membership = $this->memberships->get($id);
            if (MembershipStatus::Suspended === $membership->status()) {
                return;
            }
            try {
                $membership->suspend($this->clock->now());
            } catch (InvalidMembershipTransition) {
                throw RoleProblem::membershipClosed();
            }
            $this->entityManager->flush();
            if ($this->roles->countActiveMembershipsWith(TenantPermissions::ROLE_MANAGE) < 1) {
                throw RoleProblem::lastRoleManager();
            }
            $this->audit->record(AuditAction::MembershipDeactivated, [], 'Membership', $id->toString());
        });
    }

    public function reactivate(MembershipId $id): void
    {
        $this->transactions->run(function () use ($id): void {
            $membership = $this->memberships->get($id);
            if (MembershipStatus::Active === $membership->status()) {
                return;
            }
            try {
                $membership->activate($this->clock->now());
            } catch (InvalidMembershipTransition) {
                throw RoleProblem::membershipClosed();
            }
            $this->audit->record(AuditAction::MembershipReactivated, [], 'Membership', $id->toString());
        });
    }
}
