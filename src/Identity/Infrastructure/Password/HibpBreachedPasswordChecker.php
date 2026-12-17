<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Password;

use App\Identity\Application\Password\BreachedPasswordChecker;
use Psr\Log\LoggerInterface;
use SensitiveParameter;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Have I Been Pwned "range" API with k-anonymity: only the first five hex
 * characters of the SHA-1 hash leave the server, and padding hides the size
 * of the answer (https://haveibeenpwned.com/API/v3#PwnedPasswords).
 * When the service is unreachable the check is skipped and logged.
 */
#[AsAlias(BreachedPasswordChecker::class)]
final readonly class HibpBreachedPasswordChecker implements BreachedPasswordChecker
{
    public function __construct(
        #[Target('hibp.client')]
        private HttpClientInterface $client,
        private LoggerInterface $logger,
    ) {
    }

    public function isBreached(#[SensitiveParameter] string $plainPassword): ?bool
    {
        $hash = strtoupper(sha1($plainPassword));
        $prefix = substr($hash, 0, 5);
        $suffix = substr($hash, 5);

        try {
            $body = $this->client->request('GET', 'range/'.$prefix, ['headers' => ['Add-Padding' => 'true']])->getContent();
        } catch (ExceptionInterface $exception) {
            $this->logger->warning('Breached-password check skipped: the service is unreachable.', ['error' => $exception::class]);

            return null;
        }

        foreach (explode("\n", $body) as $line) {
            $parts = explode(':', trim($line));
            if (2 === \count($parts) && hash_equals($suffix, $parts[0])) {
                // Padding entries have a count of 0.
                return (int) $parts[1] > 0;
            }
        }

        return false;
    }
}
