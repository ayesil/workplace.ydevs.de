<?php

declare(strict_types=1);

namespace App\Organisation\Application\Invitation;

use App\Identity\Application\Api\IdentityFacade;
use App\Organisation\Domain\Invitation\Invitation;
use App\Organisation\Domain\Invitation\InvitationRepository;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Tenant\Application\Api\TenantDirectory;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

/**
 * Sends queued invitation e-mails within the hourly SMTP budget (S03-O03,
 * ADR-0002): at most `INVITATION_MAILS_PER_HOUR` per hour across all tenants,
 * at most 20 per tick so a tick stays far below the 45-second cron limit.
 * The link token is created at send time, so no plain token waits in the
 * database.
 */
#[AsPeriodicTask(frequency: '1 minute', schedule: 'default')]
final readonly class SendInvitationMailsTask
{
    public const int PER_TICK = 20;

    public function __construct(
        private InvitationRepository $invitations,
        private InvitationMailer $mailer,
        private InvitationQueueProbe $probe,
        private TenantDirectory $tenants,
        private IdentityFacade $identity,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private ClockInterface $clock,
        #[Autowire(env: 'default::int:INVITATION_MAILS_PER_HOUR')]
        private ?int $perHour = null,
    ) {
    }

    public function __invoke(): int
    {
        if (!$this->probe->hasQueuedMail()) {
            return 0;
        }

        $now = $this->clock->now();
        $batch = $this->tenantContext->runAsPlatform('Invitation e-mails: pick the next queued messages within the hourly budget', function () use ($now): array {
            $left = max(0, ($this->perHour ?? 100) - $this->invitations->countMailSentSince($now->modify('-1 hour')));

            return array_map(static fn (Invitation $invitation): array => [$invitation->tenantId(), $invitation->id()], $this->invitations->queuedMail(min(self::PER_TICK, $left)));
        });

        $sent = 0;
        foreach ($batch as [$tenant, $id]) {
            $sent += $this->tenantContext->runAsTenant($tenant, fn (): int => $this->transactions->run(function () use ($id): int {
                $invitation = $this->invitations->get($id);
                $email = $invitation->email();
                $now = $this->clock->now();
                if (null === $email || !$invitation->isUsable($now)) {
                    return 0;
                }

                $issued = InvitationSecrets::issue($invitation, false);
                $this->invitations->replaceTokens($invitation, ...$issued['rows']);
                $invitation->markMailSent($now);
                $inviter = $invitation->invitedBy();
                $user = $inviter instanceof MembershipId ? $this->tenants->activeUserOf($inviter) : null;
                $tenantName = $this->tenants->name($invitation->tenantId()) ?? '';
                $this->mailer->send($email, $invitation->firstName(), $tenantName, ($user instanceof UserId ? $this->identity->accountSummary($user)?->displayName : null) ?? $tenantName, $issued['token'], max(1, (int) ceil(($invitation->expiresAt()->getTimestamp() - $now->getTimestamp()) / 86400)), 'de');

                return 1;
            }));
        }

        return $sent;
    }
}
