<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Location;

/** The 16 German states as ISO 3166-2 codes; they decide the statutory holidays. */
enum Bundesland: string
{
    case BadenWuerttemberg = 'DE-BW';
    case Bayern = 'DE-BY';
    case Berlin = 'DE-BE';
    case Brandenburg = 'DE-BB';
    case Bremen = 'DE-HB';
    case Hamburg = 'DE-HH';
    case Hessen = 'DE-HE';
    case MecklenburgVorpommern = 'DE-MV';
    case Niedersachsen = 'DE-NI';
    case NordrheinWestfalen = 'DE-NW';
    case RheinlandPfalz = 'DE-RP';
    case Saarland = 'DE-SL';
    case Sachsen = 'DE-SN';
    case SachsenAnhalt = 'DE-ST';
    case SchleswigHolstein = 'DE-SH';
    case Thueringen = 'DE-TH';
}
