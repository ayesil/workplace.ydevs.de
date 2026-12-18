<?php

declare(strict_types=1);

namespace App\Shared\UI\Http\ProblemDetails;

/**
 * RFC 9457 Problem Details. `translationKey` lets the SPA show a localised
 * message; `title` is a stable English fallback, never a raw exception message.
 */
final readonly class ProblemDetails
{
    public const string CONTENT_TYPE = 'application/problem+json';

    private const string TYPE_BASE = 'https://workplace.ydevs.de/problems/';

    /**
     * @param list<array{field: string, translationKey: string, message: string}> $violations
     */
    public function __construct(
        public int $status,
        public string $slug,
        public string $title,
        public ?string $detail = null,
        public ?string $instance = null,
        public ?string $requestId = null,
        public array $violations = [],
        /** @var array<string, scalar> RFC 9457 extension members */
        public array $extensions = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter($this->extensions + [
            'type' => self::TYPE_BASE.$this->slug,
            'title' => $this->title,
            'status' => $this->status,
            'detail' => $this->detail,
            'instance' => $this->instance,
            'requestId' => $this->requestId,
            'translationKey' => 'problem.'.$this->slug,
            'violations' => [] === $this->violations ? null : $this->violations,
        ], static fn (mixed $value): bool => null !== $value);
    }
}
