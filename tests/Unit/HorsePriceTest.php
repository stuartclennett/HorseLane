<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;
use HorseLane\Horses\HorseService;
use PHPUnit\Framework\TestCase;
final class HorsePriceTest extends TestCase
{
    public function testExactPricesIncludingZeroWithoutFloatArithmetic():void{foreach(['0'=>0,'0.00'=>0,'1.2'=>120,'125.50'=>12550,'99999999.99'=>9999999999] as $amount=>$pence){self::assertSame($pence,HorseService::pence((string)$amount));}foreach(['-1','NaN','1e2','1.999',' 2','00.10'] as $amount){try{HorseService::pence($amount);self::fail('Invalid price accepted.');}catch(\InvalidArgumentException){self::assertTrue(true);}}}
}
