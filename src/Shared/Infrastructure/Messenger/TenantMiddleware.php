<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Messenger;

use App\Shared\Application\Message\TenantScopedMessage;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Domain\Exception\InvalidIdentifier;
use App\Shared\Domain\Tenancy\TenantId;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Stamp\StampInterface;

/**
 * Carries the tenant of a TenantScopedMessage from the dispatcher to the
 * handler (S01-B05). A received message without a valid stamp is rejected to
 * the failed transport instead of running without tenant isolation.
 */
final readonly class TenantMiddleware implements MiddlewareInterface
{
    public function __construct(
        private TenantContext $context,
        private LoggerInterface $logger,
    ) {
    }

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $message = $envelope->getMessage();
        if (!$message instanceof TenantScopedMessage) {
            return $stack->next()->handle($envelope, $stack);
        }

        $stamp = $envelope->last(TenantStamp::class);
        $received = $envelope->last(ReceivedStamp::class) instanceof StampInterface;

        if (!$stamp instanceof StampInterface) {
            if ($received) {
                $this->reject($message, 'missing tenant stamp');
            }
            $stamp = new TenantStamp($this->context->tenantId()->toString());
            $envelope = $envelope->with($stamp);
        }

        try {
            $tenant = TenantId::fromString($stamp->tenantId);
        } catch (InvalidIdentifier) {
            $this->reject($message, 'invalid tenant stamp');
        }

        return $this->context->runAsTenant($tenant, static fn (): Envelope => $stack->next()->handle($envelope, $stack));
    }

    private function reject(object $message, string $reason): never
    {
        $this->logger->error('Tenant-scoped message rejected: {reason}.', ['reason' => $reason, 'message_class' => $message::class]);

        throw new UnrecoverableMessageHandlingException(\sprintf('Tenant-scoped message rejected: %s.', $reason));
    }
}
