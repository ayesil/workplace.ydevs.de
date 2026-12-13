<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class UtcSessionTest extends KernelTestCase
{
    public function testDatabaseSessionAndPhpRunInUtc(): void
    {
        $connection = self::getContainer()->get(Connection::class);

        self::assertSame('+00:00', $connection->fetchOne('SELECT @@session.time_zone'));
        self::assertSame('UTC', date_default_timezone_get());
    }
}
