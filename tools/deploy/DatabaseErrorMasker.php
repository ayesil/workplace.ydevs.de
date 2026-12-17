<?php

declare(strict_types=1);

namespace Workplace\Deploy;

/**
 * Deploy output must never show database connection details (S01-O06, from
 * the Step 00 gate incident): user, host, port and database names of a
 * failed migration stay on the server.
 */
final class DatabaseErrorMasker
{
    private const array CONNECTION_ERRORS = ['SQLSTATE[HY000] [1045]', 'SQLSTATE[HY000] [1044]', 'SQLSTATE[HY000] [1049]', 'SQLSTATE[HY000] [2002]', 'SQLSTATE[HY000] [2005]', 'SQLSTATE[HY000] [2006]', 'Access denied', 'Connection refused', 'Unknown database', 'getaddrinfo'];

    public static function message(string $step, int $exitCode, string $output): string
    {
        foreach (self::CONNECTION_ERRORS as $marker) {
            if (str_contains($output, $marker)) {
                return \sprintf('%s: database connection failed (exit code %d). Check DATABASE_URL in shared/.env.local; details are in the server log.', $step, $exitCode);
            }
        }

        return \sprintf('%s failed (exit code %d). Details are in the server log; run the command on the server to see them.', $step, $exitCode);
    }
}
