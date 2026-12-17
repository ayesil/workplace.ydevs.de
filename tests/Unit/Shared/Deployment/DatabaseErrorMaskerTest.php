<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Deployment;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Workplace\Deploy\DatabaseErrorMasker;

#[Group('step-01')]
final class DatabaseErrorMaskerTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function connectionErrors(): iterable
    {
        yield 'wrong password' => ["In ExceptionConverter.php line 101:\n  An exception occurred in the driver: SQLSTATE[HY000] [1045] Access denied for user 'd0secret_user'@'secret-host.kasserver.example' (using password: YES)"];
        yield 'unknown database' => ["SQLSTATE[HY000] [1049] Unknown database 'd0secret_db'"];
        yield 'host unreachable' => ['SQLSTATE[HY000] [2002] php_network_getaddrinfo failed for secret-host.kasserver.example:3306'];
    }

    #[DataProvider('connectionErrors')]
    public function testConnectionDetailsNeverReachTheDeployOutput(string $doctrineOutput): void
    {
        $message = DatabaseErrorMasker::message('database:migrate', 1, $doctrineOutput);

        self::assertStringContainsString('database connection failed (exit code 1)', $message);
        foreach (['d0secret_user', 'd0secret_db', 'secret-host', '3306', 'password'] as $detail) {
            self::assertStringNotContainsString($detail, $message);
        }
    }

    public function testOtherFailuresAreGenericToo(): void
    {
        $message = DatabaseErrorMasker::message('deploy:smoke', 2, 'Migration DoctrineMigrations\\Version1 failed: SQLSTATE[42S01] table exists in d0secret_db');

        self::assertSame('deploy:smoke failed (exit code 2). Details are in the server log; run the command on the server to see them.', $message);
    }
}
