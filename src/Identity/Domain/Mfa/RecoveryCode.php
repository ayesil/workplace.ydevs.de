<?php

declare(strict_types=1);

namespace App\Identity\Domain\Mfa;

use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Privacy\PersonalData;
use App\Shared\Domain\Privacy\PersonalDataCategory;
use App\Shared\Domain\Tenancy\PlatformScoped;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * A single-use code for signing in without the authenticator app (S01-B20).
 * Only a keyed hash is stored (S01-S07).
 */
#[ORM\Entity]
#[ORM\Table(name: 'identity_recovery_code')]
#[ORM\UniqueConstraint(name: 'uniq_identity_recovery_code_hash', columns: ['code_hash'])]
#[ORM\Index(name: 'idx_identity_recovery_code_user', columns: ['user_id'])]
#[PlatformScoped(reason: 'Recovery codes belong to the account, like its MFA.')]
class RecoveryCode
{
    public const int COUNT = 10;

    #[ORM\Column(type: 'uuid')]
    private Uuid $userId;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $usedAt = null;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: 'uuid')]
        private Uuid $id,
        UserId $user,
        #[ORM\Column(length: 64)]
        #[PersonalData(category: PersonalDataCategory::Credentials, retention: 'until used, regenerated or MFA is disabled')]
        private string $codeHash,
        #[ORM\Column]
        private DateTimeImmutable $createdAt,
    ) {
        $this->userId = $user->uuid();
    }

    /** Ten characters from the Base32 alphabet (50 bits), shown as `abcde-fghij`. */
    public static function generate(): string
    {
        $raw = strtolower(substr(Base32::encode(random_bytes(7)), 0, 10));

        return substr($raw, 0, 5).'-'.substr($raw, 5);
    }

    /** Ignores case, spaces and hyphens, as people type codes in many ways. */
    public static function normalise(string $code): string
    {
        return strtolower(str_replace([' ', '-'], '', trim($code)));
    }

    public function userId(): UserId
    {
        return UserId::fromUuid($this->userId);
    }

    public function isUsed(): bool
    {
        return $this->usedAt instanceof DateTimeImmutable;
    }

    public function use(DateTimeImmutable $now): void
    {
        $this->usedAt ??= $now;
    }
}
