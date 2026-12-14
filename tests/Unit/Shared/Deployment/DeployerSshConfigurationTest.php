<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Deployment;

use Deployer\Deployer;
use Deployer\Host\Host;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Workplace\Deploy\SshIdentityConfigurator;

require_once __DIR__.'/../../../../tools/deploy/configure-ssh-identity.php';

final class DeployerSshConfigurationTest extends TestCase
{
    protected function setUp(): void
    {
        new Deployer(new Application());
    }

    public function testAgentIdentityIsUsedWhenNoIdentityFileIsConfigured(): void
    {
        $host = new Host('staging');

        SshIdentityConfigurator::configure($host, null);

        self::assertNull($host->getIdentityFile());
        self::assertNull($host->getSshArguments());
    }

    public function testIdentityFileDisablesOtherSshIdentities(): void
    {
        $host = new Host('staging');

        SshIdentityConfigurator::configure($host, '/tmp/deploy-key');

        self::assertSame('/tmp/deploy-key', $host->getIdentityFile());
        self::assertSame(['-o IdentitiesOnly=yes'], $host->getSshArguments());
    }
}
