<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared\Privacy;

use LogicException;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The personal-data map is reviewed like code (S01-S08): a new or changed
 * `#[PersonalData]` field fails this test until the snapshot is updated in
 * the same change. Update: `UPDATE_SNAPSHOTS=1 php bin/phpunit --filter PersonalDataSnapshot`.
 */
#[Group('step-01')]
final class PersonalDataSnapshotTest extends KernelTestCase
{
    private const string SNAPSHOT = __DIR__.'/../../../Snapshots/personal-data-map.txt';

    public function testMapMatchesTheReviewedSnapshot(): void
    {
        $tester = new CommandTester(new Application(self::bootKernel())->find('app:personal-data:map'));
        $tester->execute([]);
        $tester->assertCommandIsSuccessful();

        $lines = array_map(static fn (string $line): string => (string) preg_replace('/\s+/', ' ', trim($line)), explode("\n", $tester->getDisplay()));
        $actual = implode("\n", array_values(array_filter($lines, static fn (string $line): bool => str_starts_with($line, 'App\\') && !str_starts_with($line, 'App\\Tests\\'))))."\n";

        if ('1' === getenv('UPDATE_SNAPSHOTS')) {
            file_put_contents(self::SNAPSHOT, $actual);
        }

        $expected = file_get_contents(self::SNAPSHOT);
        if (false === $expected) {
            throw new LogicException('Snapshot missing; run with UPDATE_SNAPSHOTS=1 once.');
        }

        self::assertSame($expected, $actual);
    }
}
