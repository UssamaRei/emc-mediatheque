<?php
declare(strict_types=1);
namespace App\Tests\Unit;
use App\Entity\{Account,Member,SubscriptionPlan};
use App\Enum\AccountRole;
use App\Exception\InvalidRecord;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
final class AccountTest extends TestCase
{
    #[DataProvider('roles')]
    public function testRolesAndPasswordHash(AccountRole $role,string $expected): void
    {
        $member=new Member('A','Démo',new SubscriptionPlan('A','Plan',3,21),
            new \DateTimeImmutable('2026-01-01'),new \DateTimeImmutable('2026-12-31'));
        $account=new Account('account',password_hash('test-only-password',PASSWORD_BCRYPT,['cost'=>4]),$role,$member);
        self::assertContains($expected,$account->getRoles());
        self::assertSame('account',$account->getUserIdentifier());
        self::assertTrue(password_verify('test-only-password',$account->getPassword()));
    }
    public static function roles(): iterable
    {
        yield [AccountRole::Admin,'ROLE_ADMIN'];
        yield [AccountRole::Librarian,'ROLE_STAFF'];
        yield [AccountRole::Member,'ROLE_MEMBER'];
    }
    public function testRejectsInvalidLogin(): void
    {
        $this->expectException(InvalidRecord::class);
        new Account('bad user!',password_hash('test-only-password',PASSWORD_BCRYPT,['cost'=>4]),AccountRole::Admin);
    }
    public function testRejectsPlaintextPassword(): void
    {
        $this->expectException(InvalidRecord::class);
        new Account('account','plaintext',AccountRole::Admin);
    }
    public function testReaderRequiresMemberLink(): void
    {
        $this->expectException(InvalidRecord::class);
        new Account('account',password_hash('test-only-password',PASSWORD_BCRYPT,['cost'=>4]),AccountRole::Member);
    }
}
