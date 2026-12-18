<?php

declare(strict_types=1);

namespace App\Tests\Api\Organisation;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Request helpers for the Organisation API tests.
 *
 * @phpstan-require-extends WebTestCase
 */
trait UsesOrganisationApi
{
    /**
     * @param array<string, mixed> $body
     */
    protected function send(string $method, string $path, array $body): void
    {
        $this->client->jsonRequest($method, $path, $body, ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
    }

    /**
     * @param array<string, mixed> $body
     */
    protected function create(string $kind, array $body): string
    {
        $this->send('POST', '/api/v1/organisation/'.$kind, $body);
        self::assertResponseStatusCodeSame(201, (string) $this->client->getResponse()->getContent());

        return $this->text('id');
    }

    protected function text(string $path): string
    {
        $value = $this->field($path);
        self::assertIsString($value);

        return $value;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function rows(string $path): array
    {
        $rows = $this->field($path);
        self::assertIsArray($rows);
        $result = [];
        foreach ($rows as $row) {
            self::assertIsArray($row);
            $clean = [];
            foreach ($row as $key => $value) {
                $clean[(string) $key] = $value;
            }
            $result[] = $clean;
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    protected function lastAudit(string $tenant, string $action): array
    {
        $metadata = $this->connection()->fetchOne('SELECT metadata FROM audit_event WHERE action = ? AND chain = ? ORDER BY sequence DESC LIMIT 1', [$action, $tenant]);
        self::assertIsString($metadata, 'No '.$action.' audit event.');
        $decoded = json_decode($metadata, true);
        self::assertIsArray($decoded);
        $result = [];
        foreach ($decoded as $key => $value) {
            $result[(string) $key] = $value;
        }

        return $result;
    }
}
