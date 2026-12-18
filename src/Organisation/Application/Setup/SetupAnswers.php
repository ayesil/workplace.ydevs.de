<?php

declare(strict_types=1);

namespace App\Organisation\Application\Setup;

/** Validated answers of the wizard (spec §4.1); the HTTP layer checks the shape. */
final readonly class SetupAnswers
{
    /**
     * @param list<array{name: string, bundesland: string}> $locations
     * @param list<string>                                  $departments
     * @param list<string>                                  $modules
     * @param list<array{email: string, role: string}>      $admins
     */
    public function __construct(
        public ?string $industry = null,
        public ?string $size = null,
        public array $locations = [],
        public array $departments = [],
        public array $modules = [],
        public array $admins = [],
    ) {
    }

    /**
     * @param array<string, mixed> $answers
     */
    public static function fromArray(array $answers): self
    {
        $locations = [];
        foreach (self::list($answers['locations'] ?? null) as $location) {
            if (\is_array($location) && \is_string($location['name'] ?? null) && \is_string($location['bundesland'] ?? null)) {
                $locations[] = ['name' => $location['name'], 'bundesland' => $location['bundesland']];
            }
        }
        $admins = [];
        foreach (self::list($answers['admins'] ?? null) as $admin) {
            if (\is_array($admin) && \is_string($admin['email'] ?? null) && \is_string($admin['role'] ?? null)) {
                $admins[] = ['email' => $admin['email'], 'role' => $admin['role']];
            }
        }

        return new self(
            \is_string($answers['industry'] ?? null) ? $answers['industry'] : null,
            \is_string($answers['size'] ?? null) ? $answers['size'] : null,
            $locations,
            array_values(array_filter(self::list($answers['departments'] ?? null), is_string(...))),
            array_values(array_filter(self::list($answers['modules'] ?? null), is_string(...))),
            $admins,
        );
    }

    /**
     * @return array{industry: ?string, size: ?string, locations: list<array{name: string, bundesland: string}>, departments: list<string>, modules: list<string>, admins: list<array{email: string, role: string}>}
     */
    public function toArray(): array
    {
        return ['industry' => $this->industry, 'size' => $this->size, 'locations' => $this->locations, 'departments' => $this->departments, 'modules' => $this->modules, 'admins' => $this->admins];
    }

    /**
     * @return list<mixed>
     */
    private static function list(mixed $value): array
    {
        return \is_array($value) ? array_values($value) : [];
    }
}
