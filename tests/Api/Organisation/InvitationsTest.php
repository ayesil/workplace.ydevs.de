<?php

declare(strict_types=1);

namespace App\Tests\Api\Organisation;

use App\Organisation\Application\Invitation\InvitationHousekeepingTask;
use App\Organisation\Application\Invitation\SendInvitationMailsTask;
use App\Organisation\Domain\Invitation\Invitation;
use App\Shared\Application\Tenancy\TenantContext;
use App\Tests\Api\Identity\SignsInThroughTheApi;
use App\Tests\Integration\Tenancy\CoversTenantIsolation;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;
use Symfony\Component\Uid\Uuid;

/** Invitations, accept and personnel-number sign-in (S03-B07 … B10, S03-S04, S03-S05, S03-R01, S03-R02). */
#[Group('regression')]
#[Group('step-03')]
#[CoversTenantIsolation(Invitation::class)]
final class InvitationsTest extends WebTestCase
{
    use SignsInThroughTheApi;
    use UsesOrganisationApi;

    private const string NEW_PASSWORD = 'ein langer Satz als Passwort';

    public function testAnEmailInvitationIsSentFromTheQueueAndAcceptedOnce(): void
    {
        [$email, $tenant, $slug] = $this->account();
        $this->login($email, self::PASSWORD);
        $department = $this->create('departments', ['name' => 'Vertrieb']);
        $team = $this->create('teams', ['name' => 'Innendienst']);
        $invitee = 'neu-'.bin2hex(random_bytes(4)).'@example.test';

        $this->send('POST', '/api/v1/organisation/invitations', ['channel' => 'email', 'email' => strtoupper($invitee), 'firstName' => 'Lea', 'departmentId' => $department, 'teamId' => $team]);
        self::assertResponseStatusCodeSame(201);
        self::assertSame('queued', $this->field('invitation.mailStatus'));
        self::assertSame($invitee, $this->field('invitation.email'), 'Addresses are stored in lower case.');
        self::assertNull($this->field('code'));
        $id = $this->text('invitation.id');

        $this->send('POST', '/api/v1/organisation/invitations', ['channel' => 'email', 'email' => $invitee]);
        self::assertResponseStatusCodeSame(409);
        self::assertSame('https://workplace.ydevs.de/problems/invitation-pending', $this->field('type'));
        $this->send('POST', '/api/v1/organisation/invitations', ['channel' => 'email']);
        self::assertSame('https://workplace.ydevs.de/problems/invitation-email-required', $this->field('type'));
        $this->send('POST', '/api/v1/organisation/invitations', ['channel' => 'email', 'email' => $email]);
        self::assertSame('https://workplace.ydevs.de/problems/already-member', $this->field('type'));

        $token = $this->sendQueuedMail($invitee);
        self::assertEquals(0, $this->connection()->fetchOne('SELECT COUNT(*) FROM organisation_invitation_token WHERE hash = ?', [$token]), 'Only hashes are stored.');
        $this->client->request('GET', '/api/v1/organisation/invitations');
        self::assertSame('sent', $this->rows('items')[0]['mailStatus']);
        self::assertSame(0, $this->field('mailQueued'));

        $this->client->getCookieJar()->clear();
        $this->client->request('GET', '/api/v1/auth/invitations/'.$token);
        self::assertResponseIsSuccessful();
        self::assertSame($slug, $this->field('tenantSlug'));
        self::assertSame($invitee, $this->field('email'));

        $this->accept($token, 'kurz');
        self::assertResponseStatusCodeSame(422);
        self::assertSame('validation.password.too_short', $this->field('violations.0.translationKey'));

        $this->accept($token, self::NEW_PASSWORD);
        self::assertResponseStatusCodeSame(204);
        $this->accept($token, self::NEW_PASSWORD);
        self::assertResponseStatusCodeSame(404, 'A used link answers like an unknown one.');

        $this->login($invitee, self::NEW_PASSWORD);
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/api/v1/me');
        self::assertSame($tenant->tenantId->toString(), $this->field('tenant.id'));

        $this->login($email, self::PASSWORD);
        $this->client->request('GET', '/api/v1/organisation/invitations');
        $accepted = $this->rows('items')[0];
        self::assertSame('accepted', $accepted['status']);
        self::assertIsString($accepted['acceptedMembershipId']);
        $this->client->request('GET', '/api/v1/organisation/users/'.$accepted['acceptedMembershipId']);
        self::assertSame($department, $this->field('departmentId'));
        self::assertSame([$team], $this->field('teamIds'));
        self::assertSame(['Mitarbeiter/in'], array_column($this->rows('roles'), 'name'));
        self::assertSame($id, $accepted['id']);
        self::assertEquals(['channel' => 'email'], $this->lastAudit($tenant->tenantId->toString(), 'invitation.accepted'));
    }

