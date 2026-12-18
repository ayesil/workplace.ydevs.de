<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Problem;

use App\Shared\Application\Problem\ProblemCatalogue;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/** Every slug in a problem class, the login authenticator or the listener is in the catalogue (S02-B05). */
final class ProblemCatalogueTest extends TestCase
{
    /** Kebab-case literals in those files that are not slugs (HTTP header values). */
    private const array NOT_SLUGS = ['no-store'];

    public function testEverySlugInTheCodeIsCatalogued(): void
    {
        $found = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(\dirname(__DIR__, 4).'/src'));
        foreach ($files as $file) {
            if (!$file instanceof SplFileInfo || 'php' !== $file->getExtension()) {
                continue;
            }
            $code = (string) file_get_contents($file->getPathname());
            if (!str_contains($code, 'implements ProblemAware') && !\in_array($file->getFilename(), ['LoginAuthenticator.php', 'ProblemDetailsListener.php'], true)) {
                continue;
            }
            preg_match_all("/'([a-z]+(?:-[a-z]+)+)'/", $code, $matches);
            $found = [...$found, ...array_diff($matches[1], self::NOT_SLUGS)];
        }

        $missing = array_values(array_diff(array_unique($found), ProblemCatalogue::SLUGS));
        self::assertSame([], $missing, 'Add these slugs to ProblemCatalogue and run app:problems:dump.');
        self::assertGreaterThan(25, \count(array_unique($found)));
    }
}
