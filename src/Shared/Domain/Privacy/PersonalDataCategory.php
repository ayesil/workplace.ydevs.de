<?php

declare(strict_types=1);

namespace App\Shared\Domain\Privacy;

/**
 * Categories for the personal-data registry (docs/01-rules/04-security-privacy-rules.md §4).
 * Special categories (Art. 9 GDPR) are added only where a module needs them.
 */
enum PersonalDataCategory: string
{
    case Identity = 'identity';
    case Contact = 'contact';
    case Credentials = 'credentials';
    case Usage = 'usage';
    case Employment = 'employment';
    case SecurityLog = 'security_log';
}
