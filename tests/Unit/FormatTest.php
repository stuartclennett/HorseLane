<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;
use HorseLane\Support\Format;
use PHPUnit\Framework\TestCase;
final class FormatTest extends TestCase
{
    public function testUkPresentationPreservesExactMoneyAndDateOnlySemantics():void
    {
        self::assertSame('16 Dec 2026',Format::date('2026-12-16'));
        self::assertSame('—',Format::date('2026-02-30'));
        self::assertSame('16 Dec 2026, 14:30',Format::dateTime('2026-12-16 14:30:00.000000'));
        self::assertSame('17 Jun 2026, 00:30',Format::dateTime('2026-06-16 23:30:00'));
        self::assertSame('£125.00',Format::gbp(12500));self::assertSame('£0.00',Format::gbp(0));
        self::assertSame('-£0.01',Format::gbp(-1));self::assertSame('£1,234,567.89',Format::gbp(123456789));
        self::assertTrue(Format::matchesHorse(['name'=>'Willow','registered_name'=>'Oakbrook Summer Breeze'],'summer'));
        self::assertFalse(Format::matchesHorse(['name'=>'Willow','registered_name'=>null],'another horse'));
    }
}
