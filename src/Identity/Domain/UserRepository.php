<?php

declare(strict_types=1);

namespace App\Identity\Domain;

use App\Shared\Domain\Id\UserId;

interface UserRepository
{
    public function add(User $user): void;

    public function find(UserId $id): ?User;

    public function findByEmail(EmailAddress $email): ?User;
}
