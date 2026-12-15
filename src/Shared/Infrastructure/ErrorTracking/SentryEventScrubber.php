<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\ErrorTracking;

use App\Shared\Infrastructure\Logging\PiiScrubbingProcessor;
use Sentry\Breadcrumb;
use Sentry\Event;
use Sentry\Stacktrace;
use Sentry\UserDataBag;

/**
 * `before_send` hook for Sentry: removes personal data before an event leaves
 * the server (golden rules G13, G14; docs/01-rules/02-backend-rules.md §8).
 * Only the request method and path are kept; query strings, headers, cookies,
 * bodies and the user's IP address are dropped. Stack frame arguments are
 * removed, because PHP records them unless `zend.exception_ignore_args` is on.
 */
final class SentryEventScrubber
{
    public function __invoke(Event $event): Event
    {
        $request = $event->getRequest();
        $url = $request['url'] ?? null;
        $event->setRequest(array_filter([
            'method' => $request['method'] ?? null,
            'url' => \is_string($url) ? strtok($url, '?') : null,
        ], static fn (mixed $value): bool => \is_string($value) && '' !== $value));

        $user = $event->getUser();
        if ($user instanceof UserDataBag) {
            $user->setIpAddress(null);
            $user->setEmail(null);
            $user->setUsername(null);
        }

        $message = $event->getMessage();
        if (null !== $message) {
            $event->setMessage(PiiScrubbingProcessor::scrubText($message));
        }

        foreach ($event->getExceptions() as $exception) {
            $exception->setValue(PiiScrubbingProcessor::scrubText($exception->getValue()));
            $this->removeFrameArguments($exception->getStacktrace());
        }

        $this->removeFrameArguments($event->getStacktrace());

        $event->setBreadcrumb(array_map(
            static fn (Breadcrumb $breadcrumb): Breadcrumb => new Breadcrumb(
                $breadcrumb->getLevel(),
                $breadcrumb->getType(),
                $breadcrumb->getCategory(),
                null === $breadcrumb->getMessage() ? null : PiiScrubbingProcessor::scrubText($breadcrumb->getMessage()),
                self::scrubMetadata($breadcrumb->getMetadata()),
                $breadcrumb->getTimestamp(),
            ),
            $event->getBreadcrumbs(),
        ));

        $event->setExtra(self::scrubMetadata($event->getExtra()));

        return $event;
    }

    private function removeFrameArguments(?Stacktrace $stacktrace): void
    {
        foreach ($stacktrace?->getFrames() ?? [] as $frame) {
            $frame->setVars([]);
        }
    }

    /**
     * @param array<string, mixed> $metadata
     *
     * @return array<string, mixed>
     */
    private static function scrubMetadata(array $metadata): array
    {
        $scrubbed = [];
        foreach (PiiScrubbingProcessor::scrubArray($metadata) as $key => $value) {
            $scrubbed[(string) $key] = $value;
        }

        return $scrubbed;
    }
}
