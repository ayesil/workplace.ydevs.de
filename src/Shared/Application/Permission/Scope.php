<?php

declare(strict_types=1);

namespace App\Shared\Application\Permission;

use InvalidArgumentException;
use Symfony\Component\Uid\Uuid;

/** The part of a company a role assignment is limited to (S03-P04). */
final readonly class Scope
{
    public const array TYPES = ['location', 'department', 'team'];

    public function __construct(
        public string $type,
        public string $id,
    ) {
        if (!\in_array($type, self::TYPES, true) || !Uuid::isValid($id)) {
            throw new InvalidArgumentException('Invalid scope.');
        }
    }

    /** Stored in the unique key of a role assignment; empty for the whole company. */
    public static function key(?self $scope): string
    {
        return $scope instanceof self ? $scope->type.':'.strtolower($scope->id) : '';
    }

    public function equals(self $other): bool
    {
        return self::key($this) === self::key($other);
    }
}
