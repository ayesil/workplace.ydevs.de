<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared\Outbox;

use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Bridge\Doctrine\Transport\Connection as TransportConnection;

/**
 * The outbox relay relies on the Doctrine transport joining the open database
 * transaction: a rolled-back relay must leave no queued message behind, so the
 * hand-over is exactly once even when the process dies mid-batch (S01-B07).
 */
#[Group('regression')]
#[Group('step-01')]
final class DoctrineTransportTransactionTest extends KernelTestCase
{
    public function testAQueuedMessageIsRolledBackWithTheTransaction(): void
    {
        self::bootKernel();
        $dbal = self::getContainer()->get(Connection::class);
        $queue = 'outbox_tx_'.bin2hex(random_bytes(4));
        $transport = new TransportConnection(['table_name' => 'messenger_messages', 'queue_name' => $queue, 'auto_setup' => false], $dbal);

        $dbal->beginTransaction();
        $transport->send('{"probe":true}', []);
        self::assertSame(1, $transport->getMessageCount(), 'The message is visible inside the transaction.');
        $dbal->rollBack();

        self::assertSame(0, $transport->getMessageCount(), 'The message disappears with the rollback.');

        $dbal->beginTransaction();
        $transport->send('{"probe":true}', []);
        $dbal->commit();
        self::assertSame(1, $transport->getMessageCount());

        $dbal->executeStatement('DELETE FROM messenger_messages WHERE queue_name = :queue', ['queue' => $queue]);
    }
}
