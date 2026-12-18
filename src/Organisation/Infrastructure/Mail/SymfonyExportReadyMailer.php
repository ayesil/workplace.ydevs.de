<?php

declare(strict_types=1);

namespace App\Organisation\Infrastructure\Mail;

use App\Organisation\Application\Privacy\ExportReadyMailer;
use App\Organisation\Domain\Privacy\SubjectExport;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Contracts\Translation\TranslatorInterface;

#[AsAlias(ExportReadyMailer::class)]
final readonly class SymfonyExportReadyMailer implements ExportReadyMailer
{
    public function __construct(
        private MailerInterface $mailer,
        private TranslatorInterface $translator,
        #[Autowire(env: 'MAILER_FROM')]
        private string $from,
        #[Autowire(env: 'DEFAULT_URI')]
        private string $appUrl,
    ) {
    }

    public function send(string $email, string $name, string $tenantName, string $locale): void
    {
        $message = new TemplatedEmail()
            ->from(Address::create($this->from))
            ->to(new Address($email, $name))
            ->subject($this->translator->trans('export_ready.subject', ['tenant' => $tenantName], 'emails', $locale))
            ->htmlTemplate('emails/organisation/export_ready.html.twig')
            ->textTemplate('emails/organisation/export_ready.txt.twig')
            ->locale($locale)
            ->context([
                'name' => $name,
                'tenant' => $tenantName,
                'url' => rtrim($this->appUrl, '/').'/admin/privacy',
                'days' => SubjectExport::KEEP_DAYS,
                'locale' => $locale,
            ]);
        $message->getHeaders()->addTextHeader('Auto-Submitted', 'auto-generated');

        $this->mailer->send($message);
    }
}
