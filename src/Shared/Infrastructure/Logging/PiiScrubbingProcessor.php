<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Logging;

use Monolog\Attribute\AsMonologProcessor;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;
use Throwable;

/**
 * Removes secrets and personal data from log records (golden rules G13, G14).
 * Sensitive keys are masked at any depth; e-mail addresses and IBANs are
 * masked inside free text.
 */
#[AsMonologProcessor]
final class PiiScrubbingProcessor implements ProcessorInterface
{
    public const string MASK = '[redacted]';

    private const string SENSITIVE_KEY = '/(pass(word)?|secret|token|authorization|cookie|api[_-]?key|iban|bic|body|content|prompt|salary|birth|phone|address|email)/i';

    private const string EMAIL = '/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i';

    private const string IBAN = '/\b[A-Z]{2}\d{2}(?:\s?[A-Z0-9]{4}){3,7}(?:\s?[A-Z0-9]{1,4})?\b/';

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(
            message: self::scrubText($record->message),
            context: self::scrubArray($record->context),
            extra: self::scrubArray($record->extra),
        );
    }

    public static function scrubText(string $text): string
    {
        return (string) preg_replace([self::EMAIL, self::IBAN], self::MASK, $text);
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @return array<array-key, mixed>
     */
    public static function scrubArray(array $data): array
    {
        foreach ($data as $key => $value) {
            if (\is_string($key) && 1 === preg_match(self::SENSITIVE_KEY, $key) && !$value instanceof Throwable) {
                $data[$key] = self::MASK;
            } elseif (\is_array($value)) {
                $data[$key] = self::scrubArray($value);
            } elseif (\is_string($value)) {
                $data[$key] = self::scrubText($value);
            }
        }

        return $data;
    }
}
