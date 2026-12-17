<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use App\Shared\Application\Module\Entitlements;
use App\Shared\Application\Module\RequiresModule;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/** Runs before `#[IsGranted]`, so a disabled module looks absent even to members without permission. */
final readonly class RequiresModuleListener
{
    public function __construct(private Entitlements $entitlements)
    {
    }

    #[AsEventListener(event: KernelEvents::CONTROLLER, priority: 0)]
    public function onController(ControllerEvent $event): void
    {
        foreach ($event->getAttributes(RequiresModule::class) as $attribute) {
            if (!$this->entitlements->isEnabled($attribute->module)) {
                throw new NotFoundHttpException();
            }
        }
    }
}
