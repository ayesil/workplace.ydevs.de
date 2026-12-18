<?php

declare(strict_types=1);

namespace App\Tests\Unit\Organisation;

use App\Organisation\Domain\Holiday\Holiday;
use App\Organisation\Domain\Holiday\StatutoryHolidays;
use App\Organisation\Domain\Location\Bundesland;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Reference table 2026–2030 (S03-T01, S03-R07). Easter dates from the
 * published church calendar; the counts per state from the state holiday
 * laws. Reviewed 2026-12-18; legal review before the pilot (S03-D04).
 */
#[Group('regression')]
#[Group('step-03')]
final class StatutoryHolidaysTest extends TestCase
{
    private const array EASTER = [2026 => '2026-04-05', 2027 => '2027-03-28', 2028 => '2028-04-16', 2029 => '2029-04-01', 2030 => '2030-04-21'];

    private const array REPENTANCE_DAY = [2026 => '2026-11-18', 2027 => '2027-11-17', 2028 => '2028-11-22', 2029 => '2029-11-21', 2030 => '2030-11-20'];

    /** Statutory holidays per year (nine nationwide plus the regional ones). */
    private const array COUNT = [
        'DE-BW' => 12, 'DE-BY' => 12, 'DE-BE' => 10, 'DE-BB' => 12, 'DE-HB' => 10, 'DE-HH' => 10, 'DE-HE' => 10, 'DE-MV' => 11,
        'DE-NI' => 10, 'DE-NW' => 11, 'DE-RP' => 11, 'DE-SL' => 12, 'DE-SN' => 11, 'DE-ST' => 11, 'DE-SH' => 10, 'DE-TH' => 11,
    ];

    /**
     * @return iterable<string, array{int}>
     */
    public static function years(): iterable
    {
        foreach (array_keys(self::EASTER) as $year) {
            yield (string) $year => [$year];
        }
    }

    #[DataProvider('years')]
    public function testMovableFeastsAndCountsMatchTheReferenceTable(int $year): void
    {
        self::assertSame(self::EASTER[$year], StatutoryHolidays::easter($year)->format('Y-m-d'));

        foreach (Bundesland::cases() as $state) {
            $holidays = StatutoryHolidays::for($state, $year);
            self::assertCount(self::COUNT[$state->value], $holidays, $state->value.' '.$year);
            self::assertSame(array_unique(array_map(self::day(...), $holidays)), array_map(self::day(...), $holidays), 'No date twice.');
        }

        $byKey = self::byKey(StatutoryHolidays::for(Bundesland::Bayern, $year));
        $easter = new DateTimeImmutable(self::EASTER[$year]);
        self::assertSame($easter->modify('-2 days')->format('Y-m-d'), $byKey['good_friday']);
        self::assertSame($easter->modify('+39 days')->format('Y-m-d'), $byKey['ascension']);
        self::assertSame($easter->modify('+50 days')->format('Y-m-d'), $byKey['whit_monday']);
        self::assertSame($easter->modify('+60 days')->format('Y-m-d'), $byKey['corpus_christi']);
        self::assertSame(self::REPENTANCE_DAY[$year], self::byKey(StatutoryHolidays::for(Bundesland::Sachsen, $year))['repentance_day']);
    }

    public function testRegionalHolidaysFollowTheStateLaws(): void
    {
        $keys = static fn (Bundesland $state): array => array_keys(self::byKey(StatutoryHolidays::for($state, 2027)));

        self::assertContains('epiphany', $keys(Bundesland::Bayern));
        self::assertNotContains('epiphany', $keys(Bundesland::NordrheinWestfalen));
        self::assertContains('womens_day', $keys(Bundesland::Berlin));
        self::assertContains('womens_day', $keys(Bundesland::MecklenburgVorpommern));
        self::assertContains('easter_sunday', $keys(Bundesland::Brandenburg));
        self::assertContains('assumption', $keys(Bundesland::Saarland));
        self::assertNotContains('assumption', $keys(Bundesland::Bayern), 'Only in some Bavarian municipalities: a company day.');
        self::assertNotContains('corpus_christi', $keys(Bundesland::Sachsen), 'Only in some Saxon municipalities: a company day.');
        self::assertContains('childrens_day', $keys(Bundesland::Thueringen));
        self::assertContains('reformation_day', $keys(Bundesland::Niedersachsen));
        self::assertNotContains('reformation_day', $keys(Bundesland::Berlin));
        self::assertContains('all_saints', $keys(Bundesland::RheinlandPfalz));
        self::assertSame('2027-01-01', StatutoryHolidays::for(Bundesland::Hamburg, 2027)[0]->date->format('Y-m-d'));
    }

    public function testYearsOutsideTheReviewedRangeAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        StatutoryHolidays::for(Bundesland::Bayern, 2040);
    }

    private static function day(Holiday $holiday): string
    {
        return $holiday->date->format('Y-m-d');
    }

    /**
     * @param list<Holiday> $holidays
     *
     * @return array<string, string>
     */
    private static function byKey(array $holidays): array
    {
        $result = [];
        foreach ($holidays as $holiday) {
            $result[$holiday->key] = $holiday->date->format('Y-m-d');
        }

        return $result;
    }
}
