<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Application\Login\PasswordHasher;
use App\Identity\Domain\User;
use SensitiveParameter;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;

/** Uses the hasher configured for accounts in security.yaml (`auto`, argon2id where available). */
#[AsAlias(PasswordHasher::class)]
final readonly class SymfonyPasswordHasher implements PasswordHasher
{
    private PasswordHasherInterface $hasher;

    public function __construct(PasswordHasherFactoryInterface $factory)
    {
        $this->hasher = $factory->getPasswordHasher(User::class);
    }

    public function hash(#[SensitiveParameter] string $plainPassword): string
    {
        return $this->hasher->hash($plainPassword);
    }

    public function verify(string $hash, #[SensitiveParameter] string $plainPassword): bool
    {
        return $this->hasher->verify($hash, $plainPassword);
    }

    public function needsRehash(string $hash): bool
    {
        return $this->hasher->needsRehash($hash);
    }
}
