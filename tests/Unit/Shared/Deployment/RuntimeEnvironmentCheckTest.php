<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Deployment;

use PHPUnit\Framework\TestCase;

final class RuntimeEnvironmentCheckTest extends TestCase
{
    public function testValidRuntimeFileDoesNotPrintSecretValues(): void
    {
        $secret = 'runtime-secret-sentinel';
        $result = $this->runChecker(implode("\n", [
            'APP_ENV=prod',
            'APP_SECRET='.$secret,
            'DEFAULT_URI=https://staging.example.test',
            'DATABASE_URL="mysql://user:'.$secret.'@localhost/db"',
            'HEALTH_READY_TOKEN='.$secret,
            'CRON_HTTP_USER=staging-cron',
            'CRON_HTTP_PASSWORD='.$secret,
            'MFA_ENCRYPTION_KEY='.base64_encode(str_repeat('k', 32)),
            'PRIVACY_EXPORT_KEY='.base64_encode(str_repeat('p', 32)),
            'APP_DEBUG=0',
        ]));

        self::assertSame(0, $result['exitCode']);
        self::assertSame("Runtime environment is valid.\n", $result['stdout']);
        self::assertStringNotContainsString($secret, $result['stdout'].$result['stderr']);
    }

    public function testInvalidRuntimeFileReportsMissingKeysWithoutValues(): void
    {
        $secret = 'runtime-secret-sentinel';
        $result = $this->runChecker(implode("\n", [
            'APP_ENV=prod',
            'APP_SECRET='.$secret,
            'DEFAULT_URI=https://staging.example.test',
            'DATABASE_URL=',
            'HEALTH_READY_TOKEN='.$secret,
            'CRON_HTTP_USER=staging-cron',
            'CRON_HTTP_PASSWORD='.$secret,
            'APP_DEBUG=1',
        ]));

        self::assertSame(1, $result['exitCode']);
        self::assertStringContainsString('DATABASE_URL', $result['stderr']);
        self::assertStringContainsString('APP_DEBUG', $result['stderr']);
        self::assertStringNotContainsString($secret, $result['stdout'].$result['stderr']);
    }

    public function testEncryptionKeysMustBeThirtyTwoBytes(): void
    {
        $base = [
            'APP_ENV=prod',
            'APP_SECRET=s',
            'DEFAULT_URI=https://staging.example.test',
            'DATABASE_URL=mysql://u:p@localhost/db',
            'HEALTH_READY_TOKEN=t',
            'CRON_HTTP_USER=c',
            'CRON_HTTP_PASSWORD=p',
        ];
        $mfa = 'MFA_ENCRYPTION_KEY='.base64_encode(random_bytes(32));
        $export = 'PRIVACY_EXPORT_KEY='.base64_encode(random_bytes(32));

        foreach (['MFA_ENCRYPTION_KEY' => $export, 'PRIVACY_EXPORT_KEY' => $mfa] as $key => $other) {
            foreach (['', $key.'=', $key.'='.base64_encode('too short')] as $line) {
                $result = $this->runChecker(implode("\n", [...$base, $other, $line]));
                self::assertSame(1, $result['exitCode']);
                self::assertStringContainsString($key, $result['stderr']);
            }
        }

        self::assertSame(0, $this->runChecker(implode("\n", [...$base, $mfa, $export]))['exitCode']);
    }

    public function testSentryDsnRequiresAStageEnvironment(): void
    {
        $base = [
            'APP_ENV=prod',
            'APP_SECRET=s',
            'DEFAULT_URI=https://staging.example.test',
            'DATABASE_URL=mysql://u:p@localhost/db',
            'HEALTH_READY_TOKEN=t',
            'CRON_HTTP_USER=c',
            'CRON_HTTP_PASSWORD=p',
            'MFA_ENCRYPTION_KEY='.base64_encode(str_repeat('k', 32)),
            'PRIVACY_EXPORT_KEY='.base64_encode(str_repeat('p', 32)),
            'SENTRY_DSN=https://key@sentry.example.test/1',
        ];

        $missing = $this->runChecker(implode("\n", $base));
        self::assertSame(1, $missing['exitCode']);
        self::assertStringContainsString('SENTRY_ENVIRONMENT', $missing['stderr']);

        $valid = $this->runChecker(implode("\n", [...$base, 'SENTRY_ENVIRONMENT=staging']));
        self::assertSame(0, $valid['exitCode']);
    }

    /** @return array{exitCode: int, stdout: string, stderr: string} */
    private function runChecker(string $contents): array
    {
        $path = tempnam(sys_get_temp_dir(), 'workplace-runtime-');
        self::assertNotFalse($path);

        file_put_contents($path, $contents);

        $script = \dirname(__DIR__, 4).'/tools/deploy/check-runtime-environment.php';
        $process = proc_open([\PHP_BINARY, $script, $path], [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes);

        self::assertIsResource($process);
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        try {
            $exitCode = proc_close($process);
        } finally {
            unlink($path);
        }

        self::assertIsString($stdout);
        self::assertIsString($stderr);

        return ['exitCode' => $exitCode, 'stdout' => $stdout, 'stderr' => $stderr];
    }
}
