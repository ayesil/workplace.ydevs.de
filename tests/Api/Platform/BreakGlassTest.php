<?php

declare(strict_types=1);

namespace App\Tests\Api\Platform;

use App\Identity\Application\Api\PlatformOperators;
use App\Identity\Domain\Mfa\Base32;
use App\Identity\Domain\Mfa\Totp;
use App\Platform\Application\BreakGlass;
use App\Shared\Application\Tenancy\TenantContext;
use App\Tenant\Application\CreateTenant\CreatedTenant;
use App\Tests\Api\Identity\SignsInThroughTheApi;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mime\Email;

#[Group('regression')]
#[Group('step-01')]
final class BreakGlassTest extends WebTestCase
{
    use SignsInThroughTheApi;

    private string $operatorEmail = '';

    private string $secret = '';

    private int $nextStep = 0;

    public function testOnlyAnOperatorWithAValidCodeCanStart(): void
    {
        [$ownerEmail, $target] = $this->account();
        $this->prepareOperator(false);

        foreach ([
            [$this->operatorEmail, 'not an operator'],
            [$ownerEmail, 'no MFA'],
        ] as [$email]) {
            try {
                $this->breakGlass()->start($target->tenantId->toString(), $email, '000000', 'Kundenanfrage zu Rollen', 'WP-1', 30);
                self::fail('Must be rejected: '.$email);
            } catch (InvalidArgumentException) {
            }
        }

        self::getContainer()->get(PlatformOperators::class)->setOperator($this->operatorEmail, true);
        $this->expectException(InvalidArgumentException::class);
        $this->breakGlass()->start($target->tenantId->toString(), $this->operatorEmail, '000000', 'Kundenanfrage zu Rollen', 'WP-1', 30);
    }

    public function testGrantIsLimitedToSixtyMinutesAndNeedsAReason(): void
    {
        [, $target] = $this->account();
        $this->prepareOperator(true);

        foreach ([[61, 'Kundenanfrage zu Rollen', 'WP-1'], [30, 'kurz', 'WP-1'], [30, 'Kundenanfrage zu Rollen', '']] as [$minutes, $reason, $ticket]) {
            try {
                $this->breakGlass()->start($target->tenantId->toString(), $this->operatorEmail, $this->nextCode(), $reason, $ticket, $minutes);
                self::fail('Must be rejected.');
            } catch (InvalidArgumentException) {
            }
        }

        self::assertEquals(0, $this->connection()->fetchOne('SELECT COUNT(*) FROM platform_break_glass_grant WHERE tenant_id = UNHEX(?)', [$this->hex($target)]));
    }

