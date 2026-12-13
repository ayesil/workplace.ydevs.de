<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Logging;

use App\Shared\Infrastructure\Logging\PiiScrubbingProcessor;
use DateTimeImmutable;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class PiiScrubbingProcessorTest extends TestCase
{
    public function testMasksSensitiveKeysAtAnyDepth(): void
    {
        $record = new LogRecord(new DateTimeImmutable(), 'app', Level::Info, 'Login', [
            'password' => 'hunter2',
            'user' => ['email' => 'max@example.test', 'id' => 'u-1'],
            'Authorization' => 'Bearer abc',
            'apiKey' => 'k',
            'count' => 3,
        ]);

        $context = new PiiScrubbingProcessor()($record)->context;

        self::assertSame(PiiScrubbingProcessor::MASK, $context['password']);
        self::assertSame(['email' => PiiScrubbingProcessor::MASK, 'id' => 'u-1'], $context['user']);
        self::assertSame(PiiScrubbingProcessor::MASK, $context['Authorization']);
        self::assertSame(PiiScrubbingProcessor::MASK, $context['apiKey']);
        self::assertSame(3, $context['count']);
    }

    #[DataProvider('freeTexts')]
    public function testMasksPersonalDataInFreeText(string $input, string $expected): void
    {
        self::assertSame($expected, PiiScrubbingProcessor::scrubText($input));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function freeTexts(): iterable
    {
        yield 'email' => ['Invite sent to erika.mustermann@example.test.', 'Invite sent to [redacted].'];
        yield 'iban' => ['Paid to DE89 3704 0044 0532 0130 00 today', 'Paid to [redacted] today'];
        yield 'compact iban' => ['IBAN DE89370400440532013000', 'IBAN [redacted]'];
        yield 'harmless' => ['Queue lag 12 s', 'Queue lag 12 s'];
    }

    public function testKeepsExceptionsForErrorTracking(): void
    {
        $exception = new RuntimeException('boom');
        $record = new LogRecord(new DateTimeImmutable(), 'app', Level::Error, 'x', ['exception' => $exception, 'content' => 'secret text']);

        $context = new PiiScrubbingProcessor()($record)->context;

        self::assertSame($exception, $context['exception']);
        self::assertSame(PiiScrubbingProcessor::MASK, $context['content']);
    }
}
