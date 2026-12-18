<?php

declare(strict_types=1);

namespace App\Organisation\Application\Setup;

use App\Organisation\Application\Invitation\ManageInvitations;
use App\Organisation\Application\Invitation\NewInvitation;
use App\Organisation\Application\Structure\ManageDepartments;
use App\Organisation\Application\Structure\ManageLocations;
use App\Organisation\Domain\Department\Department;
use App\Organisation\Domain\Department\DepartmentRepository;
use App\Organisation\Domain\Invitation\InvitationChannel;
use App\Organisation\Domain\Location\Bundesland;
use App\Organisation\Domain\Location\Location;
use App\Organisation\Domain\Location\LocationRepository;
use App\Organisation\Domain\Setup\SetupState;
use App\Organisation\Domain\Setup\SetupStateRepository;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Tenant\Application\Api\MemberRoles;
use App\Tenant\Application\Api\TenantModules;
use Psr\Clock\ClockInterface;

/**
 * Setup wizard (S03-B13, US-ORG-001): saves the answers per step and applies
 * them in one transaction. Applying again creates nothing twice: every
 * suggestion has a stable key, and existing units with the same name count
 * as applied.
 */
final readonly class SetupWizard
{
    public function __construct(
        private SetupStateRepository $states,
        private LocationRepository $locations,
        private DepartmentRepository $departments,
        private ManageLocations $manageLocations,
        private ManageDepartments $manageDepartments,
        private ManageInvitations $invitations,
        private MemberRoles $roles,
        private TenantModules $modules,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private ClockInterface $clock,
        private AuditLog $audit,
    ) {
    }

    public function state(): ?SetupState
    {
        return $this->states->find();
    }

    public function save(int $step, SetupAnswers $answers): SetupState
    {
        return $this->transactions->run(function () use ($step, $answers): SetupState {
            $state = $this->stateOrNew();
            $state->save($step, $answers->toArray(), $this->clock->now());

            return $state;
        });
    }

    /**
     * @return array{locations: int, departments: int, modules: int, invitations: int}
     */
    public function apply(): array
    {
        return $this->transactions->run(function (): array {
            $state = $this->stateOrNew();
            $answers = SetupAnswers::fromArray($state->answers());
            $created = ['locations' => 0, 'departments' => 0, 'modules' => 0, 'invitations' => 0];

            foreach ($answers->locations as $location) {
                $key = 'location:'.mb_strtolower($location['name']);
                if (!$state->wasApplied($key) && !$this->locations->findByName($location['name']) instanceof Location) {
                    $this->manageLocations->create($location['name'], Bundesland::from($location['bundesland']), 'Europe/Berlin', null);
                    ++$created['locations'];
                }
                $state->markApplied($key);
            }

            foreach ($answers->departments as $name) {
                $key = 'department:'.mb_strtolower($name);
                if (!$state->wasApplied($key) && !$this->departments->findSibling(null, $name) instanceof Department) {
                    $this->manageDepartments->create($name, null, null, null);
                    ++$created['departments'];
                }
                $state->markApplied($key);
            }

            $created['modules'] = $this->modules->enable($answers->modules);

            foreach ($answers->admins as $admin) {
                $key = 'invitation:'.$admin['email'];
                if (!$state->wasApplied($key) && $this->invitations->canInvite($admin['email'])) {
                    $roleId = $this->roles->templateRoleId($admin['role']);
                    $this->invitations->create(new NewInvitation(InvitationChannel::Email, $admin['email'], roleIds: null === $roleId ? [] : [$roleId]));
                    ++$created['invitations'];
                }
                $state->markApplied($key);
            }

            $state->complete($created, $this->clock->now());
            $this->audit->record(AuditAction::SetupApplied, $created);

            return $created;
        });
    }

    private function stateOrNew(): SetupState
    {
        $state = $this->states->find();
        if (!$state instanceof SetupState) {
            $state = new SetupState($this->tenantContext->tenantId(), $this->clock->now());
            $this->states->add($state);
        }

        return $state;
    }
}
