<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http;

use App\Organisation\Application\Privacy\PrivacyModule;
use App\Shared\Application\Module\Entitlements;
use App\Shared\Application\Privacy\PersonalDataHandlers;
use App\Shared\Application\Privacy\PersonalDataRegistry;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** The personal-data registry of the enabled modules (S03-B17). */
final readonly class PrivacyRegistryController
{
    public function __construct(
        private PersonalDataRegistry $registry,
        private Entitlements $entitlements,
    ) {
    }

    #[Route('/api/v1/privacy/registry', name: 'api_privacy_registry', methods: ['GET'])]
    #[IsGranted(PrivacyModule::REGISTRY_READ)]
    #[OA\Get(summary: 'Personal data stored by the enabled modules', tags: ['Privacy'])]
    #[OA\Response(response: 200, description: 'Fields sorted by module, entity and field.', content: new OA\JsonContent(required: ['items'], properties: [
        new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/PersonalDataField')),
    ]))]
    public function __invoke(): JsonResponse
    {
        $items = [];
        foreach ($this->registry->fields() as $field) {
            $module = strtolower(explode('\\', $field->entity)[1] ?? '');
            if (!$this->entitlements->isEnabled($module)) {
                continue;
            }
            $exemption = PersonalDataHandlers::exemption($field->entity);
            $separator = strrpos($field->entity, '\\');
            $items[] = [
                'module' => $module,
                'entity' => false === $separator ? $field->entity : substr($field->entity, $separator + 1),
                'field' => $field->field,
                'category' => $field->category->value,
                'retention' => $field->retention,
                'exportExemption' => $exemption?->export,
                'erasureExemption' => $exemption?->erasure,
            ];
        }
        usort($items, static fn (array $a, array $b): int => [$a['module'], $a['entity'], $a['field']] <=> [$b['module'], $b['entity'], $b['field']]);

        return new JsonResponse(['items' => $items]);
    }
}
