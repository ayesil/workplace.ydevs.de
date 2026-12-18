<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared\Privacy;

use App\Shared\Application\Privacy\PersonalDataHandlers;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Every entity with `#[PersonalData]` fields has an exporter and an eraser,
 * or a `#[PrivacyExemption]` with a reason (S03-B19, S03-T03).
 */
#[Group('step-03')]
final class PrivacyContractTest extends KernelTestCase
{
    public function testEveryPersonalDataEntityIsExportedAndErased(): void
    {
        self::bootKernel();
        $handlers = self::getContainer()->get(PersonalDataHandlers::class);

        self::assertSame(['export' => [], 'erasure' => []], $handlers->gaps(), 'Add an exporter/eraser (Shared\Application\Privacy) or a #[PrivacyExemption] with a reason.');

        $sections = array_map(static fn (object $handler): string => $handler->section(), $handlers->exporters());
        self::assertSame(array_unique($sections), $sections, 'Export sections are file names and must be unique.');
    }
}
