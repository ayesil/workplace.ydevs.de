<?php

declare(strict_types=1);

namespace App\Tests\Api\Tenant;

use App\Tests\Api\Identity\SignsInThroughTheApi;
use App\Tests\Fixtures\Invitation\FixtureInvitations;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

#[Group('regression')]
#[Group('step-02')]
final class BrandingTest extends WebTestCase
{
    use SignsInThroughTheApi;

    private const string SVG = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><script>alert(1)</script><rect width="10" height="10" onclick="x()"/></svg>';

    public function testMembersReadTheDefaultsAndOwnersChangeThem(): void
    {
        [$email, $tenant, $slug] = $this->account();
        [$employee] = $this->addMember($tenant, 'employee');
        $this->login($employee, self::PASSWORD);

        $this->client->request('GET', '/api/v1/tenant/branding');
        self::assertResponseIsSuccessful();
        self::assertSame(['preset' => 'calm-teal', 'accentColour' => null, 'logoUrl' => null], $this->json());
        $this->put(['preset' => 'warm-sage', 'accentColour' => null]);
        self::assertResponseStatusCodeSame(403);

        $this->login($email, self::PASSWORD);
        $this->put(['preset' => 'graphite-indigo', 'accentColour' => '#1f4fd1']);
        self::assertResponseIsSuccessful();
        self::assertSame(['preset' => 'graphite-indigo', 'accentColour' => '#1F4FD1', 'logoUrl' => null], $this->json());

        $metadata = $this->connection()->fetchOne("SELECT metadata FROM audit_event WHERE action = 'branding.updated' AND chain = ? ORDER BY sequence DESC LIMIT 1", [$tenant->tenantId->toString()]);
        self::assertIsString($metadata);
        self::assertEquals(['oldPreset' => 'calm-teal', 'newPreset' => 'graphite-indigo', 'oldAccentColour' => null, 'newAccentColour' => '#1F4FD1', 'logoChanged' => false], json_decode($metadata, true));

        $this->client->request('GET', '/api/v1/auth/tenants/'.$slug);
        self::assertSame('graphite-indigo', $this->field('preset'));
        self::assertSame('#1F4FD1', $this->field('accentColour'));
    }

    public function testRejectsUnknownPresetsAndColoursWithoutContrast(): void
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);

        $this->put(['preset' => 'neon', 'accentColour' => null]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('https://workplace.ydevs.de/problems/unknown-preset', $this->field('type'));

        $this->put(['preset' => 'calm-teal', 'accentColour' => '#FFE066']);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('https://workplace.ydevs.de/problems/accent-contrast-insufficient', $this->field('type'));
        self::assertSame('#8F7100', $this->field('suggestion'));

        $this->put(['preset' => 'calm-teal', 'accentColour' => 'yellow']);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('accentColour', $this->field('violations.0.field'));
    }

    public function testLogoIsSanitisedServedAndRemovable(): void
    {
        [$email, , $slug] = $this->account();
        $this->login($email, self::PASSWORD);

        $this->upload(self::SVG);
        self::assertResponseIsSuccessful();
        $url = $this->field('logoUrl');
        self::assertIsString($url);
        self::assertMatchesRegularExpression('#^/api/v1/tenant/branding/logo\?v=[0-9a-f]{16}$#', $url);

        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'image/svg+xml');
        $body = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('script', $body);
        self::assertStringNotContainsString('onclick', $body);
        self::assertStringContainsString("default-src 'none'", (string) $this->client->getResponse()->headers->get('Content-Security-Policy'));

        $this->client->getCookieJar()->clear();
        $this->client->request('GET', '/api/v1/auth/tenants/'.$slug.'/logo');
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/api/v1/tenant/branding/logo');
        self::assertResponseStatusCodeSame(401);

        $this->login($email, self::PASSWORD);
        $this->client->request('DELETE', '/api/v1/tenant/branding/logo', server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseIsSuccessful();
        self::assertNull($this->field('logoUrl'));
        $this->client->request('GET', '/api/v1/tenant/branding/logo');
        self::assertResponseStatusCodeSame(404);
    }

    public function testRejectsLogosThatAreNotImagesOrTooLarge(): void
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);

        $this->upload('%PDF-1.4 not an image');
        self::assertResponseStatusCodeSame(422);
        self::assertSame('https://workplace.ydevs.de/problems/logo-invalid', $this->field('type'));

        $this->upload(str_repeat('a', 210_000));
        self::assertResponseStatusCodeSame(422);
        self::assertSame('https://workplace.ydevs.de/problems/logo-too-large', $this->field('type'));
    }

    public function testEachTenantSeesOnlyItsOwnBranding(): void
    {
        [$emailA] = $this->account();
        $this->login($emailA, self::PASSWORD);
        $this->put(['preset' => 'warm-sage', 'accentColour' => null]);
        $this->upload(self::SVG);

        [$emailB] = $this->account();
        $this->login($emailB, self::PASSWORD);
        $this->client->request('GET', '/api/v1/tenant/branding');
        self::assertSame(['preset' => 'calm-teal', 'accentColour' => null, 'logoUrl' => null], $this->json());
        $this->client->request('GET', '/api/v1/tenant/branding/logo');
        self::assertResponseStatusCodeSame(404, 'Tenant B never gets the logo of tenant A.');
    }

    public function testInvitationLookupAnswersOnlyForValidTokensAndIsRateLimited(): void
    {
        $this->client->request('GET', '/api/v1/auth/invitations/'.FixtureInvitations::TOKEN);
        self::assertResponseIsSuccessful();
        self::assertSame(['tenantSlug' => 'muster', 'tenantName' => 'Muster GmbH', 'inviterName' => 'Anna Schmidt', 'email' => 'lea.wagner@example.test'], $this->json());

        $this->client->jsonRequest('POST', '/api/v1/auth/invitations/'.FixtureInvitations::TOKEN.'/accept', ['displayName' => 'Lea Wagner', 'password' => 'eine lange passphrase', 'acceptTerms' => false], ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('acceptTerms', $this->field('violations.0.field'));

        $this->client->jsonRequest('POST', '/api/v1/auth/invitations/'.FixtureInvitations::TOKEN.'/accept', ['displayName' => 'Lea Wagner', 'password' => 'eine lange passphrase', 'acceptTerms' => true], ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(204);

        for ($attempt = 0; $attempt < 20; ++$attempt) {
            $this->client->request('GET', '/api/v1/auth/invitations/unknown-token-'.str_pad((string) $attempt, 6, '0'));
            if (429 === $this->client->getResponse()->getStatusCode()) {
                break;
            }
            self::assertResponseStatusCodeSame(404);
        }
        self::assertResponseStatusCodeSame(429);
    }

    /**
     * @param array<string, string|null> $body
     */
    private function put(array $body): void
    {
        $this->client->jsonRequest('PUT', '/api/v1/tenant/branding', $body, ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
    }

    private function upload(string $content): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'logo');
        file_put_contents($path, $content);
        $this->client->request('POST', '/api/v1/tenant/branding/logo', files: ['logo' => new UploadedFile($path, 'logo', null, null, true)], server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
    }
}
