<?php

declare(strict_types=1);

namespace App\Tenant\Application\Settings;

use App\Identity\Application\Api\SecurityPolicy;
use App\Identity\Application\Api\SecurityPolicyProvider;
use App\Identity\Application\Api\SessionPolicy;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Tenancy\TenantId;
use App\Tenant\Domain\Setting\TenantSetting;
use App\Tenant\Domain\Setting\TenantSettingRepository;
use InvalidArgumentException;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Typed access to the setting `security_policy` (S01-B10). A tenant without
 * the setting gets the platform defaults. A stored value that fails
 * validation also falls back to the defaults and is logged, so a broken row
 * cannot weaken the policy or lock everyone out.
 */
#[AsAlias(SecurityPolicyProvider::class)]
final class TenantSecurityPolicy implements SecurityPolicyProvider, ResetInterface
{
    public const string SETTING = 'security_policy';

    /** @var array<string, SecurityPolicy> Read once per request; the session check runs on every request. */
    private array $loaded = [];

    public function __construct(
        private readonly TenantSettingRepository $settings,
        private readonly TenantContext $tenantContext,
        private readonly IdGenerator $ids,
        private readonly ClockInterface $clock,
        private readonly LoggerInterface $logger,
        private readonly AuditLog $audit,
    ) {
    }

    public function forTenant(TenantId $tenant): SecurityPolicy
    {
        return $this->loaded[$tenant->toString()] ??= $this->tenantContext->runAsTenant($tenant, function () use ($tenant): SecurityPolicy {
            $setting = $this->settings->find(self::SETTING);
            if (!$setting instanceof TenantSetting) {
                return new SecurityPolicy();
            }

            try {
                return self::fromArray($setting->value());
            } catch (InvalidArgumentException $invalidArgumentException) {
                $this->logger->error('Invalid tenant security policy, using the defaults.', ['tenant' => $tenant->toString(), 'error' => $invalidArgumentException->getMessage()]);

                return new SecurityPolicy();
            }
        });
    }

    /**
     * Stores $policy for $tenant. The caller must run inside a transaction.
     */
    public function save(TenantId $tenant, SecurityPolicy $policy): void
    {
        $this->tenantContext->runAsTenant($tenant, function () use ($tenant, $policy): void {
            $value = self::toArray($policy);
            $setting = $this->settings->find(self::SETTING);
            if ($setting instanceof TenantSetting) {
                $setting->change($value, $this->clock->now());
            } else {
                $this->settings->add(new TenantSetting($this->ids->generate(), $tenant, self::SETTING, $value, $this->clock->now()));
            }

            $this->audit->record(AuditAction::SecurityPolicyChanged, $value, chain: $tenant);
        });
        unset($this->loaded[$tenant->toString()]);
    }

    public function reset(): void
    {
        $this->loaded = [];
    }

    /**
     * @return array<string, bool|int>
     */
    public static function toArray(SecurityPolicy $policy): array
    {
        return [
            'sessionIdleMinutes' => $policy->session->idleMinutes,
            'sessionAbsoluteMinutes' => $policy->session->absoluteMinutes,
            'breachedPasswordCheck' => $policy->breachedPasswordCheck,
            'mfaRequiredForAdmins' => $policy->mfaRequiredForAdmins,
        ];
    }

    /**
     * @param array<string, bool|int|string|null> $value
     *
     * @throws InvalidArgumentException
     */
    public static function fromArray(array $value): SecurityPolicy
    {
        $idle = $value['sessionIdleMinutes'] ?? SessionPolicy::DEFAULT_IDLE_MINUTES;
        $absolute = $value['sessionAbsoluteMinutes'] ?? SessionPolicy::DEFAULT_ABSOLUTE_MINUTES;
        $breach = $value['breachedPasswordCheck'] ?? true;
        $mfa = $value['mfaRequiredForAdmins'] ?? false;
        if (!\is_int($idle) || !\is_int($absolute) || !\is_bool($breach) || !\is_bool($mfa)) {
            throw new InvalidArgumentException('The security policy has a value of the wrong type.');
        }

        return new SecurityPolicy(new SessionPolicy($idle, $absolute), $breach, $mfa);
    }
}
