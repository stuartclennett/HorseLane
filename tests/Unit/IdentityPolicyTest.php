<?php
declare(strict_types=1);

namespace HorseLane\Tests\Unit;

use HorseLane\Identity\{AuthenticationPolicy, LoginEmail, Passwords};
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IdentityPolicyTest extends TestCase
{
    public function testLoginComparisonPreservesDeliveryAndDoesNotRewriteProviderAliases(): void
    {
        $email = new LoginEmail(' Alex.North+Yard@EXAMPLE.COM ');
        self::assertSame('Alex.North+Yard@EXAMPLE.COM', $email->address);
        self::assertSame('alex.north+yard@example.com', $email->key);
        self::assertSame($email->key, (new LoginEmail('alex.north+yard@example.com'))->key);
        self::assertNotSame($email->key, (new LoginEmail('AlexNorth@example.com'))->key);
    }

    public static function invalidEmails(): iterable
    {
        yield 'non scalar' => [['alex@example.com']];
        yield 'empty' => [''];
        yield 'username' => ['alex'];
        yield 'header injection' => ["alex@example.com\r\nBcc:other@example.com"];
        yield 'boundary controls' => ["\talex@example.com"];
        yield 'unsupported international local part' => ['áléx@example.com'];
        yield 'oversize' => [str_repeat('a', 255) . '@example.com'];
    }

    #[DataProvider('invalidEmails')]
    public function testInvalidLoginIdentifiersAreRejected(mixed $input): void
    {
        $this->expectException(InvalidArgumentException::class);
        new LoginEmail($input);
    }

    public function testIdleAndAbsoluteExpiryCannotBeExtendedByActivity(): void
    {
        self::assertTrue(AuthenticationPolicy::sessionValid(1000, 1000, 4599));
        self::assertFalse(AuthenticationPolicy::sessionValid(1000, 1000, 4600));
        self::assertTrue(AuthenticationPolicy::sessionValid(1000, 44199, 44199));
        self::assertFalse(AuthenticationPolicy::sessionValid(1000, 44200, 44200));
        self::assertFalse(AuthenticationPolicy::sessionValid(1000, 999, 1001));
        self::assertFalse(AuthenticationPolicy::sessionValid(1000, 2000, 1999));
        self::assertFalse(AuthenticationPolicy::sessionValid(-1, 1000, 1000));
    }

    public function testRecentAuthenticationExpiresAndRejectsFutureOrMissingProof(): void
    {
        self::assertTrue(AuthenticationPolicy::recentlyAuthenticated(1000, 1299));
        self::assertFalse(AuthenticationPolicy::recentlyAuthenticated(1000, 1300));
        self::assertFalse(AuthenticationPolicy::recentlyAuthenticated(1000, 999));
        self::assertFalse(AuthenticationPolicy::recentlyAuthenticated(null, 1000));
    }

    public function testLongUnicodePasswordsAreNotTrimmedOrTruncated(): void
    {
        $password = str_repeat('馬', 127) . ' ';
        $hash = Passwords::hash($password);
        self::assertSame('argon2id', password_get_info($hash)['algoName']);
        self::assertTrue(Passwords::verify($password, $hash));
        self::assertFalse(Passwords::verify(rtrim($password), $hash));
        self::assertFalse(Passwords::verify(str_repeat('馬', 127) . 'x', $hash));
        self::assertFalse(Passwords::needsRehash($hash));
    }

    public function testLongCommonPasswordsAreScreenedOfflineAtSettingButNotLogin(): void
    {
        $hash = password_hash('passwordpassword', PASSWORD_ARGON2ID);
        self::assertTrue(Passwords::verify('passwordpassword', $hash));
        $this->expectException(InvalidArgumentException::class);
        Passwords::validate('PASSWORDPASSWORD');
    }

    public static function invalidPasswords(): iterable
    {
        yield 'too short' => [str_repeat('a', 14)];
        yield 'too long Unicode' => [str_repeat('馬', 129)];
        yield 'non scalar' => [['not a password']];
        yield 'invalid UTF8' => [str_repeat('a', 15) . "\xff"];
        yield 'NUL' => [str_repeat('a', 15) . "\0"];
    }

    #[DataProvider('invalidPasswords')]
    public function testUnsafePasswordInputsAreRejected(mixed $password): void
    {
        $this->expectException(InvalidArgumentException::class);
        Passwords::validate($password);
    }
}
