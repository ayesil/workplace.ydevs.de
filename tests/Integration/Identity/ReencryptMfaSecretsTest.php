<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity;

use App\Identity\Application\Mfa\MfaCrypto;
use App\Identity\Domain\Mfa\MfaTotp;
use App\Identity\Domain\Mfa\MfaTotpRepository;
use App\Identity\Infrastructure\Mfa\SodiumMfaCrypto;
use App\Shared\Domain\Id\UserId;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Uid\Uuid;

/** Key rotation step 2 (S01-O01): `.env.test` sets a previous key for this test. */
#[Group('step-01')]
final class ReencryptMfaSecretsTest extends KernelTestCase
{
    public function testMovesSecretsOfThePreviousKeyToTheCurrentKey(): void
    {
        self::bootKernel();
        $previous = $_SERVER['MFA_ENCRYPTION_KEY_PREVIOUS'] ?? null;
        self::assertIsString($previous);
        $user = UserId::fromUuid(Uuid::v7());
        $totp = new MfaTotp(Uuid::v7(), $user, new SodiumMfaCrypto($previous)->encryptSecret('secret-bytes', $user), new DateTimeImmutable());
        self::getContainer()->get(MfaTotpRepository::class)->add($totp);
        self::getContainer()->get(EntityManagerInterface::class)->flush();
        $crypto = self::getContainer()->get(MfaCrypto::class);
        self::assertFalse($crypto->isCurrent($totp->encryptedSecret()));

        $tester = new CommandTester(new Application(self::$kernel ?? throw new LogicException())->find('app:mfa:reencrypt'));
        $tester->execute([]);
        $tester->assertCommandIsSuccessful();

        self::getContainer()->get(EntityManagerInterface::class)->refresh($totp);
        self::assertTrue($crypto->isCurrent($totp->encryptedSecret()));
        self::assertSame('secret-bytes', $crypto->decryptSecret($totp->encryptedSecret(), $user));
    }
}
