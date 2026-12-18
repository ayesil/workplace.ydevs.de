<?php

declare(strict_types=1);

namespace App\Organisation\Infrastructure\Mail;

use App\Organisation\Application\Invitation\InvitationMailer;
use SensitiveParameter;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Contracts\Translation\TranslatorInterface;

#[AsAlias(InvitationMailer::class)]
final readonly class SymfonyInvitationMailer implements InvitationMailer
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

    public function send(string $email, ?string $firstName, string $tenantName, string $inviterName, #[SensitiveParameter] string $token, int $validDays, string $locale): void
    {
        $message = new TemplatedEmail()
            ->from(Address::create($this->from))
            ->to(new Address($email, $firstName ?? ''))
            ->subject($this->translator->trans('invitation.subject', ['tenant' => $tenantName], 'emails', $locale))
            ->htmlTemplate('emails/organisation/invitation.html.twig')
            ->textTemplate('emails/organisation/invitation.txt.twig')
            ->locale($locale)
            ->context([
                'name' => $firstName,
                'tenant' => $tenantName,
                'inviter' => $inviterName,
                // In the fragment, the token never reaches server logs or a Referer header.
                'inviteUrl' => rtrim($this->appUrl, '/').'/invite#'.$token,
                'days' => $validDays,
                'locale' => $locale,
            ]);
        $message->getHeaders()->addTextHeader('Auto-Submitted', 'auto-generated');

        $this->mailer->send($message);
    }
}
