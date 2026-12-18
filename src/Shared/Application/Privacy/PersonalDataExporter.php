<?php

declare(strict_types=1);

namespace App\Shared\Application\Privacy;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Exports what a module stores about a person (Art. 15/20 GDPR, S03-B18).
 * `PrivacyContractTest` fails when a `#[PersonalData]` entity has no exporter.
 */
#[AutoconfigureTag]
interface PersonalDataExporter
{
    /** File name in the export ZIP, for example `organisation`. */
    public function section(): string;

    /**
     * @return list<class-string> entities whose personal data this exporter includes
     */
    public function covers(): array;

    /**
     * @return array<string, mixed> JSON-serialisable; never secrets or hashes
     */
    public function export(DataSubject $subject): array;
}
