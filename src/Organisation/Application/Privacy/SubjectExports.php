<?php

declare(strict_types=1);

namespace App\Organisation\Application\Privacy;

use App\Identity\Application\Api\AccountSummary;
use App\Identity\Application\Api\CurrentSession;
use App\Identity\Application\Api\IdentityFacade;
use App\Identity\Application\Api\SessionPrincipal;
use App\Organisation\Domain\Privacy\ExportStatus;
use App\Organisation\Domain\Privacy\SubjectExport;
use App\Organisation\Domain\Privacy\SubjectExportRepository;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Privacy\PersonalDataHandlers;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Tenant\Application\Api\TenantDirectory;
use League\Flysystem\FilesystemOperator;
use Psr\Clock\ClockInterface;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;
use ZipArchive;

/**
 * Subject exports (S03-B18, S03-S07): queued by HR, built by a task into an
 * encrypted ZIP (JSON per module and a README), downloadable once by the
 * requester, deleted after 7 days at the latest.
 */
final readonly class SubjectExports
{
    public function __construct(
        private SubjectExportRepository $exports,
        private PersonalDataHandlers $handlers,
        private SubjectErasure $subjects,
        private ExportCrypto $crypto,
        private ExportReadyMailer $mailer,
        private TenantDirectory $directory,
        private IdentityFacade $identity,
        private CurrentSession $session,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private IdGenerator $ids,
        private ClockInterface $clock,
        private AuditLog $audit,
        #[Autowire(service: 'default.storage')]
        private FilesystemOperator $storage,
    ) {
    }

    public function request(MembershipId $subject): SubjectExport
    {
        $requester = $this->principal();
        if (null === $this->directory->subjectOf($subject)) {
            throw ResourceNotFound::of('Membership');
        }

        return $this->transactions->run(function () use ($subject, $requester): SubjectExport {
            $export = new SubjectExport($this->ids->generate(), $this->tenantContext->tenantId(), $subject->uuid(), $requester->membershipId->uuid(), $this->clock->now());
            $this->exports->add($export);
            $this->audit->record(AuditAction::ExportRequested, ['exportId' => $export->id()->toRfc4122()], 'Membership', $subject->toString());

            return $export;
        });
    }

    /**
     * @return list<SubjectExport> exports the current member requested
     */
    public function mine(): array
    {
        return $this->exports->requestedBy($this->principal()->membershipId->uuid());
    }

    /** Builds a queued export in the current tenant; called by `BuildSubjectExportsTask`. */
    public function build(Uuid $id): void
    {
        $this->transactions->run(function () use ($id): void {
            $export = $this->exports->get($id);
            if (ExportStatus::Queued !== $export->status()) {
                return;
            }
            $subject = $this->directory->subjectOf(MembershipId::fromUuid($export->subjectMembershipId()));
            if (null === $subject) {
                // Erased before the export ran: nothing left to export.
                $this->exports->remove($export);

                return;
            }

            $sections = [];
            $dataSubject = $this->subjects->subject(MembershipId::fromUuid($export->subjectMembershipId()));
            foreach ($this->handlers->exporters() as $exporter) {
                $sections[$exporter->section()] = $exporter->export($dataSubject);
            }
            $this->storage->write($export->path(), $this->crypto->encrypt($this->zip($sections), $export->id()->toRfc4122()));
            $export->markReady($this->clock->now());
        });

        $this->notify($id);
    }

    /** The decrypted ZIP; the file is deleted, so a second download fails (S03-S07). */
    public function download(Uuid $id): string
    {
        $requester = $this->principal();

        return $this->transactions->run(function () use ($id, $requester): string {
            $export = $this->exports->get($id);
            if (!$export->requestedBy()->equals($requester->membershipId->uuid())) {
                throw ResourceNotFound::of('SubjectExport');
            }
            if (ExportStatus::Queued === $export->status()) {
                throw PrivacyProblem::exportNotReady();
            }
            if (ExportStatus::Ready !== $export->status() || !$this->storage->fileExists($export->path())) {
                throw PrivacyProblem::exportGone();
            }

            $zip = $this->crypto->decrypt($this->storage->read($export->path()), $export->id()->toRfc4122());
            $this->storage->delete($export->path());
            $export->markDownloaded();
            $this->audit->record(AuditAction::ExportDownloaded, ['exportId' => $export->id()->toRfc4122()], 'Membership', $export->subjectMembershipId()->toRfc4122());

            return $zip;
        });
    }

    /** Deletes the file and the row after the deadline; called in the export's tenant. */
    public function expire(Uuid $id): void
    {
        $this->transactions->run(function () use ($id): void {
            $export = $this->exports->get($id);
            if ($this->storage->fileExists($export->path())) {
                $this->storage->delete($export->path());
            }
            $this->exports->remove($export);
        });
    }

    public function get(Uuid $id): SubjectExport
    {
        $export = $this->exports->get($id);
        if (!$export->requestedBy()->equals($this->principal()->membershipId->uuid())) {
            throw ResourceNotFound::of('SubjectExport');
        }

        return $export;
    }

    /**
     * @param array<string, array<string, mixed>> $sections
     */
    private function zip(array $sections): string
    {
        $file = tempnam(sys_get_temp_dir(), 'wp-export-');
        if (false === $file) {
            throw new RuntimeException('No temporary file for the export.');
        }

        try {
            $zip = new ZipArchive();
            if (true !== $zip->open($file, ZipArchive::OVERWRITE)) {
                throw new RuntimeException('The export ZIP cannot be created.');
            }
            $zip->addFromString('README.txt', self::readme(array_keys($sections)));
            foreach ($sections as $name => $data) {
                $zip->addFromString($name.'.json', json_encode($data, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR));
            }
            $zip->close();

            $content = file_get_contents($file);
            if (false === $content) {
                throw new RuntimeException('The export ZIP cannot be read.');
            }

            return $content;
        } finally {
            @unlink($file);
        }
    }

    /**
     * @param list<string> $sections
     */
    private static function readme(array $sections): string
    {
        return "Workplace – Datenauskunft nach Art. 15 und 20 DSGVO / data export under Art. 15 and 20 GDPR\n\n"
            ."Jede JSON-Datei enthält die Daten eines Bereichs. Each JSON file holds the data of one area:\n\n"
            .implode("\n", array_map(static fn (string $section): string => '- '.$section.'.json', $sections))."\n\n"
            ."Passwörter, Schlüssel und Prüfsummen sind nicht enthalten. Passwords, keys and hashes are not included.\n";
    }

    private function notify(Uuid $id): void
    {
        $export = $this->exports->get($id);
        if (ExportStatus::Ready !== $export->status()) {
            return;
        }
        $user = $this->directory->activeUserOf(MembershipId::fromUuid($export->requestedBy()));
        $account = $user instanceof UserId ? $this->identity->accountSummary($user) : null;
        if ($account instanceof AccountSummary && null !== $account->email) {
            $this->mailer->send($account->email, $account->displayName, $this->directory->name($this->tenantContext->tenantId()) ?? '', $account->locale);
        }
    }

    private function principal(): SessionPrincipal
    {
        return $this->session->principal() ?? throw ResourceNotFound::of('Membership');
    }
}
