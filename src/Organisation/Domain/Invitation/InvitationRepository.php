<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Invitation;

use App\Shared\Domain\Exception\ResourceNotFound;
use DateTimeImmutable;

interface InvitationRepository
{
    public function add(Invitation $invitation): void;

    /**
     * @throws ResourceNotFound
     */
    public function get(InvitationId $id): Invitation;

    /**
     * @return list<Invitation> newest first
     */
    public function all(): array;

    /** A pending invitation for this e-mail address in the current tenant. */
    public function findPendingForEmail(string $email, DateTimeImmutable $now): ?Invitation;

    public function findToken(string $hash): ?InvitationToken;

    /** Removes the tokens of $invitation, then stores the new ones. */
    public function replaceTokens(Invitation $invitation, InvitationToken ...$tokens): void;

    public function removeTokens(Invitation $invitation): void;

    /** Replaces only the link token and keeps the code of a card. */
    public function replaceLinkToken(Invitation $invitation, InvitationToken $token): void;

    /**
     * Platform task: queued e-mail invitations of all tenants, oldest first.
     *
     * @return list<Invitation>
     */
    public function queuedMail(int $limit): array;

    /** Platform task: e-mail invitations sent since $since, across tenants. */
    public function countMailSentSince(DateTimeImmutable $since): int;

    /**
     * Platform task: pending invitations past their expiry.
     *
     * @return list<Invitation>
     */
    public function expiredPending(DateTimeImmutable $now, int $limit): array;

    /**
     * Platform task: closed invitations that still hold personal data.
     *
     * @return list<Invitation>
     */
    public function closedBefore(DateTimeImmutable $before, int $limit): array;

    /** E-mails of the current tenant still waiting in the queue ("wird versendet"). */
    public function queuedMailCount(): int;
}
