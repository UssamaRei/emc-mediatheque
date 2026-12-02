<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\{Member, SubscriptionPlan};
use App\Exception\InvalidMembership;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MembershipTest extends TestCase
{
    #[DataProvider('textFields')]
    public function testAcceptsAndTrimsText(callable $make, int $limit): void
    {
        self::assertSame('اسم Démo', $make("\u{2003}اسم Démo \t"));
        self::assertSame(str_repeat('é', $limit), $make(str_repeat('é', $limit)));
        self::assertSame(str_repeat('🙂', $limit), $make(str_repeat('🙂', $limit)));
    }

    #[DataProvider('invalidText')]
    public function testRejectsInvalidText(callable $make, string $text): void
    {
        $this->expectException(InvalidMembership::class);
        $make($text);
    }

    public static function textFields(): iterable
    {
        yield 'plan code' => [fn ($s) => (new SubscriptionPlan($s, 'Standard', 3, 21))->getCode(), 20];
        yield 'plan name' => [fn ($s) => (new SubscriptionPlan('STD', $s, 3, 21))->getName(), 120];
        yield 'member number' => [fn ($s) => self::member($s, 'Adhérent Démo')->getNumber(), 40];
        yield 'member name' => [fn ($s) => self::member('M-001', $s)->getName(), 160];
    }

    public static function invalidText(): iterable
    {
        foreach (self::textFields() as $name => [$make, $limit]) {
            foreach (['', " \t\u{2003}", str_repeat('é', $limit + 1), str_repeat('👩‍💻', $limit)] as $i => $text) {
                yield "$name: $i" => [$make, $text];
            }
        }
    }

    private static function member(string $number, string $name): Member
    {
        return new Member($number, $name, new SubscriptionPlan('STD', 'Standard', 3, 21),
            new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-12-31'));
    }

    #[DataProvider('limits')]
    public function testAcceptsPositiveLimits(int $maxLoans, int $loanDays): void
    {
        $plan = new SubscriptionPlan('STD', 'Standard', $maxLoans, $loanDays);
        self::assertSame($maxLoans, $plan->getMaxLoans());
        self::assertSame($loanDays, $plan->getLoanDays());
    }

    public static function limits(): iterable
    {
        foreach ([1, 3, 32767] as $maxLoans) {
            foreach ([1, 21, 32767] as $loanDays) {
                yield [$maxLoans, $loanDays];
            }
        }
    }

    #[DataProvider('invalidLimits')]
    public function testRejectsInvalidLimits(int $maxLoans, int $loanDays): void
    {
        $this->expectException(InvalidMembership::class);
        new SubscriptionPlan('STD', 'Standard', $maxLoans, $loanDays);
    }

    public static function invalidLimits(): iterable
    {
        foreach ([-1, 0, 32768, PHP_INT_MAX] as $value) {
            yield "loans $value" => [$value, 21];
            yield "days $value" => [3, $value];
        }
    }

    #[DataProvider('periods')]
    public function testAcceptsOrderedDates(string $start, string $end): void
    {
        $plan = new SubscriptionPlan('STD', 'Standard', 3, 21);
        $member = new Member('M-001', 'Adhérent Démo', $plan, new \DateTimeImmutable($start), new \DateTimeImmutable($end));
        self::assertSame($plan, $member->getPlan());
        self::assertSame($start, $member->getStartsOn()->format('Y-m-d'));
        self::assertSame($end, $member->getExpiresOn()->format('Y-m-d'));
    }

    public static function periods(): iterable
    {
        yield ['2026-01-01', '2026-12-31'];
        yield ['2026-12-02', '2026-12-02'];
        yield ['2024-02-29', '2024-03-01'];
        yield ['1000-01-01', '9999-12-31'];
    }

    #[DataProvider('invalidPeriods')]
    public function testRejectsInvalidPeriod(string $start, string $end): void
    {
        $this->expectException(InvalidMembership::class);
        new Member('M-001', 'Adhérent Démo', new SubscriptionPlan('STD', 'Standard', 3, 21),
            new \DateTimeImmutable($start), new \DateTimeImmutable($end));
    }

    public static function invalidPeriods(): iterable
    {
        yield 'reversed' => ['2026-12-02', '2026-12-01'];
        yield 'start too old' => ['0999-12-31', '2026-12-31'];
        yield 'end too old' => ['0999-01-01', '0999-12-31'];
        yield 'end too large' => ['2026-01-01', '+10000-01-01'];
        yield 'start too large' => ['+10000-01-01', '+10001-01-01'];
    }

    #[DataProvider('days')]
    public function testChecksValidityInclusively(string $day, bool $expected): void
    {
        self::assertSame($expected, self::member('M-001', 'Adhérent Démo')->isActiveOn(new \DateTimeImmutable($day)));
    }

    public static function days(): iterable
    {
        yield 'before start' => ['2025-12-31 23:59:59', false];
        yield 'first day' => ['2026-01-01 00:00:00', true];
        yield 'inside' => ['2026-06-15 12:00:00', true];
        yield 'last day' => ['2026-12-31 23:59:59', true];
        yield 'after expiry' => ['2027-01-01 00:00:00', false];
    }

    public function testUsesCalendarDatesWithoutMutatingInput(): void
    {
        $start = new \DateTimeImmutable('2026-12-02T23:59:59-10:00');
        $end = new \DateTimeImmutable('2026-12-02T00:01:00+14:00');
        $member = new Member('M-001', 'Adhérent Démo', new SubscriptionPlan('STD', 'Standard', 3, 21), $start, $end);
        self::assertSame('00:00:00', $member->getStartsOn()->format('H:i:s'));
        self::assertSame('00:00:00', $member->getExpiresOn()->format('H:i:s'));
        self::assertTrue($member->isActiveOn(new \DateTimeImmutable('2026-12-02 12:00:00')));
        self::assertSame('23:59:59', $start->format('H:i:s'));
        self::assertSame('00:01:00', $end->format('H:i:s'));
    }

    public function testDatesOutsideSupportedYearsAreInactive(): void
    {
        $member = new Member('M-001', 'Adhérent Démo', new SubscriptionPlan('STD', 'Standard', 3, 21),
            new \DateTimeImmutable('1000-01-01'), new \DateTimeImmutable('9999-12-31'));
        self::assertFalse($member->isActiveOn(new \DateTimeImmutable('0999-12-31')));
        self::assertFalse($member->isActiveOn(new \DateTimeImmutable('+10000-01-01')));
    }
}
