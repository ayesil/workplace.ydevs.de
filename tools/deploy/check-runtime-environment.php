<?php

declare(strict_types=1);

$path = $argv[1] ?? '';
$contents = '' !== $path ? file_get_contents($path) : false;

if (false === $contents) {
    fwrite(\STDERR, "Runtime environment file is unreadable.\n");
    exit(1);
}

$required = [
    'APP_ENV' => '/^APP_ENV=prod\s*$/m',
    'APP_SECRET' => '/^APP_SECRET=\S+$/m',
    'DATABASE_URL' => '/^DATABASE_URL=\S+$/m',
    'DEFAULT_URI' => '/^DEFAULT_URI=\S+$/m',
    'HEALTH_READY_TOKEN' => '/^HEALTH_READY_TOKEN=\S+$/m',
    'CRON_HTTP_USER' => '/^CRON_HTTP_USER=\S+$/m',
    'CRON_HTTP_PASSWORD' => '/^CRON_HTTP_PASSWORD=\S+$/m',
    // 32 random bytes, base64 (S01-B19).
    'MFA_ENCRYPTION_KEY' => '/^MFA_ENCRYPTION_KEY=[A-Za-z0-9+\/]{43}=\s*$/m',
    // 32 random bytes, base64 (S03-S07).
    'PRIVACY_EXPORT_KEY' => '/^PRIVACY_EXPORT_KEY=[A-Za-z0-9+\/]{43}=\s*$/m',
];
$invalid = [];

foreach ($required as $key => $pattern) {
    if (1 !== preg_match($pattern, $contents)) {
        $invalid[] = $key;
    }
}

if (1 === preg_match('/^SENTRY_DSN=\S+$/m', $contents) && 1 !== preg_match('/^SENTRY_ENVIRONMENT=(?:staging|live)\s*$/m', $contents)) {
    $invalid[] = 'SENTRY_ENVIRONMENT';
}

if (1 === preg_match('/^APP_DEBUG=(?:1|true)\s*$/mi', $contents)) {
    $invalid[] = 'APP_DEBUG';
}

if ([] !== $invalid) {
    fwrite(\STDERR, 'Runtime environment is invalid: '.implode(', ', $invalid).".\n");
    exit(1);
}

fwrite(\STDOUT, "Runtime environment is valid.\n");
