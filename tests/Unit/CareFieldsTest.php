<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;
use HorseLane\Care\{CareFields as C,PrivateDocuments};
use PHPUnit\Framework\TestCase;
final class CareFieldsTest extends TestCase
{
    public function testCareTodayUsesTheLondonCivilDayAtSummerMidnight():void
    {
        self::assertSame('2027-03-29',C::today(strtotime('2027-03-28 23:30:00 UTC')));
        self::assertSame('2027-12-28',C::today(strtotime('2027-12-28 23:30:00 UTC')));
    }
    public function testNewOrganisationDocumentsDefaultPrivateWithoutChangingClinicalFactDefaults():void
    {
        $renderer=new \HorseLane\View\Renderer(dirname(__DIR__,2).'/views');$horse=['id'=>1,'name'=>'Maple'];$base=['surface'=>'app','actor'=>['display_name'=>'Helen Morris'],'org'=>1,'site'=>null,'horse'=>1,'id'=>null,'mode'=>'new','row'=>null,'data'=>['organisation'=>['id'=>1,'name'=>'Westfield Livery'],'horses'=>[$horse],'selected'=>$horse,'providers'=>[],'locations'=>[],'can_write'=>true],'input'=>[],'url'=>static fn($q=[])=>'/index.php/account/care?'.http_build_query($q),'error'=>null,'notice'=>null,'csrf'=>'synthetic','values'=>null];
        $document=$renderer->render('care',$base+['kind'=>'document','section'=>'documents']);self::assertMatchesRegularExpression('/id="care-visibility"[^>]*>\s*<option value="private" selected/s',$document);
        $care=$renderer->render('care',$base+['kind'=>'record','section'=>'history']);self::assertMatchesRegularExpression('/value="operational" selected/',$care);
    }
    public function testPrimaryCareNavigationDoesNotInheritTheCurrentHorse():void
    {
        $renderer=new \HorseLane\View\Renderer(dirname(__DIR__,2).'/views');
        $html=$renderer->render('components/account-sidebar',['actor'=>['display_name'=>'Sophie Turner'],'surface'=>'my','page'=>'care','screen'=>'history','data'=>['selected'=>['id'=>13]],'csrf'=>'synthetic']);
        self::assertStringContainsString('/index.php/account/care?section=calendar',$html);
        self::assertStringNotContainsString('horse=13',$html);
    }
    public function testCalendarRetainsOneSourceAndShowsLocalSpanningDates():void
    {
        $entries=\HorseLane\Care\Calendar::entries(['appointments'=>[['id'=>42,'kind'=>'event','title'=>'External clinic','category'=>'Clinic','status'=>'scheduled','starts_at'=>'2027-03-28 08:00:00','ends_at'=>'2027-03-29 16:00:00','timezone'=>'Europe/London','all_day'=>0]]]);
        self::assertCount(1,$entries);self::assertSame(42,$entries[0]['id']);self::assertSame('2027-03-28',$entries[0]['date']);self::assertSame('2027-03-29',$entries[0]['end_date']);self::assertSame('09:00–17:00',$entries[0]['time']);
    }
    public function testMonthNavigationDoesNotSkipFebruaryFromJanuary31():void
    {
        $view=new \HorseLane\View\Renderer(dirname(__DIR__,2).'/views');$html=$view->render('components/care-calendar',['input'=>['date'=>'2027-01-31','calendar_view'=>'month'],'data'=>[],'org'=>null,'site'=>null,'horse'=>null,'url'=>static fn($q)=>'/index.php/account/care?'.http_build_query($q)]);
        self::assertStringContainsString('date=2027-02-01',$html);self::assertStringContainsString('date=2026-12-01',$html);
    }
    public function testUnsafeAndOversizedDocumentsAreRejected():void
    {
        $dir=sys_get_temp_dir().'/horselane-care-doc-'.bin2hex(random_bytes(6));mkdir($dir,0700);$source=$dir.'/input';$store=new PrivateDocuments($dir);
        try{foreach([self::pdf('/Encrypt 9 0 R'),self::pdf('/J#61vaScript (unsafe)'),'<svg xmlns="http://www.w3.org/2000/svg"/>',str_repeat('x',PrivateDocuments::MAX_BYTES+1)] as $bad){file_put_contents($source,$bad);try{$stored=$store->store($source);$store->discard($stored['storage_id']);self::fail('Unsafe document accepted.');}catch(\InvalidArgumentException){self::assertTrue(true);}}}finally{unlink($source);rmdir($dir);}
    }
    public function testImageAttachmentsKeepOriginalBytesForEverySupportedRasterType():void
    {
        $dir=sys_get_temp_dir().'/horselane-care-doc-'.bin2hex(random_bytes(6));mkdir($dir,0700);$source=$dir.'/input';$store=new PrivateDocuments($dir);$canvas=imagecreatetruecolor(40,30);
        try{foreach(['image/png'=>'imagepng','image/jpeg'=>'imagejpeg','image/webp'=>'imagewebp'] as $mime=>$writer){$writer($canvas,$source);$bytes=file_get_contents($source);$stored=$store->store($source);try{self::assertSame($mime,$stored['mime']);self::assertSame($bytes,file_get_contents($store->path($stored['storage_id'])));}finally{$store->discard($stored['storage_id']);}}}finally{unset($canvas);unlink($source);rmdir($dir);}
    }
    public function testExactCostAndSuppliedVaccinationData():void
    {
        self::assertSame(12501,C::money('125.01'));self::assertSame(0,C::money('0'));self::assertNull(C::money(''));
        $d=C::details('vaccination',['batch_number'=>'000AB-01','diseases'=>['Equine influenza','Tetanus'],'country'=>'United Kingdom']);self::assertSame('000AB-01',$d['batch_number']);self::assertCount(2,$d['diseases']);
        $this->expectException(\InvalidArgumentException::class);C::money('1.001');
    }
    public function testWeightNeedsAnExplicitValidScale():void
    {
        self::assertSame('3.5',C::details('weight',['weight_kg'=>'504.25','condition_scale'=>'0–5','condition_score'=>'3.5'])['condition_score']);
        $this->expectException(\InvalidArgumentException::class);C::details('weight',['condition_score'=>'3']);
    }
    public function testLondonCalendarDaysAndDstValidation():void
    {
        self::assertSame('2027-03-28 08:00:00',C::time('2027-03-28','09:00','Europe/London')->format('Y-m-d H:i:s'));
        foreach([['2027-03-28','01:30'],['2027-10-31','01:30']] as [$day,$time]){try{C::time($day,$time,'Europe/London');self::fail('Invalid or ambiguous DST time accepted.');}catch(\InvalidArgumentException){self::assertTrue(true);}}
        self::assertSame('2027-03-29 05:00:00',C::period(['date'=>'2027-03-28','start_time'=>'22:00','end_date'=>'2027-03-29','end_time'=>'06:00','timezone'=>'Europe/London'])[1]);
    }
    public static function pdf(string $extra=''):string
    {
        $s="%PDF-1.4\n";$offsets=[];foreach(['<< /Type /Catalog /Pages 2 0 R '.$extra.' >>','<< /Type /Pages /Kids [3 0 R] /Count 1 >>','<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] >>'] as $i=>$body){$offsets[]=strlen($s);$s.=($i+1)." 0 obj\n".$body."\nendobj\n";}$xref=strlen($s);$s.="xref\n0 4\n0000000000 65535 f \n";foreach($offsets as $offset){$s.=sprintf('%010d 00000 n ',$offset)."\n";}return $s."trailer\n<< /Root 1 0 R /Size 4 >>\nstartxref\n".$xref."\n%%EOF\n";
    }
    public function testOriginalPdfIsPreservedAndActiveContentRejected():void
    {
        $dir=sys_get_temp_dir().'/horselane-care-doc-'.bin2hex(random_bytes(6));mkdir($dir,0700);$source=$dir.'/input';$store=new PrivateDocuments($dir);$stored=null;
        try{$pdf=self::pdf();file_put_contents($source,$pdf);$stored=$store->store($source);self::assertSame($pdf,file_get_contents($store->path($stored['storage_id'])));self::assertSame(hash('sha256',$pdf),$stored['sha256']);file_put_contents($source,self::pdf('/OpenAction << /S /JavaScript /JS (unsafe) >>'));$this->expectException(\InvalidArgumentException::class);$store->store($source);}finally{if($stored){$store->discard($stored['storage_id']);}unlink($source);rmdir($dir);}
    }
}
