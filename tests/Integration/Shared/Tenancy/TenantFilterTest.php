<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared\Tenancy;

use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Tenancy\TenantContextAlreadySet;
use App\Shared\Application\Tenancy\TenantContextMissing;
use App\Shared\Application\Tenancy\TenantOwnership;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Domain\Tenancy\TenantId;
use App\Tests\Fixtures\Tenancy\ProbeCategory;
use App\Tests\Fixtures\Tenancy\ProbeNote;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

/**
 * Tenant isolation on real MariaDB (S01-B03, S01-B04, S01-T04).
 */
#[Group('regression')]
#[Group('step-01')]
final class TenantFilterTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    private TenantContext $context;

    private TenantId $tenantA;

    private TenantId $tenantB;

    private ProbeNote $noteA;

    private ProbeNote $noteB;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();
        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->context = $container->get(TenantContext::class);

        $classes = [
            $this->entityManager->getClassMetadata(ProbeCategory::class),
            $this->entityManager->getClassMetadata(ProbeNote::class),
        ];
        // One statement drops both tables regardless of the foreign key order.
        $this->entityManager->getConnection()->executeStatement('DROP TABLE IF EXISTS test_probe_note, test_probe_category');
        new SchemaTool($this->entityManager)->createSchema($classes);

        $this->tenantA = TenantId::fromUuid(Uuid::v7());
        $this->tenantB = TenantId::fromUuid(Uuid::v7());

        $categoryB = new ProbeCategory($this->tenantB, 'B category');
        $this->noteA = new ProbeNote($this->tenantA, 'A note');
        $this->noteB = new ProbeNote($this->tenantB, 'B note', $categoryB);
        // A tenant-A note that wrongly points to a tenant-B category.
        $crossLink = new ProbeNote($this->tenantA, 'A note with B category', $categoryB);

        $this->context->runAsPlatform('Seed two tenants for the filter test', function () use ($categoryB, $crossLink): void {
            foreach ([$categoryB, $this->noteA, $this->noteB, $crossLink] as $entity) {
                $this->entityManager->persist($entity);
            }
            $this->entityManager->flush();
        });
        $this->entityManager->clear();
    }

    protected function tearDown(): void
    {
        $this->context->reset();
        parent::tearDown();
    }

    public function testQueriesWithoutTenantFailClosed(): void
    {
        $this->expectException(TenantContextMissing::class);

        $this->entityManager->getRepository(ProbeNote::class)->findAll();
    }

    public function testFindByIdOfAnotherTenantReturnsNothing(): void
    {
        $this->context->enter($this->tenantA);

        self::assertNotNull($this->entityManager->find(ProbeNote::class, $this->noteA->id));
        self::assertNull($this->entityManager->find(ProbeNote::class, $this->noteB->id));
    }

    public function testRepositoryDqlAndQueryBuilderReturnOnlyOwnRows(): void
    {
        $this->context->enter($this->tenantA);

        /** @var list<ProbeNote> $found */
        $found = $this->entityManager->getRepository(ProbeNote::class)->findBy([], ['title' => 'ASC']);
        self::assertSame(['A note', 'A note with B category'], $this->titles($found));

        /** @var list<ProbeNote> $dql */
        $dql = $this->entityManager->createQuery('SELECT n FROM '.ProbeNote::class.' n ORDER BY n.title')->getResult();
        self::assertSame(['A note', 'A note with B category'], $this->titles($dql));

        $count = $this->entityManager->createQueryBuilder()
            ->select('COUNT(n.id)')->from(ProbeNote::class, 'n')
            ->getQuery()->getSingleScalarResult();
        self::assertSame(2, (int) $count);
    }

    public function testJoinsDoNotExposeAnotherTenantsRows(): void
    {
        $this->context->enter($this->tenantA);

        $joined = $this->entityManager->createQuery(
            'SELECT n.title, c.name FROM '.ProbeNote::class.' n JOIN n.category c',
        )->getArrayResult();

        self::assertSame([], $joined);
    }

    public function testQueryCacheIsSeparatedPerTenant(): void
    {
        $dql = 'SELECT n.title FROM '.ProbeNote::class.' n ORDER BY n.title';

        $forA = $this->context->runAsTenant($this->tenantA, fn (): array => $this->entityManager->createQuery($dql)->getSingleColumnResult());
        $forB = $this->context->runAsTenant($this->tenantB, fn (): array => $this->entityManager->createQuery($dql)->getSingleColumnResult());

        self::assertSame(['A note', 'A note with B category'], $forA);
        self::assertSame(['B note'], $forB);
    }

    public function testPlatformAccessSeesAllTenantsAndRestoresTheFilter(): void
    {
        $this->context->enter($this->tenantA);

        $all = $this->context->runAsPlatform('Count all notes for the filter test', fn (): int => \count($this->entityManager->getRepository(ProbeNote::class)->findAll()));

        self::assertSame(3, $all);
        self::assertCount(2, $this->entityManager->getRepository(ProbeNote::class)->findAll());
    }

    public function testTheTenantCannotSwitchInsideOneRequest(): void
    {
        $this->context->enter($this->tenantA);

        $this->expectException(TenantContextAlreadySet::class);

        $this->context->runAsTenant($this->tenantB, static fn (): null => null);
    }

    public function testOwnershipGuardTreatsForeignEntitiesAsNotFound(): void
    {
        $ownership = new TenantOwnership($this->context);
        $foreign = $this->context->runAsPlatform('Load a foreign note for the guard test', fn (): ?ProbeNote => $this->entityManager->find(ProbeNote::class, $this->noteB->id));
        self::assertNotNull($foreign);

        $this->context->enter($this->tenantA);

        $this->expectException(ResourceNotFound::class);
        $ownership->require($foreign, 'Note');
    }

    /**
     * @param list<ProbeNote> $notes
     *
     * @return list<string>
     */
    private function titles(array $notes): array
    {
        return array_map(static fn (ProbeNote $note): string => $note->title, $notes);
    }
}
