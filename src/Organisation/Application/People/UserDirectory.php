<?php

declare(strict_types=1);

namespace App\Organisation\Application\People;

use App\Identity\Application\Api\AccountSummary;
use App\Identity\Application\Api\IdentityFacade;
use App\Organisation\Application\Scope\OrganisationScopes;
use App\Organisation\Application\Structure\OrganisationProblem;
use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Department\DepartmentRepository;
use App\Organisation\Domain\Location\LocationId;
use App\Organisation\Domain\Profile\OrgProfileRepository;
use App\Organisation\Domain\Profile\ProfileData;
use App\Organisation\Domain\Team\TeamId;
use App\Organisation\Domain\Team\TeamRepository;
use App\Shared\Application\Permission\PermissionGrant;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Tenant\Application\Api\MemberSummary;
use App\Tenant\Application\Api\TenantDirectory;
use Collator;

/**
 * The people of the current tenant (S03-B06). The data comes from three
 * modules through their facades in a fixed number of queries; filtering and
 * sorting run in memory, which is fast enough for the target size (a few
 * thousand members per tenant, module spec §12).
 */
final readonly class UserDirectory
{
    public function __construct(
        private TenantDirectory $tenants,
        private IdentityFacade $identity,
        private OrgProfileRepository $profiles,
        private DepartmentRepository $departments,
        private TeamRepository $teams,
        private OrganisationScopes $scopes,
    ) {
    }

    /**
     * Only people inside $grant (S03-S02).
     *
     * @return array{items: list<UserRow>, total: int}
     */
    public function list(UserQuery $query, PermissionGrant $grant): array
    {
        $filter = $this->filter($query);
        $rows = array_values(array_filter($this->rows(), fn (UserRow $row): bool => $this->scopes->coversRow($grant, $row) && $filter($row)));
        $collator = new Collator('de_DE');
        $field = ltrim($query->sort, '-');
        $direction = str_starts_with($query->sort, '-') ? -1 : 1;
        usort($rows, static function (UserRow $a, UserRow $b) use ($collator, $field, $direction): int {
            $result = match ($field) {
                'status' => $a->status <=> $b->status,
                'joinedAt' => $a->joinedAt <=> $b->joinedAt,
                'personnelNumber' => strnatcasecmp($a->profile->personnelNumber ?? '', $b->profile->personnelNumber ?? ''),
                default => 0,
            };

            return $direction * (0 !== $result ? $result : (int) $collator->compare($a->displayName, $b->displayName));
        });

        return ['items' => \array_slice($rows, ($query->page - 1) * $query->perPage, $query->perPage), 'total' => \count($rows)];
    }

    /**
     * @throws ResourceNotFound when the membership is not one of the current
     *                          tenant or lies outside $grant (no hint that it exists)
     */
    public function get(MembershipId $membership, PermissionGrant $grant): UserRow
    {
        foreach ($this->rows($membership) as $row) {
            if ($this->scopes->coversRow($grant, $row)) {
                return $row;
            }
        }

        throw ResourceNotFound::of('Membership');
    }

    /**
     * @return list<UserRow>
     */
    private function rows(?MembershipId $only = null): array
    {
        $members = array_values(array_filter($this->tenants->members(), static fn (MemberSummary $member): bool => !$only instanceof MembershipId || $member->membershipId->equals($only)));
        $accounts = $this->identity->accountSummaries(array_map(static fn (MemberSummary $member): UserId => $member->userId, $members));
        $profiles = $this->profiles->all();
        $teamsOf = [];
        foreach ($this->teams->allMembers() as $teamMember) {
            $teamsOf[$teamMember->membershipId()->toString()][] = $teamMember->teamId()->toString();
        }

        $rows = [];
        foreach ($members as $member) {
            $account = $accounts[$member->userId->toString()] ?? null;
            if (!$account instanceof AccountSummary) {
                continue;
            }
            $id = $member->membershipId->toString();
            $rows[] = new UserRow($member->membershipId, $account->displayName, $account->email, $member->status, $member->joinedAt, $member->roles, ($profiles[$id] ?? null)?->data() ?? new ProfileData(), $teamsOf[$id] ?? []);
        }

        return $rows;
    }

    /**
     * @return callable(UserRow): bool
     */
    private function filter(UserQuery $query): callable
    {
        $departmentPaths = [];
        if ($query->department instanceof DepartmentId) {
            try {
                $root = $this->departments->get($query->department);
            } catch (ResourceNotFound) {
                throw OrganisationProblem::unknownUnit();
            }
            foreach ($this->departments->all() as $department) {
                if ($root->contains($department)) {
                    $departmentPaths[$department->id()->toString()] = true;
                }
            }
        }
        $search = null === $query->search ? null : mb_strtolower(trim($query->search));

        return static function (UserRow $row) use ($query, $departmentPaths, $search): bool {
            if (null !== $query->status && $row->status !== $query->status) {
                return false;
            }
            if ($query->department instanceof DepartmentId && !isset($departmentPaths[$row->profile->department?->toString() ?? ''])) {
                return false;
            }
            if ($query->location instanceof LocationId && $row->profile->location?->toString() !== $query->location->toString()) {
                return false;
            }
            if ($query->team instanceof TeamId && !\in_array($query->team->toString(), $row->teamIds, true)) {
                return false;
            }
            if (null !== $query->roleId && !isset($row->roles[$query->roleId])) {
                return false;
            }
            if (null !== $search && '' !== $search) {
                $haystack = mb_strtolower($row->displayName.' '.($row->profile->personnelNumber ?? '').' '.($row->email ?? ''));

                return str_contains($haystack, $search);
            }

            return true;
        };
    }
}
