<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity;

use App\Identity\Domain\EmailAddress;
use App\Identity\Domain\User;
use App\Identity\Domain\UserStatus;
use App\Shared\Domain\Id\UserId;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

final class UserTest extends TestCase
{
    public function testNormalisesTheEmailAddress(): void
    {
        $email = EmailAddress::fromString('  Erika.Musterfrau@Example.TEST ');

        self::assertSame('erika.musterfrau@example.test', $email->value);
        self::assertTrue($email->equals(EmailAddress::fromString('erika.musterfrau@example.test')));
    }

    #[DataProvider('invalidEmails')]
    public function testRejectsInvalidEmailAddresses(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);

        EmailAddress::fromString($value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidEmails(): iterable
    {
        yield 'empty' => ['  '];
        yield 'no at' => ['erika.example.test'];
        yield 'too long' => [str_repeat('a', 250).'@example.test'];
    }

    public function testAccountsWithoutEmailAndWithoutPassword(): void
    {
        $user = new User(UserId::fromUuid(Uuid::v7()), null, ' Ali Yılmaz ', 'de', new DateTimeImmutable());

        self::assertNull($user->email());
        self::assertSame('Ali Yılmaz', $user->displayName());
        self::assertFalse($user->hasPassword());
        self::assertSame(UserStatus::Active, $user->status());

        $user->changePasswordHash('$argon2id$test');
        $user->disable();

        self::assertTrue($user->hasPassword());
        self::assertSame(UserStatus::Disabled, $user->status());
    }

    public function testRejectsAnEmptyDisplayName(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new User(UserId::fromUuid(Uuid::v7()), null, '   ', 'de', new DateTimeImmutable());
    }

    public function testDisplayNameLengthCountsCharactersNotBytes(): void
    {
        $user = new User(UserId::fromUuid(Uuid::v7()), null, str_repeat('ü', 120), 'de', new DateTimeImmutable());
        self::assertSame(120, mb_strlen($user->displayName()));

        $this->expectException(InvalidArgumentException::class);
        new User(UserId::fromUuid(Uuid::v7()), null, str_repeat('ü', 121), 'de', new DateTimeImmutable());
    }

    public function testEmailLengthLimitIsInclusive(): void
    {
        $local = str_repeat('a', 64);
        $domain = str_repeat('b', 63).'.'.str_repeat('c', 63).'.'.str_repeat('d', 58).'.de';
        self::assertSame(254, \strlen($local.'@'.$domain));

        self::assertSame($local.'@'.$domain, EmailAddress::fromString($local.'@'.$domain)->value);
    }

    public function testLowercasesNonAsciiLocalParts(): void
    {
        self::assertSame('jürgen.müller@example.test', EmailAddress::fromString('JÜRGEN.MÜLLER@Example.test')->value);
    }

    public function testInternationalisedDomainsMustBeGivenInPunycode(): void
    {
        self::assertSame('info@xn--mller-kva.test', EmailAddress::fromString('info@xn--mller-kva.test')->value);

        $this->expectException(InvalidArgumentException::class);
        EmailAddress::fromString('info@müller.test');
    }
}
