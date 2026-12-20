<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;
use HorseLane\Diary\{DiaryService,DiaryPdf};
use PHPUnit\Framework\TestCase;
final class DiaryFieldsTest extends TestCase
{
    private function fields(array $extra=[]):array{return array_replace(['date'=>'2026-12-18','time'=>'16:30','body'=>'Fiction only','condition'=>'5','behaviour'=>'7','condition_chosen'=>'1','behaviour_chosen'=>'1','activity'=>'None'],$extra);}
    public function testExactActivitiesScoresAndAuthoredTime():void
    {self::assertSame(['None','Groundwork','Schooling','Event or Show','Hacking'],DiaryService::ACTIVITIES);$r=DiaryService::fields($this->fields(['date'=>'2026-07-01']));self::assertSame('2026-07-01 15:30:00',$r['authored_at']);self::assertSame('2026-07-01',$r['local_date']);self::assertSame(5,$r['condition_score']);}
    public function testRejectsInvalidScoresUntouchedRatingsAndDstClockTimes():void
    {foreach([['condition'=>'0'],['condition'=>'11'],['behaviour'=>'2.5'],['condition'=>''],['condition_chosen'=>'0'],['activity'=>'Jumping'],['date'=>'2026-03-29','time'=>'01:30'],['date'=>'2026-10-25','time'=>'01:30'],['time'=>'25:00'],['body'=>'']] as $extra){try{DiaryService::fields($this->fields($extra));self::fail('Invalid diary fields accepted.');}catch(\InvalidArgumentException){self::assertTrue(true);}}}
    public function testPdfEscapesTextAndRendersMultiplePagesWithoutPersistentFiles():void
    {
        $root=sys_get_temp_dir().'/horselane-diary-test-'.bin2hex(random_bytes(8));mkdir($root,0700);$row=['horse_name'=>'Willow','local_date'=>'2026-12-18','local_time'=>'16:30:00','timezone'=>'Europe/London','activity'=>'Hacking','condition_score'=>8,'behaviour_score'=>9,'body'=>'<script>untrusted</script> café £ — '.str_repeat("A long fictional diary paragraph.\n\n",220).' FINAL-DIARY-END'];try{$html=DiaryPdf::html([$row],'All horses');self::assertStringNotContainsString('<script>',$html);self::assertStringContainsString('&lt;script&gt;',$html);$pdf=DiaryPdf::generate([$row],'All horses',$root);self::assertStringStartsWith('%PDF-',$pdf);preg_match_all('~/Type\s*/Page\b~',$pdf,$m);self::assertGreaterThan(1,count($m[0]));self::assertSame([],glob($root.'/diary-pdf/*'));}finally{if(is_dir($root.'/diary-pdf')){rmdir($root.'/diary-pdf');}rmdir($root);}
    }
}
