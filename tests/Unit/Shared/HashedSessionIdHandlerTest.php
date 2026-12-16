<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared;

use App\Shared\Infrastructure\Session\HashedSessionIdHandler;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use SessionHandlerInterface;
use SessionUpdateTimestampHandlerInterface;

#[Group('step-01')]
final class HashedSessionIdHandlerTest extends TestCase
{
    public function testEveryOperationUsesTheHashedId(): void
    {
        $inner = new class implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface {
            /** @var array<string, string> */
            public array $rows = [];

            public function open(string $path, string $name): bool
            {
                return true;
            }

            public function close(): bool
            {
                return true;
            }

            public function read(string $id): string
            {
                return $this->rows[$id] ?? '';
            }

            public function write(string $id, string $data): bool
            {
                $this->rows[$id] = $data;

                return true;
            }

            public function destroy(string $id): bool
            {
                unset($this->rows[$id]);

                return true;
            }

            public function gc(int $max_lifetime): int
            {
                return 0;
            }

            public function validateId(string $id): bool
            {
                return isset($this->rows[$id]);
            }

            public function updateTimestamp(string $id, string $data): bool
            {
                return isset($this->rows[$id]);
            }
        };
        $handler = new HashedSessionIdHandler($inner);

        $handler->write('cookie-value', 'data');

        self::assertSame([hash('sha256', 'cookie-value') => 'data'], $inner->rows);
        self::assertSame('data', $handler->read('cookie-value'));
        self::assertTrue($handler->validateId('cookie-value'));
        self::assertTrue($handler->updateTimestamp('cookie-value', 'data'));
        self::assertFalse($handler->validateId(hash('sha256', 'cookie-value')), 'A stored hash must not work as a cookie.');

        $handler->destroy('cookie-value');
        self::assertSame([], $inner->rows);
    }
}