    public function testReadOnlyAccessToTheGrantedTenantOnly(): void
    {
        [$ownerEmail, $target] = $this->account();
        $this->prepareOperator(true);
        $this->client->getCookieJar()->clear();
        [$grant, $token] = $this->breakGlass()->start($target->tenantId->toString(), $this->operatorEmail, $this->nextCode(), 'Kundenanfrage zu Rollen', 'WP-42', 30);

        $messages = self::getMailerMessages();
        $mail = end($messages);
        self::assertInstanceOf(Email::class, $mail);
        self::assertEmailAddressContains($mail, 'To', $ownerEmail);
        self::assertStringContainsString('WP-42', (string) $mail->getTextBody());

        $this->enter('unknown-token');
        self::assertResponseStatusCodeSame(404);

        $this->enter($token);
        self::assertResponseIsSuccessful();
        self::assertSame('break_glass', $this->field('status'));

        $this->client->request('GET', '/api/v1/roles');
        self::assertResponseIsSuccessful();
        self::assertCount(4, (array) $this->field('items'), 'The roles of the granted tenant.');

        $this->client->jsonRequest('POST', '/api/v1/roles', ['name' => 'Hintertür', 'permissions' => []], ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(403);
        self::assertSame('https://workplace.ydevs.de/problems/break-glass-read-only', $this->field('type'));

        $this->client->request('GET', '/api/v1/me/sessions');
        self::assertResponseStatusCodeSame(403, 'Only view permissions.');

        $this->client->getCookieJar()->clear();
        $this->enter($token);
        self::assertResponseStatusCodeSame(404, 'The entry token works once.');

        $events = $this->connection()->fetchFirstColumn('SELECT action FROM audit_event WHERE chain = ? ORDER BY sequence', [$target->tenantId->toString()]);
        self::assertContains('break_glass.started', $events);
        self::assertEquals(1, $this->connection()->fetchOne("SELECT COUNT(*) FROM audit_event WHERE chain = 'platform' AND action = 'break_glass.started' AND subject_id = ?", [$target->tenantId->toString()]));
        self::assertNotSame('', $grant->id()->toRfc4122());
    }

    public function testAccessEndsWithTheGrantAndTheEndIsAudited(): void
    {
        [, $target] = $this->account();
        $this->prepareOperator(true);
        $this->client->getCookieJar()->clear();
        [$grant, $token] = $this->breakGlass()->start($target->tenantId->toString(), $this->operatorEmail, $this->nextCode(), 'Kundenanfrage zu Rollen', 'WP-7', 5);
        $this->enter($token);
        $this->client->request('GET', '/api/v1/roles');
        self::assertResponseIsSuccessful();

        $this->connection()->executeStatement('UPDATE platform_break_glass_grant SET expires_at = UTC_TIMESTAMP() - INTERVAL 1 MINUTE WHERE id = ?', [$grant->id()->toBinary()]);
        $this->client->request('GET', '/api/v1/roles');
        self::assertResponseStatusCodeSame(401);

        self::getContainer()->get(TenantContext::class)->reset();
        // Grants of earlier tests in the shared test database may expire as well.
        self::assertGreaterThanOrEqual(1, $this->breakGlass()->endExpired());
        self::assertNotNull($this->connection()->fetchOne('SELECT ended_at FROM platform_break_glass_grant WHERE id = ?', [$grant->id()->toBinary()]));
        $events = $this->connection()->fetchFirstColumn('SELECT action FROM audit_event WHERE chain = ? ORDER BY sequence', [$target->tenantId->toString()]);
        self::assertSame(['break_glass.started', 'break_glass.ended'], \array_slice($events, -2));
    }

    private function prepareOperator(bool $flag): void
    {
        [$this->operatorEmail] = $this->account();
        $this->login($this->operatorEmail, self::PASSWORD);
        $this->client->jsonRequest('POST', '/api/v1/me/mfa/totp', [], ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        $uri = $this->field('provisioningUri');
        self::assertIsString($uri);
        parse_str((string) parse_url($uri, \PHP_URL_QUERY), $query);
        self::assertIsString($query['secret'] ?? null);
        $this->secret = Base32::decode($query['secret']);
        $this->nextStep = Totp::step(time()) - 1;
        $this->client->jsonRequest('POST', '/api/v1/me/mfa/totp/confirm', ['code' => $this->nextCode()], ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseIsSuccessful();
        self::getContainer()->get(TenantContext::class)->reset();
        if ($flag) {
            self::getContainer()->get(PlatformOperators::class)->setOperator($this->operatorEmail, true);
        }
    }

    /** Each code may be used once, so every call takes the next step in the ±1 window. */
    private function nextCode(): string
    {
        return Totp::code($this->secret, $this->nextStep++);
    }

    private function enter(string $token): void
    {
        $this->client->jsonRequest('POST', '/api/v1/auth/break-glass', ['token' => $token], ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
    }

    private function breakGlass(): BreakGlass
    {
        self::getContainer()->get(TenantContext::class)->reset();

        return self::getContainer()->get(BreakGlass::class);
    }

    private function hex(CreatedTenant $tenant): string
    {
        return str_replace('-', '', $tenant->tenantId->toString());
    }
}
