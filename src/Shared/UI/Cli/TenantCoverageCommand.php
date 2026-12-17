<?php

declare(strict_types=1);

namespace App\Shared\UI\Cli;

use App\Shared\Domain\Tenancy\TenantOwned;
use Doctrine\ORM\EntityManagerInterface;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\When;

/**
 * Lists every tenant-owned entity and the tests that prove its isolation
 * (S01-T02). Fails when an entity has none, so a new tenant-owned entity
 * cannot ship without a cross-tenant test. Development and test only.
 */
#[When(env: 'dev')]
#[When(env: 'test')]
#[AsCommand(name: 'app:tests:tenant-coverage', description: 'Fail when a tenant-owned entity has no cross-tenant test.')]
final readonly class TenantCoverageCommand
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        #[Autowire('%kernel.project_dir%/tests')]
        private string $testsDir,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $covered = $this->coveredEntities();
        $rows = [];
        $missing = 0;
        foreach ($this->entityManager->getMetadataFactory()->getAllMetadata() as $metadata) {
            $class = $metadata->getName();
            if (str_starts_with($class, 'App\\Tests\\') || !is_subclass_of($class, TenantOwned::class)) {
                continue;
            }

            $tests = $covered[$class] ?? [];
            $missing += [] === $tests ? 1 : 0;
            $rows[] = [$class, [] === $tests ? 'MISSING' : implode(', ', $tests)];
        }

        sort($rows);
        $io->table(['Tenant-owned entity', 'Cross-tenant tests'], $rows);
        if ($missing > 0) {
            $io->error(\sprintf('%d tenant-owned entit%s without a cross-tenant test.', $missing, 1 === $missing ? 'y' : 'ies'));

            return Command::FAILURE;
        }

        $io->success(\sprintf('All %d tenant-owned entities have cross-tenant tests.', \count($rows)));

        return Command::SUCCESS;
    }

    /**
     * @return array<string, list<string>> entity => test classes
     */
    private function coveredEntities(): array
    {
        $covered = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->testsDir));
        foreach ($files as $file) {
            if (!$file instanceof SplFileInfo || 'php' !== $file->getExtension()) {
                continue;
            }

            $code = (string) file_get_contents($file->getPathname());
            if (0 === preg_match_all('/#\[CoversTenantIsolation\(([A-Za-z0-9_\\\\]+)::class\)\]/', $code, $matches)) {
                continue;
            }

            preg_match_all('/^use ([A-Za-z0-9_\\\\]+);$/m', $code, $uses);
            $imports = [];
            foreach ($uses[1] as $import) {
                $imports[substr((string) strrchr('\\'.$import, '\\'), 1)] = $import;
            }

            foreach ($matches[1] as $short) {
                $class = ltrim($imports[$short] ?? $short, '\\');
                $covered[$class][] = $file->getBasename('.php');
            }
        }

        return $covered;
    }
}
