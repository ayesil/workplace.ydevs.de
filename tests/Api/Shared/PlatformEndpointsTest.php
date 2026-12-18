<?php

declare(strict_types=1);

namespace App\Tests\Api\Shared;

use App\Shared\Infrastructure\Health\HeartbeatStore;
use App\Shared\Infrastructure\Http\SecurityHeadersSubscriber;
use App\Shared\Infrastructure\Outbox\OutboxMessage;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

#[Group('regression')]
#[Group('step-00')]
final class PlatformEndpointsTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
    }

    public function testLivenessIsPublicAndMinimal(): void
    {
        $this->client->request('GET', '/health');

        self::assertResponseIsSuccessful();
        self::assertSame(['status' => 'ok'], $this->json());
        self::assertResponseHeaderSame('Cache-Control', 'no-store, private');
    }

    public function testReadinessIsHiddenWithoutToken(): void
    {
        $this->client->request('GET', '/health/ready');
        self::assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/health/ready', server: ['HTTP_X_HEALTH_TOKEN' => 'wrong']);
        self::assertResponseStatusCodeSame(404);
    }

    public function testReadinessReportsChecksWithToken(): void
    {
        self::getContainer()->get(HeartbeatStore::class)->record(new DateTimeImmutable(), new DateTimeImmutable());
        // Other tests leave rows at the attempt limit on purpose.
        self::getContainer()->get(Connection::class)->executeStatement('DELETE FROM outbox_message WHERE attempts >= ?', [OutboxMessage::MAX_ATTEMPTS]);

        $this->client->request('GET', '/health/ready', server: ['HTTP_X_HEALTH_TOKEN' => 'test-ready-token']);

        self::assertResponseIsSuccessful();
        $body = $this->json();
        self::assertSame('ok', $body['status']);
        self::assertSame(['database' => true, 'storage' => true, 'heartbeat' => true, 'outbox' => true], $body['checks']);
        self::assertIsInt($body['outboxPending']);
    }

    public function testReadinessIsDegradedWhenAnOutboxRowIsStuck(): void
    {
        self::getContainer()->get(HeartbeatStore::class)->record(new DateTimeImmutable(), new DateTimeImmutable());
        self::getContainer()->get(Connection::class)->insert('outbox_message', [
            'id' => Uuid::v7()->toBinary(),
            'type' => 'stuck',
            'payload' => '{}',
            'created_at' => '2026-01-01 00:00:00',
            'attempts' => OutboxMessage::MAX_ATTEMPTS,
        ]);

        $this->client->request('GET', '/health/ready', server: ['HTTP_X_HEALTH_TOKEN' => 'test-ready-token']);

        self::assertResponseStatusCodeSame(503);
        $checks = $this->json()['checks'];
        self::assertIsArray($checks);
        self::assertFalse($checks['outbox']);
    }

    public function testReadinessIsDegradedWhenHeartbeatIsStale(): void
    {
        self::getContainer()->get(HeartbeatStore::class)->record(new DateTimeImmutable('-1 hour'), new DateTimeImmutable('-1 hour'));

        $this->client->request('GET', '/health/ready', server: ['HTTP_X_HEALTH_TOKEN' => 'test-ready-token']);

        self::assertResponseStatusCodeSame(503);
        self::assertSame('degraded', $this->json()['status']);
    }

    public function testCronTickIsHiddenWithoutConfiguredCredentials(): void
    {
        $this->client->request('GET', '/_internal/cron/tick', server: ['HTTPS' => 'on']);

        self::assertResponseStatusCodeSame(404);
    }

    public function testCronTickRejectsInvalidCredentials(): void
    {
        $this->client->request('GET', '/_internal/cron/tick', server: [
            'HTTPS' => 'on',
            'PHP_AUTH_USER' => 'wrong-user',
            'PHP_AUTH_PW' => 'wrong-password',
        ]);

        self::assertResponseStatusCodeSame(404);
    }

    public function testCronTickRunsWithValidCredentialsOverHttps(): void
    {
        $this->client->request('GET', '/_internal/cron/tick', server: [
            'HTTPS' => 'on',
            'PHP_AUTH_USER' => 'test-cron-user',
            'PHP_AUTH_PW' => 'test-cron-password',
        ]);

        self::assertResponseStatusCodeSame(204);
        self::assertStringStartsWith('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));
    }

    public function testCronTickRejectsValidCredentialsOverHttp(): void
    {
        $this->client->request('GET', '/_internal/cron/tick', server: [
            'PHP_AUTH_USER' => 'test-cron-user',
            'PHP_AUTH_PW' => 'test-cron-password',
        ]);

        self::assertResponseStatusCodeSame(404);
    }

    #[DataProvider('problemCases')]
    public function testApiErrorsAreProblemDetails(string $method, string $path, int $status, string $slug): void
    {
        $this->client->request($method, $path);

        self::assertResponseStatusCodeSame($status);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
        $body = $this->json();
        self::assertSame('https://workplace.ydevs.de/problems/'.$slug, $body['type']);
        self::assertSame('problem.'.$slug, $body['translationKey']);
        self::assertSame($status, $body['status']);
        self::assertIsString($body['requestId']);
        self::assertArrayNotHasKey('trace', $body);
    }

    /**
     * @return iterable<string, array{string, string, int, string}>
     */
    public static function problemCases(): iterable
    {
        yield 'unknown api route' => ['GET', '/api/v1/does-not-exist', 404, 'not-found'];
        yield 'api root' => ['GET', '/api', 404, 'not-found'];
        yield 'wrong method' => ['POST', '/health', 405, 'method-not-allowed'];
    }

    public function testClientRoutesServeTheSpaShell(): void
    {
        $this->client->request('GET', '/dashboard/some/deep/link');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'text/html; charset=UTF-8');
        self::assertStringContainsString('<div id="root">', (string) $this->client->getResponse()->getContent());
    }

    /**
     * @param non-empty-string $expectedCsp
     */
    #[DataProvider('headerPaths')]
    public function testSecurityHeadersArePresent(string $path, string $expectedCsp): void
    {
        $this->client->request('GET', $path, server: ['HTTPS' => 'on']);
        $headers = $this->client->getResponse()->headers;

        self::assertStringStartsWith($expectedCsp, (string) $headers->get('Content-Security-Policy'));
        self::assertSame('nosniff', $headers->get('X-Content-Type-Options'));
        self::assertSame('strict-origin-when-cross-origin', $headers->get('Referrer-Policy'));
        self::assertSame(SecurityHeadersSubscriber::PERMISSIONS_POLICY, $headers->get('Permissions-Policy'));
        self::assertSame('DENY', $headers->get('X-Frame-Options'));
        self::assertSame('max-age=31536000; includeSubDomains', $headers->get('Strict-Transport-Security'));
    }

    /**
     * @return iterable<string, array{string, non-empty-string}>
     */
    public static function headerPaths(): iterable
    {
        yield 'html' => ['/', "default-src 'self'; script-src 'self'; style-src 'self' 'nonce-"];
        yield 'api' => ['/health', SecurityHeadersSubscriber::CSP_API];
        yield 'problem' => ['/api/v1/nope', SecurityHeadersSubscriber::CSP_API];
    }

    public function testHtmlStylesNeedTheNonceOfTheResponse(): void
    {
        $nonces = [];
        foreach ([1, 2] as $ignored) {
            $this->client->request('GET', '/login', server: ['HTTPS' => 'on']);
            $csp = (string) $this->client->getResponse()->headers->get('Content-Security-Policy');
            self::assertSame(1, preg_match("/style-src 'self' 'nonce-([A-Za-z0-9+\/=]{22,})'/", $csp, $header));
            self::assertStringContainsString("script-src 'self';", $csp, 'Scripts never get a nonce.');
            self::assertStringNotContainsString('unsafe-inline', $csp);
            $html = (string) $this->client->getResponse()->getContent();
            self::assertStringContainsString('<meta name="csp-nonce" content="'.$header[1].'">', $html);
            $nonces[] = $header[1];
        }

        self::assertNotSame($nonces[0], $nonces[1], 'Every response gets a new nonce.');
    }

    public function testRequestIdIsGeneratedOrSafelyReused(): void
    {
        $this->client->request('GET', '/health', server: ['HTTP_X_REQUEST_ID' => 'abc-12345678']);
        self::assertResponseHeaderSame('X-Request-Id', 'abc-12345678');

        $this->client->request('GET', '/health', server: ['HTTP_X_REQUEST_ID' => "bad\nvalue<script>"]);
        self::assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', (string) $this->client->getResponse()->headers->get('X-Request-Id'));
    }

    /**
     * @return array<string, mixed>
     */
    private function json(): array
    {
        $body = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($body);

        /** @var array<string, mixed> $body */
        return $body;
    }
}
