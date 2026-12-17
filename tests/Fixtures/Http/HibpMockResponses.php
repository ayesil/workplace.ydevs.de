<?php

declare(strict_types=1);

namespace App\Tests\Fixtures\Http;

use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Answers the breached-password range API in tests. A password is "breached"
 * when it is in self::BREACHED; "unreachable" simulates an outage.
 */
final class HibpMockResponses
{
    public const array BREACHED = ['Passwort123456', 'qwertzuiopü1'];

    public static bool $unreachable = false;

    public function __invoke(string $method, string $url): ResponseInterface
    {
        if (self::$unreachable || !str_starts_with($url, 'https://api.pwnedpasswords.com/range/')) {
            return new MockResponse('', ['error' => 'Network disabled in tests.']);
        }

        $prefix = substr($url, -5);
        $lines = ['0000000000000000000000000000000000A:0'];
        foreach (self::BREACHED as $password) {
            $hash = strtoupper(sha1($password));
            if (str_starts_with($hash, $prefix)) {
                $lines[] = substr($hash, 5).':42';
            }
        }

        return new MockResponse(implode("\r\n", $lines));
    }
}
