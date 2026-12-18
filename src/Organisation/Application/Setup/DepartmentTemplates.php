<?php

declare(strict_types=1);

namespace App\Organisation\Application\Setup;

/** Suggested departments per industry (wizard question 1, spec §4.1). */
final class DepartmentTemplates
{
    public const array INDUSTRIES = [
        'production' => ['Geschäftsführung', 'Produktion', 'Logistik', 'Einkauf', 'Vertrieb', 'Verwaltung'],
        'trade' => ['Geschäftsführung', 'Einkauf', 'Verkauf', 'Lager und Logistik', 'Marketing', 'Verwaltung'],
        'services' => ['Geschäftsführung', 'Kundenbetreuung', 'Projekte', 'Vertrieb', 'Verwaltung'],
        'crafts' => ['Geschäftsführung', 'Werkstatt', 'Montage', 'Büro'],
        'health' => ['Leitung', 'Pflege', 'Therapie', 'Empfang', 'Verwaltung'],
        'public' => ['Leitung', 'Bürgerservice', 'Fachbereiche', 'Verwaltung'],
        'other' => ['Geschäftsführung', 'Verwaltung'],
    ];

    public const array SIZES = ['1-20', '21-100', '101-500', '500+'];

    /**
     * @return list<string>
     */
    public static function industries(): array
    {
        return array_keys(self::INDUSTRIES);
    }
}
