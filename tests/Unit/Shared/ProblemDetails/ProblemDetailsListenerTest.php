<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\ProblemDetails;

use App\Shared\Domain\Exception\InvalidIdentifier;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Infrastructure\Http\RequestId;
use App\Shared\UI\Http\ProblemDetails\ProblemDetailsListener;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Throwable;

final class ProblemDetailsListenerTest extends TestCase
{
    public function testValidationErrorsBecome422WithFieldPaths(): void
    {
        $violations = new ConstraintViolationList([
            new ConstraintViolation('Too short', 'validation.too_short', [], null, 'name', 'a'),
            new ConstraintViolation('Invalid', 'This value is not valid.', [], null, 'email', 'x'),
        ]);
        $exception = new UnprocessableEntityHttpException('', new ValidationFailedException(null, $violations));

        $body = $this->handle($exception, debug: false);

        self::assertSame(422, $body['status']);
        self::assertSame('problem.validation-failed', $body['translationKey']);
        self::assertSame('req-1', $body['requestId']);
        self::assertSame([
            ['field' => 'name', 'translationKey' => 'validation.too_short', 'message' => 'Too short'],
            ['field' => 'email', 'translationKey' => 'validation.invalid', 'message' => 'Invalid'],
        ], $body['violations']);
    }

    public function testServerErrorsNeverExposeTheMessageInProduction(): void
    {
        $body = $this->handle(new RuntimeException('SQLSTATE secret details'), debug: false);

        self::assertSame(500, $body['status']);
        self::assertSame('problem.internal-error', $body['translationKey']);
        self::assertArrayNotHasKey('detail', $body);
        self::assertStringNotContainsString('SQLSTATE', (string) json_encode($body));
    }

    public function testNotFoundAndMalformedIdsBecome404(): void
    {
        foreach ([ResourceNotFound::of('Note'), InvalidIdentifier::forType('TenantId')] as $exception) {
            $body = $this->handle($exception, debug: true);

            self::assertSame(404, $body['status']);
            self::assertSame('problem.not-found', $body['translationKey']);
            self::assertArrayNotHasKey('detail', $body);
        }
    }

    public function testNonJsonRoutesAreLeftToTheFramework(): void
    {
        $event = $this->event(new RuntimeException('x'), '/dashboard');
        new ProblemDetailsListener(new NullLogger(), false)->onException($event);

        self::assertNull($event->getResponse());
    }

    /**
     * @return array<string, mixed>
     */
    private function handle(Throwable $throwable, bool $debug): array
    {
        $event = $this->event($throwable, '/api/v1/things');
        new ProblemDetailsListener(new NullLogger(), $debug)->onException($event);

        $response = $event->getResponse();
        self::assertNotNull($response);
        self::assertSame('application/problem+json', $response->headers->get('Content-Type'));

        $body = json_decode((string) $response->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($body);

        /** @var array<string, mixed> $body */
        return $body;
    }

    private function event(Throwable $throwable, string $path): ExceptionEvent
    {
        $request = Request::create($path);
        $request->attributes->set(RequestId::ATTRIBUTE, 'req-1');

        $kernel = self::createStub(HttpKernelInterface::class);

        return new ExceptionEvent($kernel, $request, HttpKernelInterface::MAIN_REQUEST, $throwable);
    }
}
