<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Mail;

use App\Identity\Application\Password\PasswordResetMailer;
use App\Identity\Domain\EmailAddress;
use App\Identity\Domain\User;
use DateTimeImmutable;
use LogicException;
use SensitiveParameter;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The mailer routes `SendEmailMessage` to the async transport, so the request
 * only queues the e-mail (messenger.yaml).
 */
#[AsAlias(PasswordResetMailer::class)]
final readonly class SymfonyPasswordResetMailer implements PasswordResetMailer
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

    public function send(User $user, #[SensitiveParameter] string $token, DateTimeImmutable $expiresAt): void
    {
        $email = $user->email();
        if (!$email instanceof EmailAddress) {
            throw new LogicException('A password reset needs an e-mail address.');
        }

        $locale = str_starts_with($user->locale(), 'en') ? 'en' : 'de';
        $message = new TemplatedEmail()
            ->from(Address::create($this->from))
            ->to(new Address($email->value, $user->displayName()))
            ->subject($this->translator->trans('password_reset.subject', domain: 'emails', locale: $locale))
            ->htmlTemplate('emails/identity/password_reset.html.twig')
            ->textTemplate('emails/identity/password_reset.txt.twig')
            ->locale($locale)
            ->context([
                'name' => $user->displayName(),
                // In the fragment, the token never reaches server logs or a Referer header.
                'resetUrl' => rtrim($this->appUrl, '/').'/password/reset#'.$token,
                'minutes' => 30,
                'locale' => $locale,
            ]);
        $message->getHeaders()->addTextHeader('Auto-Submitted', 'auto-generated');

        $this->mailer->send($message);
    }
}
