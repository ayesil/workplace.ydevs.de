<?php

declare(strict_types=1);

namespace App\Tenant\Application\Entitlement;

use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Module\Entitlements;
use App\Shared\Application\Module\ModuleDefinition;
use App\Shared\Application\Module\ModuleRegistry;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Id\IdGenerator;
use App\Tenant\Domain\Entitlement\ModuleEntitlement;
use App\Tenant\Domain\Entitlement\ModuleEntitlementRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Module switches of the current tenant (S01-B28). Kernel modules are always
 * on; unknown keys are off. Cached for the request only.
 */
#[AsAlias(Entitlements::class)]
final class TenantEntitlements implements Entitlements, ResetInterface
{
    /** @var array<string, list<string>> tenant ID => enabled module keys */
    private array $enabled = [];

    public function __construct(
        private readonly ModuleRegistry $modules,
        private readonly ModuleEntitlementRepository $entitlements,
        private readonly TenantContext $tenantContext,
        private readonly TransactionRunner $transactions,
        private readonly IdGenerator $ids,
        private readonly ClockInterface $clock,
        private readonly AuditLog $audit,
    ) {
    }

    public function isEnabled(string $module): bool
    {
        return \in_array($module, $this->enabledModules(), true);
    }

    public function enabledModules(): array
    {
        if (!$this->tenantContext->hasTenant()) {
            return [];
        }

        $tenant = $this->tenantContext->tenantId()->toString();
        if (isset($this->enabled[$tenant])) {
            return $this->enabled[$tenant];
        }

        $stored = [];
        foreach ($this->entitlements->all() as $entitlement) {
            $stored[$entitlement->module()] = $entitlement->isEnabled();
        }

        $enabled = [];
        foreach ($this->modules->all() as $module) {
            if ($module->kernel || true === ($stored[$module->key] ?? false)) {
                $enabled[] = $module->key;
            }
        }

        return $this->enabled[$tenant] = $enabled;
    }

    /**
     * @param array<string, bool> $changes module key => enabled
     *
     * @throws EntitlementProblem
     */
    public function change(array $changes): void
    {
        foreach ($changes as $key => $enabled) {
            if (!$this->modules->has($key)) {
                throw EntitlementProblem::unknownModule();
            }

            if ($this->modules->get($key)->kernel && !$enabled) {
                throw EntitlementProblem::kernelModule();
            }
        }
        $this->assertDependencies($changes);

        $this->transactions->run(function () use ($changes): void {
            $now = $this->clock->now();
            foreach ($changes as $key => $enabled) {
                if ($this->modules->get($key)->kernel) {
                    continue;
                }

                $entitlement = $this->entitlements->find($key);
                if (!$entitlement instanceof ModuleEntitlement) {
                    $entitlement = new ModuleEntitlement($this->ids->generate(), $this->tenantContext->tenantId(), $key, $now);
                    $this->entitlements->add($entitlement);
                }

                if ($entitlement->isEnabled() !== $enabled) {
                    $this->audit->record(AuditAction::EntitlementChanged, ['module' => $key, 'enabled' => $enabled]);
                }

                $entitlement->change($enabled, $now);
            }
        });
        $this->enabled = [];
    }

    /**
     * @return list<array{module: string, kernel: bool, enabled: bool, dependencies: list<string>}>
     */
    public function overview(): array
    {
        return array_values(array_map(fn (ModuleDefinition $module): array => [
            'module' => $module->key,
            'kernel' => $module->kernel,
            'enabled' => $this->isEnabled($module->key),
            'dependencies' => $module->dependencies,
        ], $this->modules->all()));
    }

    /**
     * The state after $changes must be consistent: every enabled module has
     * its dependencies enabled (S03-B12).
     *
     * @param array<string, bool> $changes
     *
     * @throws EntitlementProblem
     */
    private function assertDependencies(array $changes): void
    {
        $after = [];
        foreach ($this->modules->all() as $module) {
            $after[$module->key] = $changes[$module->key] ?? $this->isEnabled($module->key);
        }
        foreach ($this->modules->all() as $module) {
            if (!$after[$module->key]) {
                continue;
            }
            foreach ($module->dependencies as $dependency) {
                if (($after[$dependency] ?? false) === true) {
                    continue;
                }
                // Name the cause the admin acted on: the module switched off, or the dependency to switch on first.
                if (false === ($changes[$dependency] ?? null)) {
                    throw EntitlementProblem::requiredBy($module->key);
                }

                throw EntitlementProblem::dependencyMissing($dependency);
            }
        }
    }

    public function reset(): void
    {
        $this->enabled = [];
    }
}
