<?php

declare(strict_types=1);

namespace App\Shared\UI\Http\ProblemDetails;

use App\Shared\Application\Problem\ProblemAware;
use App\Shared\Application\Problem\ProblemExtensions;
use App\Shared\Application\Problem\RetryAfter;
use App\Shared\Domain\Exception\InvalidIdentifier;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Infrastructure\Http\CsrfTokenInvalid;
use App\Shared\Infrastructure\Http\RequestId;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Turns every exception on JSON routes (/api, /health) into Problem Details.
 * Stack traces and exception messages of non-HTTP errors are never exposed.
 */
final readonly class ProblemDetailsListener
{
    private const array SLUGS = [
        400 => ['bad-request', 'Bad request'],
        401 => ['unauthenticated', 'Authentication required'],
        403 => ['forbidden', 'Access denied'],
        404 => ['not-found', 'Resource not found'],
        405 => ['method-not-allowed', 'Method not allowed'],
        409 => ['conflict', 'Conflict'],
        413 => ['payload-too-large', 'Payload too large'],
        415 => ['unsupported-media-type', 'Unsupported media type'],
        422 => ['validation-failed', 'Validation failed'],
        429 => ['too-many-requests', 'Too many requests'],
        503 => ['service-unavailable', 'Service unavailable'],
    ];

    public function __construct(
        private LoggerInterface $logger,
        #[Autowire(param: 'kernel.debug')]
        private bool $debug,
    ) {
    }

    public static function isJsonRoute(Request $request): bool
    {
        $path = $request->getPathInfo();

        return str_starts_with($path, '/api/') || '/api' === $path || str_starts_with($path, '/health');
    }

    #[AsEventListener(event: KernelEvents::EXCEPTION, priority: 0)]
    public function onException(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        if (!self::isJsonRoute($request)) {
            return;
        }

        $throwable = $event->getThrowable();
        $status = match (true) {
            $throwable instanceof HttpExceptionInterface => $throwable->getStatusCode(),
            $throwable instanceof ProblemAware => $throwable->problemStatus(),
            // Unknown, malformed and other tenants' IDs all look the same (ADR-0005).
            $throwable instanceof ResourceNotFound, $throwable instanceof InvalidIdentifier => 404,
            default => 500,
        };
        [$slug, $title] = self::SLUGS[$status] ?? ($status >= 500 ? ['internal-error', 'Internal error'] : ['error', 'Error']);
        if ($throwable instanceof CsrfTokenInvalid) {
            [$slug, $title] = ['csrf-token-invalid', 'CSRF token missing or invalid'];
        }

        if ($throwable instanceof ProblemAware) {
            [$slug, $title] = [$throwable->problemSlug(), $throwable->problemTitle()];
        }

        $violations = [];
        $previous = $throwable->getPrevious();
        if ($previous instanceof ValidationFailedException) {
            $status = 422;
            [$slug, $title] = self::SLUGS[422];
            foreach ($previous->getViolations() as $violation) {
                $violations[] = $this->violation($violation);
            }
        }

        if ($status >= 500) {
            $this->logger->error('Unhandled exception on JSON route', ['exception' => $throwable]);
        }

        $detail = null;
        if ($this->debug && $status >= 500) {
            $detail = $throwable::class.': '.$throwable->getMessage();
        }

        $problem = new ProblemDetails(
            status: $status,
            slug: $slug,
            title: $title,
            detail: $detail,
            instance: $request->getPathInfo(),
            requestId: RequestId::of($request),
            violations: $violations,
            extensions: $throwable instanceof ProblemExtensions ? $throwable->problemExtensions() : [],
        );

        $headers = ['Content-Type' => ProblemDetails::CONTENT_TYPE];
        if ($throwable instanceof HttpExceptionInterface) {
            $headers += array_intersect_key($throwable->getHeaders(), ['Allow' => true, 'Retry-After' => true]);
        }

        if ($throwable instanceof RetryAfter) {
            $headers['Retry-After'] = (string) $throwable->retryAfterSeconds();
        }

        $event->setResponse(new JsonResponse($problem->toArray(), $status, $headers));
    }

    /**
     * @return array{field: string, translationKey: string, message: string}
     */
    private function violation(ConstraintViolationInterface $violation): array
    {
        $template = $violation->getMessageTemplate();

        return [
            'field' => $violation->getPropertyPath(),
            'translationKey' => str_starts_with($template, 'validation.') ? $template : 'validation.invalid',
            'message' => (string) $violation->getMessage(),
        ];
    }
}