    public function testAnExistingAccountJoinsOnlyWithItsOwnPassword(): void
    {
        [$email, $tenant] = $this->account();
        [$otherOwner] = $this->account();
        $this->login($email, self::PASSWORD);
        $this->send('POST', '/api/v1/organisation/invitations', ['channel' => 'email', 'email' => $otherOwner]);
        $token = $this->sendQueuedMail($otherOwner);

        $this->client->getCookieJar()->clear();
        $this->accept($token, self::NEW_PASSWORD);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('validation.password.existing_account', $this->field('violations.0.translationKey'));

        $this->accept($token, self::PASSWORD);
        self::assertResponseStatusCodeSame(204);
        $this->login($otherOwner, self::PASSWORD, null);
        $this->client->request('GET', '/api/v1/me/memberships');
        self::assertContains($tenant->tenantId->toString(), array_column($this->rows('items'), 'tenantId'));
    }

    public function testAOneTimeCodeLeadsToAPersonnelNumberSignIn(): void
    {
        [$email, $tenant, $slug] = $this->account();
        $this->login($email, self::PASSWORD);

        $this->send('POST', '/api/v1/organisation/invitations', ['channel' => 'code', 'firstName' => 'Emre', 'personnelNumber' => '7001', 'roleIds' => [$this->templateRole('admin')]]);
        self::assertResponseStatusCodeSame(422, 'Administrative roles need an e-mail account.');
        self::assertSame('https://workplace.ydevs.de/problems/email-required-for-role', $this->field('type'));

        $this->send('POST', '/api/v1/organisation/invitations', ['channel' => 'code', 'firstName' => 'Emre', 'personnelNumber' => '7001']);
        self::assertResponseStatusCodeSame(201);
        $code = $this->text('code');
        self::assertMatchesRegularExpression('/^[A-Z2-9]{6}$/', $code);
        $id = $this->text('invitation.id');

        $this->send('POST', '/api/v1/organisation/invitations/'.$id.'/resend', []);
        $newCode = $this->text('code');
        self::assertNotSame($code, $newCode);

        $this->client->getCookieJar()->clear();
        $this->send('POST', '/api/v1/auth/invitations/code', ['tenant' => $slug, 'code' => $code]);
        self::assertResponseStatusCodeSame(404, 'A resent invitation invalidates the old code.');
        [, , $otherSlug] = $this->account();
        $this->send('POST', '/api/v1/auth/invitations/code', ['tenant' => $otherSlug, 'code' => $newCode]);
        self::assertResponseStatusCodeSame(404, 'A code works only in its own company.');

        $this->send('POST', '/api/v1/auth/invitations/code', ['tenant' => $slug, 'code' => strtolower(substr($newCode, 0, 3).' '.substr($newCode, 3))]);
        self::assertResponseIsSuccessful((string) $this->client->getResponse()->getContent());
        $token = $this->text('token');
        $this->client->request('GET', '/api/v1/auth/invitations/'.$token);
        self::assertSame('7001', $this->field('personnelNumber'));
        self::assertNull($this->field('email'));
        $this->accept($token, self::NEW_PASSWORD, 'Emre Demir');
        self::assertResponseStatusCodeSame(204);

        $this->login('7001', self::NEW_PASSWORD);
        self::assertResponseStatusCodeSame(401, 'A personnel number needs the company login URL.');
        $this->login('7001', 'falsches Passwort lang', $slug);
        self::assertResponseStatusCodeSame(401);
        $this->login('7001', self::NEW_PASSWORD, $otherSlug);
        self::assertResponseStatusCodeSame(401);
        $this->login('7001', self::NEW_PASSWORD, $slug);
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/api/v1/me');
        self::assertSame('Emre Demir', $this->field('user.displayName'));
        self::assertNull($this->field('user.email'));
        self::assertSame($tenant->tenantId->toString(), $this->field('tenant.id'));
    }

