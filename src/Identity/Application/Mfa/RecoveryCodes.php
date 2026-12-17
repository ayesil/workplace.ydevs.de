<?php

declare(strict_types=1);

namespace App\Identity\Application\Mfa;

use App\Identity\Domain\Mfa\RecoveryCode;
use App\Identity\Domain\Mfa\RecoveryCodeRepository;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Id\UserId;
use DateTimeImmutable;
use SensitiveParameter;

/** Issues and redeems recovery codes. The caller must run inside a transaction. */
final readonly class RecoveryCodes
{
    public function __construct(
        private RecoveryCodeRepository $codes,
        private MfaCrypto $crypto,
        private IdGenerator $ids,
    ) {
    }

    /**
     * Replaces all codes of $user. The plain codes are returned once and never stored.
     *
     * @return list<string>
     */
    public function issue(UserId $user, DateTimeImmutable $now): array
    {
        $this->codes->removeAllForUser($user);
        $plain = [];
        for ($i = 0; $i < RecoveryCode::COUNT; ++$i) {
            $code = RecoveryCode::generate();
            $plain[] = $code;
            $this->codes->add(new RecoveryCode($this->ids->generate(), $user, $this->crypto->hashRecoveryCode(RecoveryCode::normalise($code)), $now));
        }

        return $plain;
    }

    public function redeem(UserId $user, #[SensitiveParameter] string $code, DateTimeImmutable $now): bool
    {
        $normalised = RecoveryCode::normalise($code);
        if (1 !== preg_match('/^[a-z2-7]{10}$/', $normalised)) {
            return false;
        }

        foreach ($this->crypto->recoveryCodeHashCandidates($normalised) as $hash) {
            $stored = $this->codes->findByHash($hash);
            if ($stored instanceof RecoveryCode && !$stored->isUsed() && $stored->userId()->equals($user)) {
                $stored->use($now);

                return true;
            }
        }

        return false;
    }

    public function removeAll(UserId $user): void
    {
        $this->codes->removeAllForUser($user);
    }

    public function remaining(UserId $user): int
    {
        return $this->codes->countUnused($user);
    }
}
