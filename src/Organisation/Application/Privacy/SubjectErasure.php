<?php

declare(strict_types=1);

namespace App\Organisation\Application\Privacy;

use App\Identity\Application\Api\AccountSummary;
use App\Identity\Application\Api\CurrentSession;
use App\Identity\Application\Api\IdentityFacade;
use App\Identity\Application\Api\SessionPrincipal;
use App\Organisation\Domain\Privacy\ErasureReport;
use App\Organisation\Domain\Privacy\ErasureReportRepository;
use App\Organisation\Domain\Privacy\ErasureTrigger;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Privacy\DataSubject;
use App\Shared\Application\Privacy\PersonalDataHandlers;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Id\MembershipId;
use App\Tenant\Application\Api\TenantDirectory;
use Psr\Clock\ClockInterface;
use SensitiveParameter;

/**
 * Erases one person's data in the current tenant by running every module's
 * eraser in one transaction (S03-B16, S03-B19, US-ORG-007).
 */
final readonly class SubjectErasure
{
    public function __construct(
        private PersonalDataHandlers $handlers,
        private ErasureReportRepository $reports,
        private TenantDirectory $directory,
        private IdentityFacade $identity,
        private CurrentSession $session,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private IdGenerator $ids,
        private ClockInterface $clock,
        private AuditLog $audit,
    ) {
    }

    /**
     * An Art. 17 request: needs re-authentication, a deactivated membership
     * and the person's name typed as confirmation.
     */
    public function request(MembershipId $membership, #[SensitiveParameter] string $confirmation, string $reason): ErasureReport
    {
        $principal = $this->session->principal();
        if (!$principal instanceof SessionPrincipal) {
            throw ResourceNotFound::of('Membership');
        }
        $this->identity->requireReauthentication($principal);
        if ($principal->membershipId->equals($membership)) {
            throw PrivacyProblem::ownMembership();
        }

        $subject = $this->directory->subjectOf($membership) ?? throw ResourceNotFound::of('Membership');
        if ('suspended' !== $subject['status']) {
            throw PrivacyProblem::needsDeactivation();
        }
        $account = $this->identity->accountSummary($subject['user']);
        if (!$account instanceof AccountSummary || trim($confirmation) !== $account->displayName) {
            throw PrivacyProblem::confirmationMismatch();
        }

        return $this->erase($membership, ErasureTrigger::Request, $reason, $principal->membershipId);
    }

    /** Runs the erasers; used by the request above and the anonymisation job. */
    public function erase(MembershipId $membership, ErasureTrigger $trigger, string $reason, ?MembershipId $requestedBy = null): ErasureReport
    {
        return $this->transactions->run(function () use ($membership, $trigger, $reason, $requestedBy): ErasureReport {
            $subject = $this->subject($membership);
            $counts = [];
            foreach ($this->handlers->erasers() as $eraser) {
                $counts[$eraser->section()] = ($counts[$eraser->section()] ?? 0) + $eraser->erase($subject);
            }

            $report = new ErasureReport($this->ids->generate(), $this->tenantContext->tenantId(), $membership->uuid(), $requestedBy?->uuid(), $trigger, mb_substr(trim($reason), 0, 500), $counts, $this->clock->now());
            $this->reports->add($report);
            $this->audit->record(AuditAction::ErasureExecuted, ['trigger' => $trigger->value, 'rows' => array_sum($counts)], 'Membership', $membership->toString());

            return $report;
        });
    }

    public function subject(MembershipId $membership): DataSubject
    {
        $subject = $this->directory->subjectOf($membership) ?? throw ResourceNotFound::of('Membership');

        return new DataSubject(
            $this->tenantContext->tenantId(),
            $membership,
            $subject['user'],
            $this->identity->accountSummary($subject['user'])?->email,
            0 === $subject['otherMemberships'],
        );
    }
}
