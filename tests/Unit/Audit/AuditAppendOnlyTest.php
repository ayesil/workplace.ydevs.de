<?php

declare(strict_types=1);

namespace App\Tests\Unit\Audit;

use App\Audit\Infrastructure\AuditChainStore;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use SplFileInfo;

/**
 * No code path updates or deletes audit rows (S01-B31). The only exception
 * is the retention purge in AuditChainStore, which the delete trigger allows.
 */
#[Group('step-01')]
final class AuditAppendOnlyTest extends TestCase
{
    public function testNoCodeChangesAuditRows(): void
    {
        $allowed = realpath((string) new ReflectionClass(AuditChainStore::class)->getFileName());
        $offenders = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(\dirname(__DIR__, 3).'/src'));
        foreach ($files as $file) {
            if (!$file instanceof SplFileInfo || 'php' !== $file->getExtension()) {
                continue;
            }

            $code = (string) file_get_contents($file->getPathname());
            $changesRows = 1 === preg_match('/\b(UPDATE\s+audit_event|DELETE\s+FROM\s+audit_event)\b/i', $code)
                || 1 === preg_match('/->(remove|delete|update)\([^)]*AuditEvent/', $code)
                || (str_contains($code, 'AuditEvent::class') && 1 === preg_match('/->(delete|update)\(\s*AuditEvent::class/', $code));
            if ($changesRows && realpath($file->getPathname()) !== $allowed) {
                $offenders[] = $file->getPathname();
            }
        }

        self::assertSame([], $offenders);
    }
}
