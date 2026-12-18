<?php

declare(strict_types=1);

namespace App\Tenant\Application\Branding;

use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Tenancy\TenantId;
use App\Tenant\Domain\Branding\AccentColour;
use App\Tenant\Domain\Branding\ThemePreset;
use App\Tenant\Domain\Setting\TenantSetting;
use App\Tenant\Domain\Setting\TenantSettingRepository;
use InvalidArgumentException;
use League\Flysystem\FilesystemOperator;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Tenant branding (S02-B01): default theme preset, accent colour and logo.
 * Stored in the tenant setting `branding`; the logo file lives in the
 * default storage (local until Files arrives in Step 04, S3 from Step 13).
 */
final readonly class TenantBranding
{
    public const string SETTING = 'branding';

    public function __construct(
        private TenantSettingRepository $settings,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private IdGenerator $ids,
        private ClockInterface $clock,
        private AuditLog $audit,
        private LogoSanitiser $sanitiser,
        #[Autowire(service: 'default.storage')]
        private FilesystemOperator $storage,
    ) {
    }

    /** Branding of the current tenant. */
    public function current(): Branding
    {
        return $this->read();
    }

    /** Branding of any tenant, for its public login page. */
    public function ofTenant(TenantId $tenant): Branding
    {
        return $this->tenantContext->runAsTenant($tenant, $this->read(...));
    }

    /**
     * @throws BrandingProblem
     */
    public function update(string $preset, ?string $accentColour): Branding
    {
        $theme = ThemePreset::tryFrom($preset) ?? throw BrandingProblem::unknownPreset();
        $accent = null;
        if (null !== $accentColour) {
            try {
                $accent = AccentColour::fromHex($accentColour);
            } catch (InvalidArgumentException) {
                throw BrandingProblem::contrast(AccentColour::fromHex('#0F6E8C'));
            }
            if (!$accent->isAccessible()) {
                throw BrandingProblem::contrast($accent->suggestion());
            }
        }

        return $this->transactions->run(function () use ($theme, $accent): Branding {
            $before = $this->read();
            $after = new Branding($theme, $accent, $before->logo);
            $this->write($after);
            $this->audit->record(AuditAction::BrandingUpdated, [
                'oldPreset' => $before->preset->value,
                'newPreset' => $theme->value,
                'oldAccentColour' => $before->accentColour?->hex,
                'newAccentColour' => $accent?->hex,
                'logoChanged' => false,
            ]);

            return $after;
        });
    }

    /**
     * @throws BrandingProblem
     */
    public function replaceLogo(string $content): Branding
    {
        $logo = $this->sanitiser->sanitise($content);
        $tenant = $this->tenantContext->tenantId();
        $this->storage->write(self::path($tenant), $logo['content']);

        return $this->transactions->run(function () use ($logo): Branding {
            $before = $this->read();
            $after = new Branding($before->preset, $before->accentColour, new BrandingLogo($logo['mime'], substr(hash('sha256', $logo['content']), 0, 16)));
            $this->write($after);
            $this->auditLogoChange($before);

            return $after;
        });
    }

    public function removeLogo(): Branding
    {
        $tenant = $this->tenantContext->tenantId();

        return $this->transactions->run(function () use ($tenant): Branding {
            $before = $this->read();
            $after = new Branding($before->preset, $before->accentColour, null);
            $this->write($after);
            $this->storage->delete(self::path($tenant));
            $this->auditLogoChange($before);

            return $after;
        });
    }

    /**
     * @return array{content: string, mime: string}|null
     */
    public function logo(TenantId $tenant): ?array
    {
        $logo = $this->tenantContext->runAsTenant($tenant, $this->read(...))->logo;
        if (!$logo instanceof BrandingLogo || !$this->storage->fileExists(self::path($tenant))) {
            return null;
        }

        return ['content' => $this->storage->read(self::path($tenant)), 'mime' => $logo->mime];
    }

    private function auditLogoChange(Branding $before): void
    {
        $this->audit->record(AuditAction::BrandingUpdated, [
            'oldPreset' => $before->preset->value,
            'newPreset' => $before->preset->value,
            'oldAccentColour' => $before->accentColour?->hex,
            'newAccentColour' => $before->accentColour?->hex,
            'logoChanged' => true,
        ]);
    }

    private static function path(TenantId $tenant): string
    {
        return 'branding/'.$tenant->toString().'/logo';
    }

    private function read(): Branding
    {
        $value = $this->settings->find(self::SETTING)?->value() ?? [];
        $preset = \is_string($value['preset'] ?? null) ? ThemePreset::tryFrom($value['preset']) : null;
        $accent = $value['accentColour'] ?? null;
        $mime = $value['logoMime'] ?? null;
        $version = $value['logoVersion'] ?? null;

        return new Branding(
            $preset ?? ThemePreset::CalmTeal,
            \is_string($accent) && 1 === preg_match('/^#[0-9A-F]{6}$/', $accent) ? AccentColour::fromHex($accent) : null,
            \is_string($mime) && \is_string($version) ? new BrandingLogo($mime, $version) : null,
        );
    }

    private function write(Branding $branding): void
    {
        $value = [
            'preset' => $branding->preset->value,
            'accentColour' => $branding->accentColour?->hex,
            'logoMime' => $branding->logo?->mime,
            'logoVersion' => $branding->logo?->version,
        ];
        $setting = $this->settings->find(self::SETTING);
        if ($setting instanceof TenantSetting) {
            $setting->change($value, $this->clock->now());
        } else {
            $this->settings->add(new TenantSetting($this->ids->generate(), $this->tenantContext->tenantId(), self::SETTING, $value, $this->clock->now()));
        }
    }
}
