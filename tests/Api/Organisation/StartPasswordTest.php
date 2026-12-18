<?php

declare(strict_types=1);

namespace App\Tests\Api\Organisation;

use App\Tests\Api\Identity\SignsInThroughTheApi;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Start passwords for people without e-mail (S03-B09, S03-P05, S03-S05). */
#[Group('regression')]
#[Group('step-03')]
final class StartPasswordTest extends WebTestCase
{
    use SignsInThroughTheApi;
    use UsesOrganisationApi;

    private const string OWN_PASSWORD = 'mein eigenes langes Passwort';

    public function testAStartPasswordUnlocksTheAccountAndMustBeReplaced(): void
    {
        [$ownerEmail, $tenant, $slug] = $this->account();
        [, $emailMember] = $this->addMember($tenant, 'employee');
        $member = $this->frontlineMember($ownerEmail, $slug, '9001');

        $this->send('POST', '/api/v1/organisation/users/'.$emailMember.'/start-password', []);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('https://workplace.ydevs.de/problems/start-password-email-account', $this->field('type'));

        $this->client->getCookieJar()->clear();
        for ($attempt = 0; $attempt < 5; ++$attempt) {
            $this->login('9001', 'falsch falsch falsch', $slug);
        }
        $this->login('9001', self::OWN_PASSWORD, $slug);
        self::assertResponseStatusCodeSame(429, 'Locked after five attempts.');

        $this->login($ownerEmail, self::PASSWORD);
        $this->send('POST', '/api/v1/organisation/users/'.$member.'/start-password', []);
        self::assertResponseIsSuccessful();
        $start = $this->text('password');
        self::assertMatchesRegularExpression('/^[a-z2-9]{4}(-[a-z2-9]{4}){3}$/', $start);
        self::assertEquals([], $this->lastAudit($tenant->tenantId->toString(), 'start_password.issued'));

        $this->client->getCookieJar()->clear();
        $this->login('9001', self::OWN_PASSWORD, $slug);
        self::assertResponseStatusCodeSame(401, 'The start password replaces the old one.');
        $this->login('9001', $start, $slug);
        self::assertResponseIsSuccessful('The start password also unlocks the sign-in.');
        self::assertSame('password_change_required', $this->field('status'));
        $this->client->request('GET', '/api/v1/auth/session');
        self::assertSame('password_change_required', $this->field('state'));
        $this->client->request('GET', '/api/v1/me');
        self::assertResponseStatusCodeSame(403);

        $this->send('POST', '/api/v1/me/password', ['password' => $start]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('validation.password.same_as_start', $this->field('violations.0.translationKey'));
        $this->send('POST', '/api/v1/me/password', ['password' => 'ein neues langes Passwort']);
        self::assertResponseStatusCodeSame(204);
        $this->client->request('GET', '/api/v1/me');
        self::assertResponseIsSuccessful('The session is a full session now.');

        $this->client->getCookieJar()->clear();
        $this->login('9001', $start, $slug);
        self::assertResponseStatusCodeSame(401, 'A start password works once.');
        $this->login('9001', 'ein neues langes Passwort', $slug);
        self::assertSame('authenticated', $this->field('status'));
    }

    public function testAnExpiredStartPasswordFailsLikeAWrongOne(): void
    {
        [$ownerEmail, , $slug] = $this->account();
        $member = $this->frontlineMember($ownerEmail, $slug, '9002');
        $this->send('POST', '/api/v1/organisation/users/'.$member.'/start-password', []);
        $start = $this->text('password');
        $this->connection()->executeStatement('UPDATE identity_user SET start_password_expires_at = UTC_TIMESTAMP() - INTERVAL 1 MINUTE WHERE start_password_expires_at IS NOT NULL AND email IS NULL');

        $this->client->getCookieJar()->clear();
        $this->login('9002', $start, $slug);
        self::assertResponseStatusCodeSame(401);
        self::assertSame('https://workplace.ydevs.de/problems/invalid-credentials', $this->field('type'));
    }

    /** A person who joined with a one-time code and the personnel number $number. */
    private function frontlineMember(string $ownerEmail, string $slug, string $number): string
    {
        $this->login($ownerEmail, self::PASSWORD);
        $this->send('POST', '/api/v1/organisation/invitations', ['channel' => 'code', 'firstName' => 'Mehmet', 'personnelNumber' => $number]);
        $code = $this->text('code');
        $this->send('POST', '/api/v1/auth/invitations/code', ['tenant' => $slug, 'code' => $code]);
        $token = $this->text('token');
        $this->send('POST', '/api/v1/auth/invitations/'.$token.'/accept', ['displayName' => 'Mehmet Yılmaz', 'password' => self::OWN_PASSWORD, 'acceptTerms' => true]);
        self::assertResponseStatusCodeSame(204);
        $this->client->request('GET', '/api/v1/organisation/users?q='.$number);
        $id = $this->rows('items')[0]['id'] ?? null;
        self::assertIsString($id);

        return $id;
    }
}
