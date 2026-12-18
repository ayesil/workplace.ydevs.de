<?php

declare(strict_types=1);

namespace App\Organisation\Application\Api;

/**
 * Who receives content (S03-B23): the union of the listed units and people.
 * A department includes its sub-departments.
 */
final readonly class AudienceSpec
{
    /**
     * @param list<string> $locationIds
     * @param list<string> $departmentIds
     * @param list<string> $teamIds
     * @param list<string> $membershipIds
     */
    public function __construct(
        public bool $everyone = false,
        public array $locationIds = [],
        public array $departmentIds = [],
        public array $teamIds = [],
        public array $membershipIds = [],
    ) {
    }
}
