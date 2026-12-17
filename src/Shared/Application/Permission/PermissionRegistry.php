<?php

declare(strict_types=1);

namespace App\Shared\Application\Permission;

use LogicException;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

final class PermissionRegistry
{
    /** @var array<string, PermissionDefinition>|null */
    private ?array $definitions = null;

    /**
     * @param iterable<PermissionProvider> $providers
     */
    public function __construct(
        #[AutowireIterator(PermissionProvider::class)]
        private readonly iterable $providers,
    ) {
    }

    public function has(string $name): bool
    {
        return isset($this->definitions()[$name]);
    }

    public function get(string $name): PermissionDefinition
    {
        return $this->definitions()[$name] ?? throw new LogicException(\sprintf('Permission "%s" is not registered.', $name));
    }

    /**
     * @return array<string, PermissionDefinition> sorted by name
     */
    public function all(): array
    {
        return $this->definitions();
    }

    /**
     * @return list<string>
     */
    public function namesFor(RoleTemplate $template): array
    {
        $names = [];
        foreach ($this->definitions() as $definition) {
            if (\in_array($template, $definition->templates, true)) {
                $names[] = $definition->name;
            }
        }

        return $names;
    }

    /**
     * @return array<string, PermissionDefinition>
     */
    private function definitions(): array
    {
        if (null !== $this->definitions) {
            return $this->definitions;
        }

        $definitions = [];
        foreach ($this->providers as $provider) {
            foreach ($provider->permissions() as $definition) {
                if (isset($definitions[$definition->name])) {
                    throw new LogicException(\sprintf('Permission "%s" is registered twice.', $definition->name));
                }

                $definitions[$definition->name] = $definition;
            }
        }

        ksort($definitions);

        return $this->definitions = $definitions;
    }
}
