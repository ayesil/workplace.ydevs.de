# Holiday rules (Organisation, S03-B14, S03-D04)

> Status: **to be reviewed** by a person with labour-law knowledge before the pilot. Reviewed internally on 2026-12-18 against the reference table in `tests/Unit/Organisation/StatutoryHolidaysTest.php`.

The code is `src/Organisation/Domain/Holiday/StatutoryHolidays.php`. It computes the statewide public holidays per Bundesland for 2024 to 2035. Outside these years the API answers 422 `holiday-year-out-of-range`, so that a rule change cannot silently produce wrong years.

## Rules

| Holiday | Date | Bundesländer |
| --- | --- | --- |
| Neujahr | 1 January | all |
| Heilige Drei Könige | 6 January | BW, BY, ST |
| Internationaler Frauentag | 8 March | BE, MV |
| Karfreitag | Easter − 2 | all |
| Ostersonntag | Easter | BB |
| Ostermontag | Easter + 1 | all |
| Tag der Arbeit | 1 May | all |
| Christi Himmelfahrt | Easter + 39 | all |
| Pfingstsonntag | Easter + 49 | BB |
| Pfingstmontag | Easter + 50 | all |
| Fronleichnam | Easter + 60 | BW, BY, HE, NW, RP, SL |
| Mariä Himmelfahrt | 15 August | SL |
| Weltkindertag | 20 September | TH |
| Tag der Deutschen Einheit | 3 October | all |
| Reformationstag | 31 October | BB, HB, HH, MV, NI, SH, SN, ST, TH |
| Allerheiligen | 1 November | BW, BY, NW, RP, SL |
| Buß- und Bettag | Wednesday before 23 November | SN |
| 1. and 2. Weihnachtstag | 25 and 26 December | all |

Easter Sunday is computed with the anonymous Gregorian algorithm (Meeus/Jones/Butcher). The code does not depend on the PHP `calendar` extension.

Holidays per year: BW, BY, BB, SL 12; MV, NW, RP, SN, ST, TH 11; BE, HB, HH, HE, NI, SH 10.

## Not statewide: company days

These holidays apply only in some municipalities. The company adds them as company days for the affected location (decision of 2026-12-18):

- Augsburger Friedensfest (8 August, city of Augsburg);
- Mariä Himmelfahrt in Bavarian municipalities with a Catholic majority;
- Fronleichnam in some municipalities of Saxony and Thuringia.

## Sources

The state holiday laws (Feiertagsgesetze) of the 16 Länder and the Einigungsvertrag (Tag der Deutschen Einheit). The recent changes covered by the rules: Berlin 8 March (2019), Thuringia 20 September (2019), Mecklenburg-Vorpommern 8 March (2023), Reformationstag in HB, HH, NI, SH (2018).

## Review

| Date | Who | Result |
| --- | --- | --- |
| 2026-12-18 | development | reference table 2026–2030 for 16 states passes |
| open | labour-law reviewer | before the pilot (Step 03 gate note) |

When a state changes its law, update the rule table, the test reference table and this page in one commit.
