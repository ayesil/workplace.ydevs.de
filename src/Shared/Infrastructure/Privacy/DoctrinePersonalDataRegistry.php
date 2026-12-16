<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Privacy;

use App\Shared\Application\Privacy\PersonalDataField;
use App\Shared\Application\Privacy\PersonalDataRegistry;
use App\Shared\Domain\Privacy\PersonalData;
use App\Shared\Domain\Tenancy\TenantOwned;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * Reads #[PersonalData] tags from every mapped entity.
 */
#[AsAlias(PersonalDataRegistry::class)]
final readonly class DoctrinePersonalDataRegistry implements PersonalDataRegistry
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function fields(): array
    {
        $fields = [];
        foreach ($this->entityManager->getMetadataFactory()->getAllMetadata() as $metadata) {
            $class = $metadata->getReflectionClass();
            foreach ($class->getProperties() as $property) {
                foreach ($property->getAttributes(PersonalData::class) as $attribute) {
                    $tag = $attribute->newInstance();
                    $fields[] = new PersonalDataField($class->getName(), $property->getName(), $tag->category, $tag->retention, $class->implementsInterface(TenantOwned::class));
                }
            }
        }

        usort($fields, static fn (PersonalDataField $a, PersonalDataField $b): int => [$a->entity, $a->field] <=> [$b->entity, $b->field]);

        return $fields;
    }
}
