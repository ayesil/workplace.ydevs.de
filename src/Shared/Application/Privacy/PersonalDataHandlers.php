<?php

declare(strict_types=1);

namespace App\Shared\Application\Privacy;

use App\Shared\Domain\Privacy\PrivacyExemption;
use ReflectionClass;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/** All exporters and erasers, and the check that they cover the registry (S03-B19, S03-T03). */
final readonly class PersonalDataHandlers
{
    /** @var list<PersonalDataExporter> */
    private array $exporters;

    /** @var list<PersonalDataEraser> */
    private array $erasers;

    /**
     * @param iterable<PersonalDataExporter> $exporters
     * @param iterable<PersonalDataEraser>   $erasers
     */
    public function __construct(
        private PersonalDataRegistry $registry,
        #[AutowireIterator(PersonalDataExporter::class)]
        iterable $exporters,
        #[AutowireIterator(PersonalDataEraser::class)]
        iterable $erasers,
    ) {
        $this->exporters = array_values([...$exporters]);
        $erasers = array_values([...$erasers]);
        usort($erasers, static fn (PersonalDataEraser $a, PersonalDataEraser $b): int => $a->order() <=> $b->order());
        $this->erasers = $erasers;
    }

    /**
     * @return list<PersonalDataExporter>
     */
    public function exporters(): array
    {
        return $this->exporters;
    }

    /**
     * @return list<PersonalDataEraser> in run order
     */
    public function erasers(): array
    {
        return $this->erasers;
    }

    /**
     * Entities with `#[PersonalData]` fields that no exporter or eraser
     * covers and that carry no `#[PrivacyExemption]` for it.
     *
     * @return array{export: list<string>, erasure: list<string>}
     */
    public function gaps(): array
    {
        $exported = array_merge(...array_map(static fn (PersonalDataExporter $exporter): array => $exporter->covers(), $this->exporters));
        $erased = array_merge(...array_map(static fn (PersonalDataEraser $eraser): array => $eraser->covers(), $this->erasers));
        $gaps = ['export' => [], 'erasure' => []];
        foreach (array_unique(array_map(static fn (PersonalDataField $field): string => $field->entity, $this->registry->fields())) as $entity) {
            $exemption = self::exemption($entity);
            if (!\in_array($entity, $exported, true) && null === $exemption?->export) {
                $gaps['export'][] = $entity;
            }
            if (!\in_array($entity, $erased, true) && null === $exemption?->erasure) {
                $gaps['erasure'][] = $entity;
            }
        }

        return $gaps;
    }

    public static function exemption(string $entity): ?PrivacyExemption
    {
        if (!class_exists($entity)) {
            return null;
        }
        $attributes = new ReflectionClass($entity)->getAttributes(PrivacyExemption::class);

        return [] === $attributes ? null : $attributes[0]->newInstance();
    }
}
