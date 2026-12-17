<?php

declare(strict_types=1);

namespace App\Tests\Fixtures\Module;

use App\Shared\Application\Module\RequiresModule;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[RequiresModule('probe')]
final readonly class ProbeController
{
    #[Route('/api/v1/probe/items', name: 'api_probe_items', methods: ['GET'])]
    #[IsGranted(ProbeModule::PERMISSION)]
    public function __invoke(): JsonResponse
    {
        return new JsonResponse(['items' => []]);
    }
}
