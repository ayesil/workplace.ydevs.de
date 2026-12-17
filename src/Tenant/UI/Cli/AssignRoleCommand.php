<?php

declare(strict_types=1);

namespace App\Tenant\UI\Cli;

use App\Identity\Application\Api\IdentityFacade;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Id\UserId;
use App\Tenant\Application\Console\TenantCommandScope;
use App\Tenant\Domain\Membership;
use App\Tenant\Domain\MembershipRepository;
use App\Tenant\Domain\Role\MembershipRole;
use App\Tenant\Domain\Role\Role;
use App\Tenant\Domain\Role\RoleRepository;
use App\Tenant\Domain\Tenant;
use InvalidArgumentException;
use Psr\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Operator tool for tenants created before roles existed, or a tenant that
 * lost its last role manager. Members use the roles API, where delegation
 * applies.
 */
#[AsCommand(name: 'app:tenant:assign-role', description: 'Give a member a role by template key or role name.')]
final readonly class AssignRoleCommand
{
    public function __construct(
        private TenantCommandScope $scope,
        private IdentityFacade $identity,
        private MembershipRepository $memberships,
        private RoleRepository $roles,
        private TransactionRunner $transactions,
        private IdGenerator $ids,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Tenant ID or slug (required)')]
        string $tenant = '',
        #[Option(description: 'E-mail address of the member (required)')]
        string $email = '',
        #[Option(description: 'Template key (owner, admin, employee, auditor) or role name (required)')]
        string $role = '',
    ): int {
        try {
            $message = $this->scope->run($tenant, fn (Tenant $current): string => $this->transactions->run(function () use ($current, $email, $role): string {
                $userId = $this->identity->accountIdByEmail($email);
                $membership = $userId instanceof UserId ? $this->memberships->findForUser($userId) : null;
                if (!$membership instanceof Membership) {
                    throw new InvalidArgumentException('This e-mail address has no membership in the tenant.');
                }

                $target = $this->roles->findByTemplate($role) ?? $this->roles->findByName($role);
                if (!$target instanceof Role) {
                    throw new InvalidArgumentException('Unknown role. Run app:permissions:sync to create the template roles.');
                }

                foreach ($this->roles->assignmentsOf($membership->id()) as $assignment) {
                    if ($assignment->roleId()->equals($target->id())) {
                        return 'The member already has this role.';
                    }
                }

                $this->roles->assign(new MembershipRole($this->ids->generate(), $current->id(), $membership->id(), $target->id(), $this->clock->now()));

                return \sprintf('Role "%s" assigned.', $target->name());
            }));
        } catch (InvalidArgumentException $invalidArgumentException) {
            $io->error($invalidArgumentException->getMessage());

            return Command::INVALID;
        }

        $io->success($message);

        return Command::SUCCESS;
    }
}
