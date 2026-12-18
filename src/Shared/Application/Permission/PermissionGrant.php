<?php

declare(strict_types=1);

namespace App\Shared\Application\Permission;

final readonly class PermissionGrant
{
    /**
     * @param list<Scope> $scopes
     */
    private function __construct(
        public bool $everywhere,
        public array $scopes,
    ) {
    }

    public static function everywhere(): self
    {
        return new self(true, []);
    }

    /**
     * @param list<Scope> $scopes
     */
    public static function in(array $scopes): self
    {
        return new self(false, $scopes);
    }

    public static function nowhere(): self
    {
        return new self(false, []);
    }

    public function any(): bool
    {
        return $this->everywhere || [] !== $this->scopes;
    }
}
