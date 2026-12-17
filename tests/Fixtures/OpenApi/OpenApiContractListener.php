<?php

declare(strict_types=1);

namespace App\Tests\Fixtures\OpenApi;

use LogicException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Test env only (S01-T09): every successful API response of every test must
 * match `openapi.json`: the path and method are documented, the status code is
 * documented, and a JSON body has the required top-level properties. A
 * mismatch turns the response into a 500 whose detail names the problem.
 */
final class OpenApiContractListener
{
    /** @var array<array-key, mixed>|null */
    private static ?array $spec = null;

    public function __construct(
        #[Autowire('%kernel.project_dir%/openapi.json')]
        private readonly string $specPath,
    ) {
    }

    #[AsEventListener(event: KernelEvents::RESPONSE, priority: -1024)]
    public function onResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        $response = $event->getResponse();
        $path = $request->getPathInfo();
        if (!$event->isMainRequest() || !str_starts_with($path, '/api/v1/') || str_starts_with($path, '/api/v1/probe/') || $response->getStatusCode() >= 300) {
            return;
        }

        $method = $request->getMethod();
        $status = (string) $response->getStatusCode();
        $documented = $this->map($this->map($this->operation($path, strtolower($method)))['responses'] ?? null);
        if (!isset($documented[$status])) {
            throw new LogicException(\sprintf('OpenAPI contract: %s %s does not document status %s.', $method, $path, $status));
        }

        $schema = $this->map($this->map($this->map($this->map($documented[$status])['content'] ?? null)['application/json'] ?? null)['schema'] ?? null);
        if ([] === $schema) {
            return;
        }

        $body = json_decode((string) $response->getContent(), true);
        foreach ($this->map($this->resolve($schema)['required'] ?? null) as $property) {
            if (!\is_string($property) || !\is_array($body) || !\array_key_exists($property, $body)) {
                throw new LogicException(\sprintf('OpenAPI contract: %s %s %s misses a required property.', $method, $path, $status));
            }
        }
    }

    /**
     * @return array<array-key, mixed>
     */
    private function operation(string $path, string $method): array
    {
        foreach ($this->map($this->spec()['paths'] ?? null) as $template => $operations) {
            $pattern = '#^'.preg_replace('#\\\{[^/]+\\\}#', '[^/]+', preg_quote((string) $template, '#')).'$#';
            $operation = $this->map($this->map($operations)[$method] ?? null);
            if (1 === preg_match($pattern, $path) && [] !== $operation) {
                return $operation;
            }
        }

        throw new LogicException(\sprintf('OpenAPI contract: %s %s is not documented.', strtoupper($method), $path));
    }

    /**
     * @param array<array-key, mixed> $schema
     *
     * @return array<array-key, mixed>
     */
    private function resolve(array $schema): array
    {
        $ref = $schema['$ref'] ?? null;
        if (!\is_string($ref)) {
            return $schema;
        }

        $schemas = $this->map($this->map($this->spec()['components'] ?? null)['schemas'] ?? null);

        return $this->map($schemas[substr($ref, \strlen('#/components/schemas/'))] ?? null);
    }

    /**
     * @return array<array-key, mixed>
     */
    private function spec(): array
    {
        return self::$spec ??= $this->map(json_decode((string) file_get_contents($this->specPath), true, 512, \JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<array-key, mixed>
     */
    private function map(mixed $value): array
    {
        return \is_array($value) ? $value : [];
    }
}
