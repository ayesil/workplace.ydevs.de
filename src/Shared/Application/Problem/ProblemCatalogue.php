<?php

declare(strict_types=1);

namespace App\Shared\Application\Problem;

/**
 * Every Problem Details slug the API can return (S02-B05). The SPA gets the
 * list through `app:problems:dump` (frontend/src/lib/api/problems.json) and
 * must have German and English text for each. ProblemCatalogueTest finds
 * slugs in the code that are missing here.
 */
final class ProblemCatalogue
{
    public const array SLUGS = [
        // HTTP status defaults (ProblemDetailsListener)
        'bad-request', 'unauthenticated', 'forbidden', 'not-found', 'method-not-allowed', 'conflict',
        'payload-too-large', 'unsupported-media-type', 'validation-failed', 'too-many-requests',
        'service-unavailable', 'internal-error', 'error', 'csrf-token-invalid',
        // Identity
        'invalid-credentials', 'mfa-already-enabled', 'mfa-attempts-exceeded', 'mfa-invalid-code',
        'mfa-no-pending-enrolment', 'mfa-not-enabled', 'reauthentication-required',
        // Tenant
        'last-role-manager', 'owner-role-locked', 'permission-delegation-denied', 'role-name-taken',
        'unknown-permission', 'kernel-module', 'unknown-module', 'accent-contrast-insufficient',
        'unknown-preset', 'logo-invalid', 'logo-too-large',
        // Organisation
        'unit-name-taken', 'unit-in-use', 'department-cycle', 'department-too-deep', 'unknown-member', 'unknown-unit', 'personnel-number-taken', 'manager-cycle',
        'invitation-email-required', 'invitation-pending', 'invitation-closed', 'too-many-cards', 'unknown-role', 'email-required-for-role', 'already-member', 'unknown-scope', 'out-of-scope', 'cannot-deactivate-self', 'membership-closed', 'start-password-email-account', 'module-dependency-missing', 'module-required', 'holiday-year-out-of-range', 'company-day-taken', 'erasure-needs-deactivation', 'erasure-confirmation-mismatch', 'cannot-erase-self', 'export-not-ready', 'export-gone',
        // Platform
        'break-glass-read-only',
    ];
}
