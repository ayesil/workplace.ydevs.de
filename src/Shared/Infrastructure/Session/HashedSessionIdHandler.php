<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Session;

use SensitiveParameter;
use SessionHandlerInterface;
use SessionUpdateTimestampHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Session\Storage\Handler\PdoSessionHandler;

/**
 * Stores sessions under the SHA-256 hash of their ID, so the `http_session`
 * table contains no ID that a database dump could turn into a valid cookie
 * (S01-S07). The cookie keeps the original ID.
 */
final readonly class HashedSessionIdHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    public function __construct(
        #[Autowire(service: PdoSessionHandler::class)]
        private SessionHandlerInterface&SessionUpdateTimestampHandlerInterface $inner,
    ) {
    }

    public function open(string $path, string $name): bool
    {
        return $this->inner->open($path, $name);
    }

    public function close(): bool
    {
        return $this->inner->close();
    }

    public function read(#[SensitiveParameter] string $id): string|false
    {
        return $this->inner->read($this->hash($id));
    }

    public function write(#[SensitiveParameter] string $id, string $data): bool
    {
        return $this->inner->write($this->hash($id), $data);
    }

    public function destroy(#[SensitiveParameter] string $id): bool
    {
        return $this->inner->destroy($this->hash($id));
    }

    public function gc(int $max_lifetime): int|false
    {
        return $this->inner->gc($max_lifetime);
    }

    public function validateId(#[SensitiveParameter] string $id): bool
    {
        return $this->inner->validateId($this->hash($id));
    }

    public function updateTimestamp(#[SensitiveParameter] string $id, string $data): bool
    {
        return $this->inner->updateTimestamp($this->hash($id), $data);
    }

    private function hash(string $id): string
    {
        return hash('sha256', $id);
    }
}
