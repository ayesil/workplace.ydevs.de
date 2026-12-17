<?php

declare(strict_types=1);

namespace App\Identity\Domain\Password;

use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Privacy\PersonalData;
use App\Shared\Domain\Privacy\PersonalDataCategory;
use App\Shared\Domain\Tenancy\PlatformScoped;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use SensitiveParameter;
use Symfony\Component\Uid\Uuid;

/**
 * A single-use reset link (S01-B17). Only the SHA-256 hash of the token is
 * stored, so a database dump contains no usable link (S01-S07).
 */
#[ORM\Entity]
#[ORM\Table(name: 'identity_password_reset_token')]
#[ORM\UniqueConstraint(name: 'uniq_identity_password_reset_token_hash', columns: ['token_hash'])]
#[ORM\Index(name: 'idx_identity_password_reset_token_user', columns: ['user_id'])]
#[PlatformScoped(reason: 'Accounts are platform-scoped; a reset applies to every tenant of the account.')]
class PasswordResetToken
{
    public const int LIFETIME_MINUTES = 30;

    #[ORM\Column(type: 'uuid')]
    private Uuid $userId;

    #[ORM\Column]
    private DateTimeImmutable $expiresAt;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $usedAt = null;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: 'uuid')]
        private Uuid $id,
        UserId $user,
        #[ORM\Column(length: 64)]
        #[PersonalData(category: PersonalDataCategory::Credentials, retention: '30 minutes, cleaned daily')]
        private string $tokenHash,
        #[ORM\Column]
        private DateTimeImmutable $createdAt,
    ) {
        $this->userId = $user->uuid();
        $this->expiresAt = $createdAt->modify(\sprintf('+%d minutes', self::LIFETIME_MINUTES));
    }

    public static function hash(#[SensitiveParameter] string $token): string
    {
        return hash('sha256', $token);
    }

    public function userId(): UserId
    {
        return UserId::fromUuid($this->userId);
    }

    public function expiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function isUsable(DateTimeImmutable $now): bool
    {
        return !$this->usedAt instanceof DateTimeImmutable && $now < $this->expiresAt;
    }

    /** Marks the token as used; also used to cancel older links. */
    public function consume(DateTimeImmutable $now): void
    {
        $this->usedAt ??= $now;
    }
}
