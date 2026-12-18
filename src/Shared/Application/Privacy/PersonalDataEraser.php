<?php

declare(strict_types=1);

namespace App\Shared\Application\Privacy;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Erases or anonymises what a module stores about a person (Art. 17 GDPR,
 * S03-B16, S03-B19). Content stays; links to the person are removed.
 * `PrivacyContractTest` fails when a `#[PersonalData]` entity has no eraser.
 */
#[AutoconfigureTag]
interface PersonalDataEraser
{
    /** Name in the erasure report. */
    public function section(): string;

    /**
     * Erasers run in ascending order; the account is deleted last.
     */
    public function order(): int;

    /**
     * @return list<class-string>
     */
    public function covers(): array;

    /**
     * Runs inside the subject's tenant and a transaction; must be idempotent.
     *
     * @return int rows erased or anonymised
     */
    public function erase(DataSubject $subject): int;
}
