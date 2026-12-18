<?php

declare(strict_types=1);

namespace App\Organisation\Infrastructure\Privacy;

use App\Organisation\Domain\Invitation\Invitation;
use App\Organisation\Domain\Privacy\SubjectExport;
use App\Organisation\Domain\Privacy\SubjectExportRepository;
use App\Organisation\Domain\Profile\OrgProfile;
use App\Organisation\Domain\Team\TeamMember;
use App\Shared\Application\Privacy\DataSubject;
use App\Shared\Application\Privacy\PersonalDataEraser;
use App\Shared\Application\Privacy\PersonalDataExporter;
use Doctrine\DBAL\Connection;
use League\Flysystem\FilesystemOperator;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Profile, team memberships, invitations and open exports of a person (S03-B18, B19). */
final readonly class OrganisationPersonalData implements PersonalDataExporter, PersonalDataEraser
{
    public function __construct(
        private Connection $connection,
        private SubjectExportRepository $exports,
        #[Autowire(service: 'default.storage')]
        private FilesystemOperator $storage,
    ) {
    }

    public function section(): string
    {
        return 'organisation';
    }

    public function order(): int
    {
        return 10;
    }

    public function covers(): array
    {
        return [OrgProfile::class, TeamMember::class, Invitation::class, SubjectExport::class];
    }

    public function export(DataSubject $subject): array
    {
        [$tenant, $membership] = $this->keys($subject);
        $profile = $this->connection->fetchAssociative(
            'SELECT p.job_title, p.personnel_number, p.start_date, d.name AS department, l.name AS location, LOWER(HEX(p.manager_membership_id)) AS manager_membership
               FROM organisation_profile p
               LEFT JOIN organisation_department d ON d.id = p.department_id
               LEFT JOIN organisation_location l ON l.id = p.location_id
              WHERE p.tenant_id = ? AND p.membership_id = ?',
            [$tenant, $membership],
        );
        $teams = $this->connection->fetchFirstColumn(
            'SELECT t.name FROM organisation_team_member m JOIN organisation_team t ON t.id = m.team_id WHERE m.tenant_id = ? AND m.membership_id = ? ORDER BY t.name',
            [$tenant, $membership],
        );
        $invitations = null === $subject->email ? [] : $this->connection->fetchAllAssociative(
            'SELECT channel, status, email, first_name, personnel_number, created_at, closed_at FROM organisation_invitation WHERE tenant_id = ? AND email = ? ORDER BY created_at',
            [$tenant, mb_strtolower($subject->email)],
        );

        return ['profile' => false === $profile ? null : $profile, 'teams' => $teams, 'invitations' => $invitations];
    }

    public function erase(DataSubject $subject): int
    {
        [$tenant, $membership] = $this->keys($subject);
        $count = 0;
        $count += $this->run('DELETE FROM organisation_profile WHERE tenant_id = ? AND membership_id = ?', [$tenant, $membership]);
        $count += $this->run('DELETE FROM organisation_team_member WHERE tenant_id = ? AND membership_id = ?', [$tenant, $membership]);
        // References from other records stay as content; only the link to the person goes.
        $count += $this->run('UPDATE organisation_profile SET manager_membership_id = NULL WHERE tenant_id = ? AND manager_membership_id = ?', [$tenant, $membership]);
        $count += $this->run('UPDATE organisation_team SET lead_membership_id = NULL WHERE tenant_id = ? AND lead_membership_id = ?', [$tenant, $membership]);
        $count += $this->run('UPDATE organisation_department SET head_membership_id = NULL WHERE tenant_id = ? AND head_membership_id = ?', [$tenant, $membership]);
        $count += $this->run('UPDATE organisation_invitation SET invited_by = NULL WHERE tenant_id = ? AND invited_by = ?', [$tenant, $membership]);
        $count += $this->run('UPDATE organisation_invitation SET accepted_membership_id = NULL WHERE tenant_id = ? AND accepted_membership_id = ?', [$tenant, $membership]);
        foreach ($this->exports->ofSubject($subject->membership->uuid()) as $export) {
            if ($this->storage->fileExists($export->path())) {
                $this->storage->delete($export->path());
            }
            $this->exports->remove($export);
            ++$count;
        }
        if (null !== $subject->email) {
            $email = mb_strtolower($subject->email);
            $this->run('DELETE t FROM organisation_invitation_token t JOIN organisation_invitation i ON i.id = t.invitation_id WHERE i.tenant_id = ? AND i.email = ?', [$tenant, $email]);
            $count += $this->run('DELETE FROM organisation_invitation WHERE tenant_id = ? AND email = ?', [$tenant, $email]);
        }

        return $count;
    }

    /**
     * @return array{string, string}
     */
    private function keys(DataSubject $subject): array
    {
        return [$subject->tenant->uuid()->toBinary(), $subject->membership->uuid()->toBinary()];
    }

    /**
     * @param list<mixed> $params
     */
    private function run(string $sql, array $params): int
    {
        return (int) $this->connection->executeStatement($sql, $params);
    }
}
