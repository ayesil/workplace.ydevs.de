<?php

declare(strict_types=1);

namespace App\Tenant\Application\CreateTenant;

use App\Identity\Application\Api\IdentityFacade;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Permission\RoleTemplate;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Tenancy\TenantId;
use App\Tenant\Application\Roles\TemplateRoles;
use App\Tenant\Domain\Membership;
use App\Tenant\Domain\MembershipRepository;
use App\Tenant\Domain\Role\MembershipRole;
use App\Tenant\Domain\Role\RoleRepository;
use App\Tenant\Domain\Tenant;
use App\Tenant\Domain\TenantRepository;
use App\Tenant\Domain\TenantSlug;
use Psr\Clock\ClockInterface;

/**
 * Creates a tenant with its first owner in one transaction (S01-B09). The owner
 * account is reused when the e-mail address already exists. The tenant gets
 * the template roles and the owner gets the owner role (S01-B25). The owner
 * sets a password through "forgot password" (S01-B17).
 */
final readonly class CreateTenantHandler
{
    public function __construct(
        private TenantRepository $tenants,
        private MembershipRepository $memberships,
        private IdentityFacade $identity,
        private TemplateRoles $templateRoles,
        private RoleRepository $roles,
        private TenantContext $context,
        private TransactionRunner $transaction,
        private IdGenerator $ids,
        private ClockInterface $clock,
        private AuditLog $audit,
    ) {
    }

    /**
     * @throws TenantSlugTaken
     */
    public function __invoke(CreateTenant $command): CreatedTenant
    {
        $slug = TenantSlug::fromString($command->slug);

        return $this->transaction->run(function () use ($command, $slug): CreatedTenant {
            if ($this->tenants->findBySlug($slug) instanceof Tenant) {
                throw TenantSlugTaken::create($slug->value);
            }

            $now = $this->clock->now();
            $tenant = new Tenant(TenantId::fromUuid($this->ids->generate()), $slug, $command->name, $now);
            $this->tenants->add($tenant);

            $ownerId = $this->identity->findOrCreateAccount($command->ownerEmail, $command->ownerName, $tenant->locale());

            return $this->context->runAsTenant($tenant->id(), function () use ($tenant, $ownerId, $now): CreatedTenant {
                $membership = new Membership(MembershipId::fromUuid($this->ids->generate()), $tenant->id(), $ownerId, $now);
                $membership->activate($now);

                $this->memberships->add($membership);
                $owner = $this->templateRoles->ensure($tenant->id())[RoleTemplate::Owner->value];
                $this->roles->assign(new MembershipRole($this->ids->generate(), $tenant->id(), $membership->id(), $owner->id(), $now));
                $this->audit->record(AuditAction::TenantCreated, ['slug' => $tenant->slug()->value], 'Tenant', $tenant->id()->toString(), $tenant->id());

                return new CreatedTenant($tenant->id(), $ownerId, $membership->id());
            });
        });
    }
}
