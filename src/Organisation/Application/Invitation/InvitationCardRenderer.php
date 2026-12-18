<?php

declare(strict_types=1);

namespace App\Organisation\Application\Invitation;

use DateTimeImmutable;

interface InvitationCardRenderer
{
    /**
     * A4 PDF with eight cut-out cards per page.
     *
     * @param list<array{firstName: ?string, token: string, code: string, expiresAt: DateTimeImmutable}> $cards
     */
    public function render(string $tenantName, string $tenantSlug, array $cards, string $locale): string;
}
