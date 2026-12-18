<?php

declare(strict_types=1);

namespace App\Organisation\Application\Invitation;

use App\Organisation\Domain\Invitation\Invitation;
use App\Organisation\Domain\Invitation\InvitationToken;
use App\Shared\Domain\Tenancy\TenantId;
use SensitiveParameter;

/**
 * Invitation secrets (S03-S04): a 256-bit link token for URLs and QR codes,
 * and a 6-character code for typing (30 letters and digits without 0/O/1/I/L
 * look-alikes, about 7·10⁸ values, guarded by the per-IP rate limit and the
 * 14-day expiry). Only SHA-256 hashes are stored; the code hash includes the
 * tenant because codes are short.
 */
final class InvitationSecrets
{
    public const string CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ2345679';

    public const int CODE_LENGTH = 6;

    public static function newToken(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    public static function newCode(): string
    {
        $code = '';
        for ($i = 0; $i < self::CODE_LENGTH; ++$i) {
            $code .= self::CODE_ALPHABET[random_int(0, \strlen(self::CODE_ALPHABET) - 1)];
        }

        return $code;
    }

    public static function tokenHash(#[SensitiveParameter] string $token): string
    {
        return hash('sha256', 'link:'.$token);
    }

    public static function codeHash(TenantId $tenant, #[SensitiveParameter] string $code): string
    {
        return hash('sha256', 'code:'.$tenant->toString().':'.self::normaliseCode($code));
    }

    /** Lower case, spaces and dashes are accepted, as people type them from a card. */
    public static function normaliseCode(#[SensitiveParameter] string $code): string
    {
        return strtoupper(str_replace([' ', '-'], '', $code));
    }

    /**
     * New secrets for $invitation: the link token always, the code for cards
     * and one-time codes.
     *
     * @return array{token: string, code: ?string, rows: list<InvitationToken>}
     */
    public static function issue(Invitation $invitation, bool $withCode): array
    {
        $token = self::newToken();
        $rows = [new InvitationToken(self::tokenHash($token), $invitation->tenantId(), $invitation->id(), InvitationToken::KIND_LINK)];
        $code = null;
        if ($withCode) {
            $code = self::newCode();
            $rows[] = new InvitationToken(self::codeHash($invitation->tenantId(), $code), $invitation->tenantId(), $invitation->id(), InvitationToken::KIND_CODE);
        }

        return ['token' => $token, 'code' => $code, 'rows' => $rows];
    }
}
