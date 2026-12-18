<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Holiday;

use App\Organisation\Domain\Location\Bundesland;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Statutory public holidays per Bundesland (S03-B14), computed for a year.
 * Source: the holiday laws of the 16 states (Feiertagsgesetze), as of
 * December 2026; reviewed against the reference table in
 * `StatutoryHolidaysTest` (docs/05-modules/organisation-holidays.md).
 *
 * Holidays that apply only in some municipalities (Augsburger Friedensfest,
 * Mariä Himmelfahrt in Bavarian communities with a Catholic majority,
 * Fronleichnam in parts of Saxony and Thuringia) are not statewide; a company
 * adds them as company days (decision of 2026-12-18).
 */
final class StatutoryHolidays
{
    private const array NATIONWIDE = ['new_year', 'good_friday', 'easter_monday', 'labour_day', 'ascension', 'whit_monday', 'german_unity', 'christmas_day', 'boxing_day'];

    /** @var array<string, list<string>> holiday key => Bundesland codes */
    private const array REGIONAL = [
        'epiphany' => ['DE-BW', 'DE-BY', 'DE-ST'],
        'womens_day' => ['DE-BE', 'DE-MV'],
        'easter_sunday' => ['DE-BB'],
        'whit_sunday' => ['DE-BB'],
        'corpus_christi' => ['DE-BW', 'DE-BY', 'DE-HE', 'DE-NW', 'DE-RP', 'DE-SL'],
        'assumption' => ['DE-SL'],
        'childrens_day' => ['DE-TH'],
        'reformation_day' => ['DE-BB', 'DE-HB', 'DE-HH', 'DE-MV', 'DE-NI', 'DE-SH', 'DE-SN', 'DE-ST', 'DE-TH'],
        'all_saints' => ['DE-BW', 'DE-BY', 'DE-NW', 'DE-RP', 'DE-SL'],
        'repentance_day' => ['DE-SN'],
    ];

    private const array NAMES = [
        'new_year' => 'Neujahr',
        'epiphany' => 'Heilige Drei Könige',
        'womens_day' => 'Internationaler Frauentag',
        'good_friday' => 'Karfreitag',
        'easter_sunday' => 'Ostersonntag',
        'easter_monday' => 'Ostermontag',
        'labour_day' => 'Tag der Arbeit',
        'ascension' => 'Christi Himmelfahrt',
        'whit_sunday' => 'Pfingstsonntag',
        'whit_monday' => 'Pfingstmontag',
        'corpus_christi' => 'Fronleichnam',
        'assumption' => 'Mariä Himmelfahrt',
        'childrens_day' => 'Weltkindertag',
        'german_unity' => 'Tag der Deutschen Einheit',
        'reformation_day' => 'Reformationstag',
        'all_saints' => 'Allerheiligen',
        'repentance_day' => 'Buß- und Bettag',
        'christmas_day' => '1. Weihnachtstag',
        'boxing_day' => '2. Weihnachtstag',
    ];

    /** The rules are known to hold for these years; outside them the result may be wrong. */
    public const int FIRST_YEAR = 2024;

    public const int LAST_YEAR = 2035;

    /**
     * @return list<Holiday> sorted by date
     */
    public static function for(Bundesland $state, int $year): array
    {
        if ($year < self::FIRST_YEAR || $year > self::LAST_YEAR) {
            throw new InvalidArgumentException(\sprintf('Holidays are known for %d to %d.', self::FIRST_YEAR, self::LAST_YEAR));
        }

        $dates = self::dates($year);
        $result = [];
        foreach ($dates as $key => $date) {
            if (\in_array($key, self::NATIONWIDE, true) || \in_array($state->value, self::REGIONAL[$key] ?? [], true)) {
                $result[] = new Holiday($date, $key, 'statutory', self::NAMES[$key]);
            }
        }
        usort($result, static fn (Holiday $a, Holiday $b): int => $a->date <=> $b->date);

        return $result;
    }

    /** Easter Sunday by the anonymous Gregorian algorithm (Meeus/Jones/Butcher). */
    public static function easter(int $year): DateTimeImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return self::date($year, $month, $day);
    }

    /**
     * @return array<string, DateTimeImmutable>
     */
    private static function dates(int $year): array
    {
        $easter = self::easter($year);
        // Buß- und Bettag: the Wednesday before 23 November.
        $repentance = self::date($year, 11, 22);
        while ('3' !== $repentance->format('N')) {
            $repentance = $repentance->modify('-1 day');
        }

        return [
            'new_year' => self::date($year, 1, 1),
            'epiphany' => self::date($year, 1, 6),
            'womens_day' => self::date($year, 3, 8),
            'good_friday' => $easter->modify('-2 days'),
            'easter_sunday' => $easter,
            'easter_monday' => $easter->modify('+1 day'),
            'labour_day' => self::date($year, 5, 1),
            'ascension' => $easter->modify('+39 days'),
            'whit_sunday' => $easter->modify('+49 days'),
            'whit_monday' => $easter->modify('+50 days'),
            'corpus_christi' => $easter->modify('+60 days'),
            'assumption' => self::date($year, 8, 15),
            'childrens_day' => self::date($year, 9, 20),
            'german_unity' => self::date($year, 10, 3),
            'reformation_day' => self::date($year, 10, 31),
            'all_saints' => self::date($year, 11, 1),
            'repentance_day' => $repentance,
            'christmas_day' => self::date($year, 12, 25),
            'boxing_day' => self::date($year, 12, 26),
        ];
    }

    private static function date(int $year, int $month, int $day): DateTimeImmutable
    {
        return new DateTimeImmutable(\sprintf('%04d-%02d-%02d', $year, $month, $day), new DateTimeZone('Europe/Berlin'));
    }
}
