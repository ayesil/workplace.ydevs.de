<?php

declare(strict_types=1);

namespace App\Tests\Api\Security;

use App\Shared\Application\Module\RequiresModule;
use App\Tests\Api\Identity\SignsInThroughTheApi;
use PHPUnit\Framework\Attributes\Group;
use ReflectionClass;
use ReflectionMethod;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Generated from the route list (S01-S02): every API route outside the public
 * auth endpoints answers 401 without a session, and every route with a
 * permission answers 403 to a member without roles (404 when its module is
 * off). A new route is covered without writing a test.
 */
#[Group('regression')]
#[Group('step-01')]
final class RouteAccessTest extends WebTestCase
{
    use SignsInThroughTheApi;

    private const array PUBLIC = ['api_auth_csrf', 'api_auth_login', 'api_auth_logout', 'api_auth_password_forgot', 'api_auth_password_reset', 'api_auth_break_glass', 'api_auth_session', 'api_auth_tenant', 'api_auth_tenant_logo', 'api_auth_invitation', 'api_auth_invitation_accept', 'api_auth_invitation_code'];

    /** Need a session, but no permission: the own profile, the MFA step and re-authentication. */
    private const array SESSION_ONLY = ['api_me', 'api_organisation_company', 'api_organisation_locations', 'api_organisation_location', 'api_organisation_departments', 'api_organisation_department', 'api_organisation_teams', 'api_organisation_team', 'api_organisation_holiday_calendar', 'api_tenant_branding', 'api_tenant_branding_logo', 'api_me_memberships', 'api_me_active_membership', 'api_auth_mfa_verify', 'api_auth_reauthenticate'];

    public function testEveryProtectedRouteNeedsASession(): void
    {
        $checked = 0;
        foreach ($this->routes() as $name => [$method, $path]) {
            if (\in_array($name, self::PUBLIC, true)) {
                continue;
            }

            $this->call($method, $path);
            self::assertSame(401, $this->client->getResponse()->getStatusCode(), \sprintf('%s %s (%s) without a session', $method, $path, $name));
            ++$checked;
        }

        self::assertGreaterThan(15, $checked);
    }

    public function testEveryPermissionRouteDeniesAMemberWithoutRoles(): void
    {
        [, $tenant] = $this->account();
        [$email] = $this->addMember($tenant, null);
        $this->login($email, self::PASSWORD);

        $checked = 0;
        foreach ($this->routes() as $name => [$method, $path, $route]) {
            if (\in_array($name, [...self::PUBLIC, ...self::SESSION_ONLY], true)) {
                continue;
            }

            $this->call($method, $path);
            $expected = $this->requiresModule($route) ? 404 : 403;
            self::assertSame($expected, $this->client->getResponse()->getStatusCode(), \sprintf('%s %s (%s) without permission', $method, $path, $name));
            ++$checked;
        }

        self::assertGreaterThan(15, $checked);
    }

    private function call(string $method, string $path): void
    {
        $server = 'GET' === $method ? [] : ['HTTP_X_CSRF_TOKEN' => $this->csrf()];
        $this->client->jsonRequest($method, $path, [], $server);
    }

    /**
     * @return array<string, array{string, string, Route}>
     */
    private function routes(): array
    {
        $routes = [];
        foreach (self::getContainer()->get(RouterInterface::class)->getRouteCollection() as $name => $route) {
            if (!str_starts_with($route->getPath(), '/api/')) {
                continue;
            }

            $path = (string) preg_replace('/\{[^}]+\}/', Uuid::v7()->toRfc4122(), $route->getPath());
            foreach ([] === $route->getMethods() ? ['GET'] : $route->getMethods() as $method) {
                $routes[$name.' '.$method] = [$method, $path, $route];
            }
        }

        return array_combine(array_map(static fn (string $key): string => explode(' ', $key)[0], array_keys($routes)), $routes);
    }

    private function requiresModule(Route $route): bool
    {
        $controller = $route->getDefault('_controller');
        if (!\is_string($controller)) {
            return false;
        }

        [$class, $method] = str_contains($controller, '::') ? explode('::', $controller, 2) : [$controller, '__invoke'];
        if (!class_exists($class)) {
            return false;
        }

        return [] !== new ReflectionClass($class)->getAttributes(RequiresModule::class) || [] !== new ReflectionMethod($class, $method)->getAttributes(RequiresModule::class);
    }
}
