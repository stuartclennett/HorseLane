<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;
use HorseLane\Booking\BookingFields;
use PHPUnit\Framework\TestCase;
final class BookingFieldsTest extends TestCase
{
    private function rule(array $extra=[]):array{return BookingFields::rule(array_replace(['from_date'=>'2026-01-01','weekdays'=>['1','2','3','4','5','6','7'],'opens'=>'08:00','closes'=>'17:00','duration'=>60,'price'=>'0.00','access'=>'public','active'=>'1'],$extra))+['id'=>1,'revision'=>1];}
    public function testNineHourlySlotsZeroPriceAndHalfOpenAdjacency():void
    {$slots=BookingFields::slots($this->rule(),'2027-01-04','Europe/London');self::assertCount(9,$slots);self::assertSame('08:00',$slots[0]['label']);self::assertSame('17:00',$slots[8]['end_label']);self::assertSame(0,$slots[0]['price_pence']);self::assertSame($slots[0]['ends_at'],$slots[1]['starts_at']);}
    public function testWeeklySeasonalOverlapAndAdjacentRules():void
    {$a=$this->rule();self::assertTrue(BookingFields::overlaps($a,$this->rule(['opens'=>'16:00','closes'=>'18:00'])));self::assertFalse(BookingFields::overlaps($a,$this->rule(['opens'=>'17:00','closes'=>'18:00'])));self::assertFalse(BookingFields::overlaps(array_replace($a,['until_date'=>'2026-12-31']),$this->rule(['from_date'=>'2027-01-01'])));}
    public function testAmbiguousAndMissingDstSlotsAreNotOffered():void
    {$rule=$this->rule(['opens'=>'00:00','closes'=>'04:00','duration'=>30]);foreach(['2027-03-28','2027-10-31'] as $date){$slots=BookingFields::slots($rule,$date,'Europe/London');self::assertNotEmpty($slots);foreach($slots as $slot){self::assertStringStartsNotWith('01:',$slot['label']);self::assertSame(1800,strtotime($slot['ends_at'].' UTC')-strtotime($slot['starts_at'].' UTC'));}}}
    public function testAllBookingFormModesRenderWithSharedNavigationAndEscaping():void
    {
        $r=new \HorseLane\View\Renderer(dirname(__DIR__,2).'/views');$data=['organisation'=>['id'=>1,'name'=>'Birchwood'],'navigation_organisation'=>['id'=>1,'name'=>'Birchwood'],'facilities'=>[],'locations'=>[],'bookings'=>[],'rules'=>[],'blocks'=>[],'customers'=>[],'events'=>[],'can_policy'=>true,'policy'=>['revision'=>1,'public_json'=>'{}','terms'=>'Safe use','cancellation'=>'Contact venue']];$vars=['surface'=>'app','actor'=>['display_name'=>'Helen'],'auth'=>[],'org'=>1,'site'=>null,'facility'=>null,'id'=>null,'contact'=>null,'input'=>[],'values'=>[],'data'=>$data,'venues'=>[],'quote'=>null,'preview'=>null,'slots'=>[],'url'=>static fn($q=[])=>'/index.php/account/bookings?'.http_build_query($q),'path'=>'/index.php/account/bookings','date'=>'2027-01-04','csrf'=>'synthetic','error'=>null,'fieldErrors'=>[],'notice'=>null];foreach(['list','availability','policy','facility','rules','rule','blocks','block','customers','customer','guest','verify'] as $mode){$html=$r->render('booking',$vars+['mode'=>$mode]);self::assertStringContainsString('<h1',$html);self::assertStringNotContainsString('password=', $html);}
    }
}
