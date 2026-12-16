<?php

declare(strict_types=1);

namespace App\Tenant\Domain;

use App\Shared\Domain\Event\EventRecording;
use App\Shared\Domain\Event\RecordsEvents;
use App\Shared\Domain\Tenancy\PlatformScoped;
use App\Shared\Domain\Tenancy\TenantId;
use App\Tenant\Domain\Event\TenantCreated;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;
use Symfony\Component\Uid\Uuid;

/**
 * One customer company (S01-B09). Created only through the controlled console
 * path until self-service signup exists (Step 29).
 */
#[ORM\Entity]
#[ORM\Table(name: 'tenant')]
#[ORM\UniqueConstraint(name: 'uniq_tenant_slug', columns: ['slug'])]
#[PlatformScoped(reason: 'The tenant is the root of tenant isolation.')]
class Tenant implements RecordsEvents
{
    use EventRecording;

    public const string DEFAULT_COUNTRY = 'DE';

    public const string DEFAULT_LOCALE = 'de-DE';

    public const string DEFAULT_TIMEZONE = 'Europe/Berlin';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(length: 40)]
    private string $slug;

    #[ORM\Column(length: 160)]
    private string $name;

    #[ORM\Column(length: 2)]
    private string $country;

    #[ORM\Column(length: 64)]
    private string $timezone;

    #[ORM\Column(length: 20, enumType: TenantStatus::class)]
    private TenantStatus $status = TenantStatus::Active;

    public function __construct(
        TenantId $id,
        TenantSlug $slug,
        string $name,
        #[ORM\Column]
        private DateTimeImmutable $createdAt,
        string $country = self::DEFAULT_COUNTRY,
        #[ORM\Column(length: 10)]
        private string $locale = self::DEFAULT_LOCALE,
        string $timezone = self::DEFAULT_TIMEZONE,
    ) {
        $name = trim($name);
        if ('' === $name || mb_strlen($name) > 160) {
            throw new InvalidArgumentException('The tenant name must have 1 to 160 characters.');
        }
        if (1 !== preg_match('/^[A-Z]{2}$/', $country)) {
            throw new InvalidArgumentException('The country must be an ISO 3166-1 alpha-2 code.');
        }
        if (!\in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
            throw new InvalidArgumentException('The time zone is not a valid IANA identifier.');
        }

        $this->id = $id->uuid();
        $this->slug = $slug->value;
        $this->name = $name;
        $this->country = $country;
        $this->timezone = $timezone;

        $this->recordThat(new TenantCreated($id, $slug->value, $createdAt));
    }

    public function id(): TenantId
    {
        return TenantId::fromUuid($this->id);
    }

    public function slug(): TenantSlug
    {
        return TenantSlug::fromString($this->slug);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function country(): string
    {
        return $this->country;
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function timezone(): string
    {
        return $this->timezone;
    }

    public function status(): TenantStatus
    {
        return $this->status;
    }

    public function isActive(): bool
    {
        return TenantStatus::Active === $this->status;
    }

    public function suspend(): void
    {
        $this->status = TenantStatus::Suspended;
    }

    public function reactivate(): void
    {
        $this->status = TenantStatus::Active;
    }
}
