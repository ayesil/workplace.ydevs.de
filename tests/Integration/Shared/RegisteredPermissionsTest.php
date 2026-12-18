<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared;

use App\Shared\Application\Permission\PermissionRegistry;
use PHPUnit\Framework\Attributes\Group;
use ReflectionClass;
use ReflectionMethod;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Every permission used in `#[IsGranted]` is registered (S01-B24); an unknown
 * name would silently deny forever. Every API route outside the public auth
 * endpoints and the own-profile endpoint names a permission (S01-S02).
 */
#[Group('step-01')]
final class RegisteredPermissionsTest extends KernelTestCase
{
    /** Routes that need a session but no permission: the own profile, logout and the tenant branding every member sees. */
    private const array WITHOUT_PERMISSION = [
        'api_auth_break_glass',
        'api_auth_session',
        'api_auth_tenant',
        'api_auth_tenant_logo',
        'api_auth_invitation',
        'api_auth_invitation_accept',
        'api_auth_invitation_code',
        'api_tenant_branding',
        'api_organisation_company',
        'api_organisation_locations',
        'api_organisation_location',
        'api_organisation_departments',
        'api_organisation_department',
        'api_organisation_teams',
        'api_organisation_team',
        'api_organisation_holiday_calendar',
        'api_tenant_branding_logo',
        'api_auth_csrf',
        'api_auth_login',
        'api_auth_logout',
        'api_auth_mfa_verify',
        'api_auth_password_forgot',
        'api_auth_password_reset',
        'api_auth_reauthenticate',
        'api_me',
        'api_me_active_membership',
        'api_me_memberships',
    ];

    public function testEveryApiRouteChecksARegisteredPermission(): void
    {
        self::bootKernel();
        $registry = self::getContainer()->get(PermissionRegistry::class);
        $router = self::getContainer()->get(RouterInterface::class);

        $checked = 0;
        foreach ($router->getRouteCollection() as $name => $route) {
            if (!str_starts_with($route->getPath(), '/api/') || \in_array($name, self::WITHOUT_PERMISSION, true)) {
                continue;
            }

            $controller = $route->getDefault('_controller');
            self::assertIsString($controller, $name);
            [$class, $method] = str_contains($controller, '::') ? explode('::', $controller, 2) : [$controller, '__invoke'];
            self::assertTrue(class_exists($class), $name);

            $attributes = [
                ...new ReflectionClass($class)->getAttributes(IsGranted::class),
                ...new ReflectionMethod($class, $method)->getAttributes(IsGranted::class),
            ];
            self::assertNotEmpty($attributes, \sprintf('Route "%s" has no #[IsGranted] permission.', $name));
            foreach ($attributes as $attribute) {
                $permission = $attribute->newInstance()->attribute;
                self::assertIsString($permission, $name);
                self::assertTrue($registry->has($permission), \sprintf('Route "%s" uses the unregistered permission "%s".', $name, $permission));
            }

            ++$checked;
        }

        self::assertGreaterThan(5, $checked);
    }
}
