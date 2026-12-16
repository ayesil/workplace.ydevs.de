<?php

declare(strict_types=1);

namespace App\Tests\Integration\Tenant;

use App\Identity\Domain\EmailAddress;
use App\Identity\Domain\User;
use App\Identity\Domain\UserRepository;
use App\Shared\Application\Privacy\PersonalDataRegistry;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Tenancy\TenantContextMissing;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Tenant\Application\CreateTenant\CreatedTenant;
use App\Tenant\Application\CreateTenant\CreateTenant;
use App\Tenant\Application\CreateTenant\CreateTenantHandler;
use App\Tenant\Application\CreateTenant\TenantSlugTaken;
use App\Tenant\Domain\Membership;
use App\Tenant\Domain\MembershipRepository;
use App\Tenant\Domain\TenantRepository;
use App\Tenant\Domain\TenantSlug;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

#[Group('regression')]
#[Group('step-01')]
final class CreateTenantTest extends KernelTestCase
{
    private CreateTenantHandler $handler;

    private TenantContext $context;

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();
        $this->handler = $container->get(CreateTenantHandler::class);
        $this->context = $container->get(TenantContext::class);
        $this->entityManager = $container->get(EntityManagerInterface::class);
    }

    protected function tearDown(): void
    {
        $this->context->reset();
        parent::tearDown();
    }

    public function testCreatesTenantOwnerAccountAndActiveMembership(): void
    {
        $slug = $this->uniqueSlug();
        $email = $slug.'@example.test';

        $created = $this->create($slug, $email);
        $this->entityManager->clear();

        $tenant = self::getContainer()->get(TenantRepository::class)->findBySlug(TenantSlug::fromString($slug));
        self::assertNotNull($tenant);
        self::assertTrue($tenant->id()->equals($created->tenantId));
        self::assertSame('Europe/Berlin', $tenant->timezone());

        $owner = self::getContainer()->get(UserRepository::class)->findByEmail(EmailAddress::fromString($email));
        self::assertNotNull($owner);
        self::assertTrue($owner->id()->equals($created->ownerId));
        self::assertFalse($owner->hasPassword());

        $membership = $this->context->runAsTenant($created->tenantId, fn (): Membership => $this->memberships()->get($created->ownerMembershipId));
        self::assertTrue($membership->isActive());
        self::assertTrue($membership->userId()->equals($created->ownerId));
    }

    public function testReusesAnExistingAccountForASecondTenant(): void
    {
        $email = $this->uniqueSlug().'@example.test';

        $first = $this->create($this->uniqueSlug(), strtoupper($email));
        $second = $this->create($this->uniqueSlug(), $email);

        self::assertTrue($first->ownerId->equals($second->ownerId));
        self::assertFalse($first->tenantId->equals($second->tenantId));
    }

    public function testRejectsADuplicateSlugWithoutPartialWrites(): void
    {
        $slug = $this->uniqueSlug();
        $this->create($slug, $slug.'@example.test');
        $newEmail = $this->uniqueSlug().'@example.test';

        try {
            $this->create($slug, $newEmail);
            self::fail('A duplicate slug must be rejected.');
        } catch (TenantSlugTaken) {
        }

        $this->entityManager->clear();
        self::assertNull(self::getContainer()->get(UserRepository::class)->findByEmail(EmailAddress::fromString($newEmail)));
    }

    public function testMembershipsAreIsolatedBetweenTenants(): void
    {
        $a = $this->create($this->uniqueSlug(), $this->uniqueSlug().'@example.test');
        $b = $this->create($this->uniqueSlug(), $this->uniqueSlug().'@example.test');
        $this->entityManager->clear();

        $this->context->runAsTenant($a->tenantId, function () use ($a, $b): void {
            $all = $this->memberships()->all();
            self::assertCount(1, $all);
            self::assertTrue($all[0]->id()->equals($a->ownerMembershipId));
            self::assertNull($this->memberships()->findForUser($b->ownerId));

            $this->expectException(ResourceNotFound::class);
            $this->memberships()->get($b->ownerMembershipId);
        });
    }

    public function testMembershipQueriesNeedATenant(): void
    {
        $this->expectException(TenantContextMissing::class);

        $this->memberships()->all();
    }

    public function testConsoleCommandsAreScopedToTheNamedTenant(): void
    {
        $slug = $this->uniqueSlug();
        $other = $this->create($this->uniqueSlug(), $this->uniqueSlug().'@example.test');
        $application = new Application(self::$kernel ?? throw new LogicException());

        $create = new CommandTester($application->find('app:tenant:create'));
        $create->execute(['name' => 'Konsole GmbH', '--slug' => $slug, '--owner' => $slug.'@example.test']);
        $create->assertCommandIsSuccessful();

        $members = new CommandTester($application->find('app:tenant:members'));
        $members->execute(['--tenant' => $slug]);
        $members->assertCommandIsSuccessful();
        self::assertStringContainsString('active', $members->getDisplay());
        self::assertStringNotContainsString($other->ownerMembershipId->toString(), $members->getDisplay());

        $members->execute([]);
        self::assertSame(2, $members->getStatusCode());
        self::assertStringContainsString('needs --tenant', $members->getDisplay());
    }

    public function testPersonalDataRegistryListsTheAccountFields(): void
    {
        $fields = array_map(
            static fn ($field): string => $field->entity.'::'.$field->field.' '.$field->category->value,
            self::getContainer()->get(PersonalDataRegistry::class)->fields(),
        );

        self::assertContains(User::class.'::email contact', $fields);
        self::assertContains(User::class.'::displayName identity', $fields);
        self::assertContains(User::class.'::passwordHash credentials', $fields);
    }

    private function create(string $slug, string $email): CreatedTenant
    {
        return ($this->handler)(new CreateTenant('Test GmbH '.$slug, $slug, $email, 'Test Owner'));
    }

    private function memberships(): MembershipRepository
    {
        return self::getContainer()->get(MembershipRepository::class);
    }

    private function uniqueSlug(): string
    {
        return 't'.bin2hex(random_bytes(6));
    }
}
