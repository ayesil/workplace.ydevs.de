<?php

declare(strict_types=1);

namespace App\Platform\Application;

use App\Identity\Application\Api\PlatformOperators;
use App\Platform\Domain\BreakGlassGrant;
use App\Platform\Domain\BreakGlassGrantRepository;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditActor;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Id\IdGenerator;
use App\Tenant\Application\Api\TenantDirectory;
use InvalidArgumentException;
use Psr\Clock\ClockInterface;
use SensitiveParameter;
use Symfony\Component\Uid\Uuid;

/**
 * Break-glass (S01-B34, decision 2026-12-16): only the platform operator
 * with a fresh TOTP code, a reason and a ticket; read-only; at most
 * 60 minutes; written to the platform chain and the tenant chain; the tenant
 * owners get an e-mail.
 */
final readonly class BreakGlass
{
    public function __construct(
        private PlatformOperators $operators,
        private TenantDirectory $tenants,
        private BreakGlassGrantRepository $grants,
        private BreakGlassNotifier $notifier,
        private AuditLog $audit,
        private TransactionRunner $transactions,
        private IdGenerator $ids,
        private ClockInterface $clock,
    ) {
    }

    /**
     * Returns the grant and its entry token (shown once).
     *
     * @return array{BreakGlassGrant, string}
     *
     * @throws InvalidArgumentException
     */
    public function start(string $tenant, string $operatorEmail, #[SensitiveParameter] string $totpCode, string $reason, string $ticket, int $minutes): array
    {
        // Checked first, so a typo does not use up the operator's TOTP code.
        BreakGlassGrant::assertValid($reason, $ticket, $minutes);
        $tenantId = $this->tenants->activeTenantId($tenant) ?? throw new InvalidArgumentException('Unknown or suspended tenant.');
        $operator = $this->operators->authenticate($operatorEmail, $totpCode) ?? throw new InvalidArgumentException('Not a platform operator, no MFA, or the code is wrong.');

        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $grant = $this->transactions->run(function () use ($tenantId, $operator, $reason, $ticket, $minutes, $token): BreakGlassGrant {
            $grant = new BreakGlassGrant($this->ids->generate(), $tenantId, $operator, $reason, $ticket, $minutes, BreakGlassGrant::hashToken($token), $this->clock->now());
            $this->grants->add($grant);
            $metadata = ['grantId' => $grant->id()->toRfc4122(), 'reason' => $grant->reason(), 'ticket' => $grant->ticket(), 'minutes' => $grant->minutes()];
            $actor = AuditActor::platformOperator($operator);
            $this->audit->record(AuditAction::BreakGlassStarted, $metadata, 'Tenant', $tenantId->toString(), AuditLog::PLATFORM, $actor);
            $this->audit->record(AuditAction::BreakGlassStarted, $metadata, 'Tenant', $tenantId->toString(), $tenantId, $actor);

            $this->notifier->started($grant);

            return $grant;
        });

        return [$grant, $token];
    }

    /**
     * Ends a grant early (`ended`) or after its time (`expired`). Returns
     * false when it had ended before.
     */
    public function end(Uuid $grantId, string $reason): bool
    {
        return $this->transactions->run(function () use ($grantId, $reason): bool {
            $grant = $this->grants->find($grantId);
            if (!$grant instanceof BreakGlassGrant || !$grant->end($reason, $this->clock->now())) {
                return false;
            }

            $this->recordEnd($grant, $reason);

            return true;
        });
    }

    public function endExpired(): int
    {
        return $this->transactions->run(function (): int {
            $count = 0;
            foreach ($this->grants->expiredOpen($this->clock->now()) as $grant) {
                if ($grant->end('expired', $this->clock->now())) {
                    $this->recordEnd($grant, 'expired');
                    ++$count;
                }
            }

            return $count;
        });
    }

    private function recordEnd(BreakGlassGrant $grant, string $reason): void
    {
        $metadata = ['grantId' => $grant->id()->toRfc4122(), 'endReason' => $reason];
        $actor = AuditActor::platformOperator($grant->operatorId());
        $this->audit->record(AuditAction::BreakGlassEnded, $metadata, 'Tenant', $grant->tenantId()->toString(), AuditLog::PLATFORM, $actor);
        $this->audit->record(AuditAction::BreakGlassEnded, $metadata, 'Tenant', $grant->tenantId()->toString(), $grant->tenantId(), $actor);
    }
}
