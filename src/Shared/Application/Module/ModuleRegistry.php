<?php

declare(strict_types=1);

namespace App\Shared\Application\Module;

use LogicException;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

final class ModuleRegistry
{
    /** @var array<string, ModuleDefinition>|null */
    private ?array $modules = null;

    /**
     * @param iterable<ModuleProvider> $providers
     */
    public function __construct(
        #[AutowireIterator(ModuleProvider::class)]
        private readonly iterable $providers,
    ) {
    }

    public function has(string $key): bool
    {
        return isset($this->modules()[$key]);
    }

    public function get(string $key): ModuleDefinition
    {
        return $this->modules()[$key] ?? throw new LogicException(\sprintf('Module "%s" is not registered.', $key));
    }

    /**
     * @return array<string, ModuleDefinition> sorted by key
     */
    public function all(): array
    {
        return $this->modules();
    }

    /**
     * @return array<string, ModuleDefinition>
     */
    private function modules(): array
    {
        if (null !== $this->modules) {
            return $this->modules;
        }

        $modules = [];
        foreach ($this->providers as $provider) {
            $module = $provider->module();
            if (isset($modules[$module->key])) {
                throw new LogicException(\sprintf('Module "%s" is registered twice.', $module->key));
            }

            $modules[$module->key] = $module;
        }

        ksort($modules);

        return $this->modules = $modules;
    }
}
