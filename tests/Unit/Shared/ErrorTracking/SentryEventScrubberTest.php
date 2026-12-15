<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\ErrorTracking;

use App\Shared\Infrastructure\ErrorTracking\SentryEventScrubber;
use App\Shared\Infrastructure\Logging\PiiScrubbingProcessor;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Sentry\Breadcrumb;
use Sentry\Event;
use Sentry\ExceptionDataBag;
use Sentry\Frame;
use Sentry\Stacktrace;
use Sentry\UserDataBag;

final class SentryEventScrubberTest extends TestCase
{
    public function testRemovesPersonalDataBeforeSending(): void
    {
        $event = Event::createEvent();
        $event->setRequest([
            'method' => 'POST',
            'url' => 'https://workplace.test/api/v1/users?email=max@example.test',
            'headers' => ['Cookie' => 'wp_session=secret'],
            'data' => ['password' => 'hunter2'],
        ]);
        $event->setUser(UserDataBag::createFromUserIpAddress('203.0.113.7')->setEmail('max@example.test')->setId('u-1'));
        $event->setMessage('Mail to erika@example.test failed');
        $event->setExceptions([new ExceptionDataBag(new RuntimeException('IBAN DE89370400440532013000 rejected'))]);
        $event->setBreadcrumb([new Breadcrumb(Breadcrumb::LEVEL_INFO, Breadcrumb::TYPE_DEFAULT, 'app', 'login max@example.test', ['token' => 'abc'])]);
        $event->setExtra(['password' => 'x', 'count' => 2]);

        $frame = new Frame('login', 'src/Login.php', 12);
        $frame->setVars(['email' => 'max@example.test', 'password' => 'hunter2']);

        $exceptions = $event->getExceptions();
        $exceptions[0]->setStacktrace(new Stacktrace([$frame]));
        $eventFrame = new Frame('handle', 'src/Kernel.php', 3);
        $eventFrame->setVars(['token' => 'abc']);

        $event->setStacktrace(new Stacktrace([$eventFrame]));

        $result = new SentryEventScrubber()($event);

        self::assertSame(['method' => 'POST', 'url' => 'https://workplace.test/api/v1/users'], $result->getRequest());
        self::assertNull($result->getUser()?->getIpAddress());
        self::assertNull($result->getUser()?->getEmail());
        self::assertSame('u-1', $result->getUser()?->getId());
        self::assertSame('Mail to [redacted] failed', $result->getMessage());
        $exceptions = $result->getExceptions();
        self::assertCount(1, $exceptions);
        self::assertSame('IBAN [redacted] rejected', $exceptions[0]->getValue());
        $breadcrumbs = $result->getBreadcrumbs();
        self::assertCount(1, $breadcrumbs);
        self::assertSame('login [redacted]', $breadcrumbs[0]->getMessage());
        self::assertSame(['token' => PiiScrubbingProcessor::MASK], $breadcrumbs[0]->getMetadata());
        self::assertSame(['password' => PiiScrubbingProcessor::MASK, 'count' => 2], $result->getExtra());
        self::assertSame([], $exceptions[0]->getStacktrace()?->getFrames()[0]->getVars());
        self::assertSame([], $result->getStacktrace()?->getFrames()[0]->getVars());
    }
}
