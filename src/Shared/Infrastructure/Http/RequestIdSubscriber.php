<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use App\Shared\Domain\Id\IdGenerator;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Gives every request an ID for logs, Problem Details and support tickets.
 * An incoming ID is reused only when it has a safe format.
 */
final readonly class RequestIdSubscriber
{
    private const string SAFE_ID = '/^[A-Za-z0-9-]{8,64}$/';

    public function __construct(private IdGenerator $ids)
    {
    }

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 4096)]
    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $incoming = $request->headers->get(RequestId::HEADER);
        $id = null !== $incoming && 1 === preg_match(self::SAFE_ID, $incoming)
            ? $incoming
            : $this->ids->generate()->toRfc4122();

        $request->attributes->set(RequestId::ATTRIBUTE, $id);
    }

    #[AsEventListener(event: KernelEvents::RESPONSE)]
    public function onResponse(ResponseEvent $event): void
    {
        $id = RequestId::of($event->getRequest());
        if (null !== $id) {
            $event->getResponse()->headers->set(RequestId::HEADER, $id);
        }
    }
}
