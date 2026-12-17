<?php

declare(strict_types=1);

namespace App\Identity\UI\Cli;

use App\Identity\Application\Mfa\MfaCrypto;
use App\Identity\Domain\Mfa\MfaTotpRepository;
use App\Shared\Application\Transaction\TransactionRunner;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Step 2 of the MFA key rotation (runbook): after the new key is
 * `MFA_ENCRYPTION_KEY` and the old one `MFA_ENCRYPTION_KEY_PREVIOUS`, this
 * re-encrypts every TOTP secret with the new key. Idempotent.
 */
#[AsCommand(name: 'app:mfa:reencrypt', description: 'Re-encrypt every TOTP secret with the current MFA key.')]
final readonly class ReencryptMfaSecretsCommand
{
    public function __construct(
        private MfaTotpRepository $totps,
        private MfaCrypto $crypto,
        private TransactionRunner $transactions,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $changed = $this->transactions->run(function (): int {
            $count = 0;
            foreach ($this->totps->all() as $totp) {
                if ($this->crypto->isCurrent($totp->encryptedSecret())) {
                    continue;
                }

                $secret = $this->crypto->decryptSecret($totp->encryptedSecret(), $totp->userId());
                $totp->replaceEncryptedSecret($this->crypto->encryptSecret($secret, $totp->userId()));
                ++$count;
            }

            return $count;
        });

        $io->success(\sprintf('%d TOTP secret(s) re-encrypted with the current key.', $changed));

        return Command::SUCCESS;
    }
}
