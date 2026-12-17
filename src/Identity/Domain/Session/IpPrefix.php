<?php

declare(strict_types=1);

namespace App\Identity\Domain\Session;

/**
 * Keeps only the network part of a client address: /24 for IPv4 and /48 for
 * IPv6 (platform-kernel spec, privacy table). The full address is never stored.
 */
final readonly class IpPrefix
{
    private function __construct(public string $value)
    {
    }

    public static function fromAddress(?string $address): ?self
    {
        if (null === $address) {
            return null;
        }

        $packed = @inet_pton($address);
        if (false === $packed) {
            return null;
        }

        if (4 === \strlen($packed)) {
            $network = substr($packed, 0, 3)."\0";

            return new self(inet_ntop($network).'/24');
        }

        $network = substr($packed, 0, 6).str_repeat("\0", 10);

        return new self(inet_ntop($network).'/48');
    }
}
