<?php

declare(strict_types=1);

namespace App\Platform\Infrastructure\Mail;

use App\Identity\Application\Api\AccountSummary;
use App\Identity\Application\Api\IdentityFacade;
use App\Platform\Application\BreakGlassNotifier;
use App\Platform\Domain\BreakGlassGrant;
use App\Tenant\Application\Api\TenantDirectory;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Contracts\Translation\TranslatorInterface;

/** Queued on the async transport like every e-mail (messenger.yaml). */
#[AsAlias(BreakGlassNotifier::class)]
final readonly class BreakGlassMailNotifier implements BreakGlassNotifier
{
    public function __construct(
        private TenantDirectory $tenants,
        private IdentityFacade $identity,
        private MailerInterface $mailer,
        private TranslatorInterface $translator,
        #[Autowire(env: 'MAILER_FROM')]
        private string $from,
    ) {
    }

    public function started(BreakGlassGrant $grant): void
    {
        $tenantName = $this->tenants->name($grant->tenantId()) ?? '';
        foreach ($this->tenants->ownerAccounts($grant->tenantId()) as $ownerId) {
            $owner = $this->identity->accountSummary($ownerId);
            if (!$owner instanceof AccountSummary || null === $owner->email) {
                continue;
            }

            $locale = str_starts_with($owner->locale, 'en') ? 'en' : 'de';
            $this->mailer->send(new TemplatedEmail()
                ->from(Address::create($this->from))
                ->to(new Address($owner->email, $owner->displayName))
                ->subject($this->translator->trans('break_glass.subject', ['tenant' => $tenantName], 'emails', $locale))
                ->textTemplate('emails/platform/break_glass_started.txt.twig')
                ->locale($locale)
                ->context([
                    'name' => $owner->displayName,
                    'tenant' => $tenantName,
                    'reason' => $grant->reason(),
                    'ticket' => $grant->ticket(),
                    'minutes' => $grant->minutes(),
                    'expiresAt' => $grant->expiresAt(),
                    'locale' => $locale,
                ]));
        }
    }
}
