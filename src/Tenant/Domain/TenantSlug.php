<?php

declare(strict_types=1);

namespace App\Tenant\Domain;

use InvalidArgumentException;
use Stringable;

/**
 * URL-safe tenant key, e.g. "muster-maschinenbau" in /{slug}/login. It cannot
 * change after creation, because bookmarks and personnel-number logins use it.
 */
final readonly class TenantSlug implements Stringable
{
    private const string PATTERN = '/^[a-z0-9](?:[a-z0-9-]{1,38}[a-z0-9])$/';

    /** Paths used by the app itself; a tenant must not shadow them. */
    private const array RESERVED = ['api', 'app', 'admin', 'apps', 'health', 'login', 'logout', 'me', 'password', 'platform', 'settings', 'static', 'support', 'www'];

    private function __construct(public string $value)
    {
    }

    public static function fromString(string $value): self
    {
        $value = trim($value);
        if (1 !== preg_match(self::PATTERN, $value) || str_contains($value, '--') || \in_array($value, self::RESERVED, true)) {
            throw new InvalidArgumentException('The tenant slug must have 3 to 40 lowercase letters, digits or single hyphens, and must not be a reserved word.');
        }

        return new self($value);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
