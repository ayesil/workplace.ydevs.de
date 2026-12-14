<?php

declare(strict_types=1);

namespace Workplace\Deploy;

use Deployer\Host\Host;

function configureSshIdentity(Host $host, ?string $identityFile): void
{
    if (null === $identityFile || '' === $identityFile) {
        return;
    }

    $host->setIdentityFile($identityFile);
    $host->setSshArguments(['-o IdentitiesOnly=yes']);
}