    public function testQrCardsArePrintedAsPdfAndOldCardsStopWorking(): void
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);
        $ids = [];
        foreach (['Zofia', 'Mehmet', 'Ğülşen'] as $name) {
            $this->send('POST', '/api/v1/organisation/invitations', ['channel' => 'qr', 'firstName' => $name]);
            self::assertNull($this->field('code'), 'The QR code is shown only on the printed card.');
            $ids[] = $this->text('invitation.id');
        }

        $this->send('POST', '/api/v1/organisation/invitations/cards', ['invitationIds' => $ids]);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/pdf');
        self::assertStringStartsWith('%PDF-', (string) $this->client->getResponse()->getContent());
        $hashes = $this->connection()->fetchFirstColumn('SELECT hash FROM organisation_invitation_token WHERE invitation_id = ?', [Uuid::fromString($ids[0])->toBinary()]);

        $this->send('POST', '/api/v1/organisation/invitations/cards', ['invitationIds' => [$ids[0]]]);
        self::assertResponseIsSuccessful();
        $after = $this->connection()->fetchFirstColumn('SELECT hash FROM organisation_invitation_token WHERE invitation_id = ?', [Uuid::fromString($ids[0])->toBinary()]);
        self::assertCount(2, $after);
        foreach ($after as $hash) {
            self::assertNotContains($hash, $hashes, 'Printing again replaces link and code.');
        }

        $this->client->request('DELETE', '/api/v1/organisation/invitations/'.$ids[1], server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(204);
        $this->send('POST', '/api/v1/organisation/invitations/cards', ['invitationIds' => [$ids[1]]]);
        self::assertResponseStatusCodeSame(409);
        $this->client->request('DELETE', '/api/v1/organisation/invitations/'.$ids[1], server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertSame('https://workplace.ydevs.de/problems/invitation-closed', $this->field('type'));
    }

    public function testExpiredInvitationsFailGenericallyAndLoseTheirPersonalData(): void
    {
        [$email, $tenant, $slug] = $this->account();
        $this->login($email, self::PASSWORD);
        $this->send('POST', '/api/v1/organisation/invitations', ['channel' => 'code', 'firstName' => 'Jonas', 'personnelNumber' => '8001']);
        $code = $this->text('code');
        $this->send('POST', '/api/v1/auth/invitations/code', ['tenant' => $slug, 'code' => $code]);
        $token = $this->text('token');

        $this->connection()->executeStatement('UPDATE organisation_invitation SET expires_at = UTC_TIMESTAMP() - INTERVAL 1 MINUTE WHERE tenant_id = ?', [$tenant->tenantId->uuid()->toBinary()]);
        $this->client->request('GET', '/api/v1/auth/invitations/'.$token);
        self::assertResponseStatusCodeSame(404);
        $this->client->request('GET', '/api/v1/organisation/invitations');
        self::assertSame('expired', $this->rows('items')[0]['status']);

        $this->runTask(InvitationHousekeepingTask::class);
        self::assertEquals(0, $this->connection()->fetchOne('SELECT COUNT(*) FROM organisation_invitation_token t JOIN organisation_invitation i ON i.id = t.invitation_id WHERE i.tenant_id = ?', [$tenant->tenantId->uuid()->toBinary()]));
        $this->connection()->executeStatement('UPDATE organisation_invitation SET closed_at = UTC_TIMESTAMP() - INTERVAL 31 DAY WHERE tenant_id = ?', [$tenant->tenantId->uuid()->toBinary()]);
        $this->runTask(InvitationHousekeepingTask::class);
        $this->client->request('GET', '/api/v1/organisation/invitations');
        self::assertNull($this->rows('items')[0]['firstName']);
        self::assertNull($this->rows('items')[0]['personnelNumber']);
    }

    public function testInvitationsAreLimitedToTheirTenantAndTheInvitersRights(): void
    {
        [$emailA] = $this->account();
        $this->login($emailA, self::PASSWORD);
        $this->send('POST', '/api/v1/organisation/invitations', ['channel' => 'qr', 'firstName' => 'Anna']);
        $foreign = $this->text('invitation.id');

        [$emailB, $tenantB] = $this->account();
        [$hrEmail] = $this->addMember($tenantB, 'hr');
        [$employeeEmail] = $this->addMember($tenantB, 'employee');
        $this->login($emailB, self::PASSWORD);
        $ownerRole = $this->templateRole('owner');
        $this->client->request('GET', '/api/v1/organisation/invitations');
        self::assertSame([], $this->field('items'));
        foreach (['POST' => '/'.$foreign.'/resend', 'DELETE' => '/'.$foreign] as $method => $path) {
            $this->send($method, '/api/v1/organisation/invitations'.$path, []);
            self::assertResponseStatusCodeSame(404);
        }
        $this->send('POST', '/api/v1/organisation/invitations/cards', ['invitationIds' => [$foreign]]);
        self::assertResponseStatusCodeSame(404);

        $this->login($hrEmail, self::PASSWORD);
        $this->send('POST', '/api/v1/organisation/invitations', ['channel' => 'email', 'email' => 'chef-'.bin2hex(random_bytes(3)).'@example.test', 'roleIds' => [$ownerRole]]);
        self::assertResponseStatusCodeSame(403, 'HR cannot hand out the owner role.');
        self::assertSame('https://workplace.ydevs.de/problems/permission-delegation-denied', $this->field('type'));

        $this->login($employeeEmail, self::PASSWORD);
        $this->client->request('GET', '/api/v1/organisation/invitations');
        self::assertResponseStatusCodeSame(403);
    }

    public function testTermsAreRequiredAndGuessingIsRateLimited(): void
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);
        $this->send('POST', '/api/v1/organisation/invitations', ['channel' => 'code']);
        $code = $this->text('code');
        $this->client->getCookieJar()->clear();
        [, , $slug] = $this->account();
        self::assertNotSame('', $slug);

        $this->send('POST', '/api/v1/auth/invitations/'.str_repeat('x', 43).'/accept', ['displayName' => 'Lea', 'password' => self::NEW_PASSWORD, 'acceptTerms' => false]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('acceptTerms', $this->field('violations.0.field'));

        for ($attempt = 0; $attempt < 25; ++$attempt) {
            $this->client->request('GET', '/api/v1/auth/invitations/unknown-token-'.str_pad((string) $attempt, 6, '0'));
            if (429 === $this->client->getResponse()->getStatusCode()) {
                break;
            }
            self::assertResponseStatusCodeSame(404);
        }
        self::assertResponseStatusCodeSame(429);
        $this->send('POST', '/api/v1/auth/invitations/code', ['tenant' => $slug, 'code' => $code]);
        self::assertResponseStatusCodeSame(429, 'Codes share the per-IP limit.');
    }

    /** Runs the mail task and returns the link token of the last mail to $address. */
    private function sendQueuedMail(string $address): string
    {
        self::assertGreaterThan(0, $this->runTask(SendInvitationMailsTask::class));
        $messages = array_filter(self::getMailerMessages(), static fn (RawMessage $message): bool => $message instanceof Email && $address === ($message->getTo()[0] ?? null)?->getAddress());
        $message = end($messages);
        self::assertInstanceOf(Email::class, $message);
        self::assertSame(1, preg_match('#/invite\#([A-Za-z0-9_-]{43})#', (string) $message->getTextBody(), $match));

        return $match[1];
    }

    private function runTask(string $class): mixed
    {
        // The container of the last request may hold its tenant and a closed entity manager.
        self::getContainer()->get(TenantContext::class)->reset();
        self::getContainer()->get('doctrine')->resetManager();
        $task = self::getContainer()->get($class);
        self::assertIsCallable($task);
        $result = $task();
        self::getContainer()->get(TenantContext::class)->reset();

        return $result;
    }

    private function accept(string $token, string $password, string $name = 'Lea Wagner'): void
    {
        $this->send('POST', '/api/v1/auth/invitations/'.$token.'/accept', ['displayName' => $name, 'password' => $password, 'acceptTerms' => true]);
    }

    private function templateRole(string $template): string
    {
        $this->client->request('GET', '/api/v1/roles');
        foreach ($this->rows('items') as $role) {
            if ($template === $role['template']) {
                self::assertIsString($role['id']);

                return $role['id'];
            }
        }
        self::fail('No '.$template.' role.');
    }
}
