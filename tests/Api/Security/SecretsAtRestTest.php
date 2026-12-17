<?php

declare(strict_types=1);

namespace App\Tests\Api\Security;

use App\Identity\Domain\Mfa\Base32;
use App\Identity\Domain\Mfa\Totp;
use App\Tests\Api\Identity\SignsInThroughTheApi;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mime\Email;

/**
 * Runs the flows that handle secrets, then searches every table and every
 * log record for them (S01-S07, S01-S13): passwords, the session cookie,
 * the reset token, the TOTP secret and the recovery codes.
 */
#[Group('regression')]
#[Group('step-01')]
final class SecretsAtRestTest extends WebTestCase
{
    use SignsInThroughTheApi;

    public function testNoSecretIsStoredOrLoggedInClear(): void
    {
        $this->client->disableReboot();
        $secrets = [self::PASSWORD];

        [$email] = $this->account();
        $this->login($email, self::PASSWORD);
        $secrets[] = (string) $this->sessionCookie()?->getValue();

        $this->send('POST', '/api/v1/me/mfa/totp', []);
        $uri = $this->field('provisioningUri');
        self::assertIsString($uri);
        parse_str((string) parse_url($uri, \PHP_URL_QUERY), $query);
        self::assertIsString($query['secret'] ?? null);
        $secrets[] = $query['secret'];
        $code = Totp::code(Base32::decode($query['secret']), Totp::step(time()) - 1);
        $this->send('POST', '/api/v1/me/mfa/totp/confirm', ['code' => $code]);
        foreach ((array) $this->field('recoveryCodes') as $recoveryCode) {
            self::assertIsString($recoveryCode);
            $secrets[] = $recoveryCode;
            $secrets[] = str_replace('-', '', $recoveryCode);
        }

        $this->send('POST', '/api/v1/auth/logout', []);
        $this->send('POST', '/api/v1/auth/password/forgot', ['email' => $email]);
        $messages = self::getMailerMessages();
        $mail = end($messages);
        self::assertInstanceOf(Email::class, $mail);
        self::assertSame(1, preg_match('#/password/reset\#([A-Za-z0-9_-]{43})#', (string) $mail->getTextBody(), $match));
        $secrets[] = $match[1];
        $newPassword = 'Neues-Passwort-fuer-den-Test';
        $this->send('POST', '/api/v1/auth/password/reset', ['token' => $match[1], 'password' => $newPassword]);
        self::assertResponseStatusCodeSame(204);
        $secrets[] = $newPassword;
        $this->login($email, 'ein falsches Passwort');
        $secrets[] = 'ein falsches Passwort';

        $secrets = array_values(array_filter($secrets, static fn (string $secret): bool => \strlen($secret) >= 8));
        self::assertGreaterThanOrEqual(14, \count($secrets));
        $this->assertNotInDatabase($secrets);
        $this->assertNotInLogs([...$secrets, $email]);
    }

    /**
     * @param list<string> $secrets
     */
    private function assertNotInDatabase(array $secrets): void
    {
        $connection = $this->connection();
        $scanned = 0;
        $hits = [];
        foreach ($connection->fetchFirstColumn('SHOW TABLES') as $table) {
            self::assertIsString($table);
            foreach ($connection->fetchAllAssociative('SELECT * FROM `'.$table.'`') as $row) {
                $text = implode("\n", array_map(static fn (mixed $value): string => \is_scalar($value) ? (string) $value : '', $row));
                foreach ($secrets as $index => $secret) {
                    if (str_contains($text, $secret)) {
                        $hits[] = \sprintf('secret #%d in table %s', $index, $table);
                    }
                }

                ++$scanned;
            }
        }

        self::assertGreaterThan(10, $scanned);
        self::assertSame([], $hits, 'Secrets are stored in clear.');
    }

    /**
     * @param list<string> $secrets
     */
    private function assertNotInLogs(array $secrets): void
    {
        // The test-env handler `captured` (monolog.yaml) is attached to every channel.
        $logger = self::getContainer()->get('logger');
        self::assertInstanceOf(Logger::class, $logger);
        $handlers = array_values(array_filter($logger->getHandlers(), static fn (object $handler): bool => $handler instanceof TestHandler));
        $handler = $handlers[0] ?? null;
        self::assertInstanceOf(TestHandler::class, $handler);
        self::assertNotEmpty($handler->getRecords());
        $hits = [];
        foreach ($handler->getRecords() as $record) {
            self::assertInstanceOf(LogRecord::class, $record);
            $text = $record->message.json_encode($record->context, \JSON_PARTIAL_OUTPUT_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE).json_encode($record->extra, \JSON_PARTIAL_OUTPUT_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
            foreach ($secrets as $index => $secret) {
                if (str_contains($text, $secret)) {
                    $hits[] = \sprintf('secret #%d in "%s"', $index, $record->message);
                }
            }
        }

        self::assertSame([], $hits, 'Log records contain secrets.');
    }

    /**
     * @param array<string, mixed> $body
     */
    private function send(string $method, string $path, array $body): void
    {
        $this->client->jsonRequest($method, $path, $body, ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
    }
}
