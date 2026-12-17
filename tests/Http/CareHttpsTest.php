<?php
declare(strict_types=1);
namespace HorseLane\Tests\Http;
use HorseLane\Tests\Integration\CareTest;
use HorseLane\Tests\Unit\CareFieldsTest;

/** Invoked separately by bin/verify-m5.php in the guarded test-web window, never against development. */
final class CareHttpsTest extends CareTest
{
    private array $clients=[];
    protected function setUp():void{parent::setUp();$this->now=time();}
    private function http(string $who,string $surface,string $path,?array $post=null,bool $multipart=false,?string $origin=null):array
    {
        $client=$this->clients[$who]??=curl_init();$host=$surface.'.horselane.test';$headers=[];
        curl_setopt_array($client,[CURLOPT_URL=>'https://'.$host.'/index.php/account/'.$path,CURLOPT_PROXY=>'',CURLOPT_RESOLVE=>[$host.':443:127.0.0.1'],CURLOPT_CAINFO=>getenv('HORSELANE_TEST_CA'),CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_COOKIEFILE=>'',CURLOPT_TIMEOUT=>20,CURLOPT_HEADERFUNCTION=>static function($c,$line)use(&$headers){$bits=explode(':',$line,2);if(count($bits)===2){$headers[strtolower(trim($bits[0]))]=trim($bits[1]);}return strlen($line);},CURLOPT_HTTPHEADER=>$post===null?[]:['Origin: '.($origin??'https://'.$host)]]);
        if($post===null){curl_setopt($client,CURLOPT_HTTPGET,true);}else{curl_setopt($client,CURLOPT_POST,true);curl_setopt($client,CURLOPT_POSTFIELDS,$multipart?$post:http_build_query($post));}
        $body=curl_exec($client);self::assertIsString($body);self::assertSame('test',$headers['x-horselane-environment']??null,'Refuse non-test web target');return ['body'=>$body,'status'=>curl_getinfo($client,CURLINFO_RESPONSE_CODE),'headers'=>$headers];
    }
    private function csrf(array $r):string{self::assertSame(1,preg_match('/name="_csrf" value="([a-f0-9]+)"/',$r['body'],$m));return $m[1];}
    private function login(array $actor,string $who,string $surface):array
    {$r=$this->http($who,$surface,'login');$r=$this->http($who,$surface,'login',['_csrf'=>$this->csrf($r),'email'=>$actor['email'],'password'=>'Synthetic care test passphrase 2033.']);self::assertSame(303,$r['status']);return $r;}
    public function testOrganisationLoginChoosesOnlyWhenNecessary():void
    {
        $a=$this->actor();$none=$this->login($a,'none','app');self::assertSame('/index.php/account/organisations',$none['headers']['location']);
        [$org]=$this->yard($a);$one=$this->login($a,'one','app');self::assertSame('/index.php/account/livery?view=overview&organisation='.$org,$one['headers']['location']);
        $second=$this->org->create($a['app'],'Hazelwood Riding Club','Europe/London','club',bin2hex(random_bytes(16)));$this->orgs[]=$second;
        $many=$this->login($a,'many','app');self::assertSame('/index.php/account/organisations',$many['headers']['location']);
    }
    public function testHttpsEndToEndCareDocumentsCalendarAndRota():void
    {
        if(getenv('HORSELANE_M5_HTTPS')!=='test'){throw new \RuntimeException('Guarded test web mode required.');}
        $a=$this->actor();$other=$this->actor('Nora Wells');[$org,$site]=$this->yard($a);$h=$this->horse($a);$two=$this->horse($a,'Jasper');$entry=$this->http('my','my','care?section=history&kind=record&view=new&horse='.$h);self::assertSame(303,$entry['status']);$login=$this->login($a,'my','my');self::assertStringContainsString('/index.php/account/care?',$login['headers']['location']);$yardLogin=$this->login($a,'yard','app');self::assertSame('/index.php/account/livery?view=overview&organisation='.$org,$yardLogin['headers']['location']);$this->login($other,'other','my');
        $r=$this->http('my','my','care?section=history&horse='.$h.'&kind=record&view=new&category=vaccination');self::assertSame(200,$r['status']);self::assertStringContainsString('Vaccine batch number',$r['body']);$csrf=$this->csrf($r);
        $changed=$this->http('my','my','care',['_csrf'=>$csrf,'action'=>'change-category','section'=>'history','kind'=>'record','view'=>'new','horse'=>$h,'category'=>'dental','title'=>'Keep my description','care_date'=>$this->day()]);self::assertSame(200,$changed['status']);self::assertStringContainsString('Showing Dental fields.',$changed['body']);self::assertStringContainsString('value="Keep my description"',$changed['body']);self::assertStringContainsString('Treatment undertaken',$changed['body']);
        $invalid=$this->http('my','my','care',['_csrf'=>$csrf,'section'=>'history','kind'=>'record','horse'=>$h,'title'=>'Retained description','category'=>'other','care_date'=>$this->day(2)]);self::assertSame(422,$invalid['status']);self::assertStringContainsString('aria-invalid="true"',$invalid['body']);self::assertStringContainsString('care-care-date-error',$invalid['body']);self::assertStringContainsString('value="Retained description"',$invalid['body']);
        $r=$this->http('my','my','care',['_csrf'=>$csrf,'section'=>'history','kind'=>'record','horse'=>$h,'title'=>'Spring vaccination','category'=>'vaccination','care_date'=>$this->day(),'batch_number'=>'000ABC','diseases'=>['Tetanus','Equine influenza'],'cost'=>'125.50','notes'=>'As recorded by vet']);self::assertSame(303,$r['status']);parse_str(parse_url($r['headers']['location'],PHP_URL_QUERY),$record);$id=(int)$record['id'];
        $r=$this->http('my','my','care?section=history&kind=record&id='.$id.'&horse='.$h.'&view=detail');self::assertSame(200,$r['status']);self::assertStringContainsString('000ABC',$r['body']);self::assertStringContainsString('£125.50',$r['body']);
        foreach(['overview','history','documents','cases','due','appointments','calendar','notifications'] as $section){$r=$this->http('my','my','care?section='.$section.'&horse='.$h);self::assertSame(200,$r['status'],$section);}
        foreach(['month','week','agenda'] as $view){$r=$this->http('my','my','care?section=calendar&calendar_view='.$view);self::assertSame(200,$r['status']);self::assertStringContainsString('Calendar',$r['body']);}
        $r=$this->http('other','my','care?section=history&kind=record&id='.$id.'&view=detail');self::assertSame(403,$r['status']);self::assertStringNotContainsString('000ABC',$r['body']);
        $r=$this->http('my','my','care',['_csrf'=>'wrong','kind'=>'record','horse'=>$h]);self::assertSame(403,$r['status']);$r=$this->http('my','my','care',['_csrf'=>$csrf,'kind'=>'record','horse'=>$h],false,'https://foreign.example');self::assertSame(403,$r['status']);
        $file=tempnam(sys_get_temp_dir(),'hl-care-http-');$stored=[];
        try{
            file_put_contents($file,CareFieldsTest::pdf());$post=['_csrf'=>$csrf,'section'=>'documents','kind'=>'document','horse'=>$h,'title'=>'Fictional dental chart','document_type'=>'dental','document_date'=>$this->day(),'record_id'=>$id,'attachment'=>new \CURLFile($file,'application/pdf','fictional.pdf')];$r=$this->http('my','my','care',$post,true);self::assertSame(303,$r['status']);parse_str(parse_url($r['headers']['location'],PHP_URL_QUERY),$doc);$docId=(int)$doc['id'];$stored[]=$this->care->detail($a['my'],'my',null,null,'document',$docId)['storage_id'];
            $r=$this->http('my','my','care?section=documents&kind=document&id='.$docId.'&view=download');self::assertSame(200,$r['status']);self::assertSame(CareFieldsTest::pdf(),$r['body']);self::assertSame('application/pdf',$r['headers']['content-type']);self::assertStringStartsWith('attachment;',$r['headers']['content-disposition']);self::assertSame('nosniff',$r['headers']['x-content-type-options']);self::assertStringContainsString('no-store',$r['headers']['cache-control']);
            $r=$this->http('other','my','care?section=documents&kind=document&id='.$docId.'&view=download');self::assertSame(403,$r['status']);self::assertStringNotContainsString('%PDF',$r['body']);
            file_put_contents($file,CareFieldsTest::pdf('/OpenAction << /S /JavaScript /JS (unsafe) >>'));$r=$this->http('my','my','care',$post,true);self::assertSame(422,$r['status']);self::assertStringContainsString('not accepted',$r['body']);
            $r=$this->http('my','my','care',['_csrf'=>$csrf,'kind'=>'due','section'=>'due','horse'=>$h,'title'=>'Trim due','category'=>'farrier','due_date'=>$this->day(8)]);self::assertSame(303,$r['status']);
            $r=$this->http('my','my','care',['_csrf'=>$csrf,'kind'=>'appointment','section'=>'appointments','title'=>'Farrier visit','category'=>'farrier','date'=>$this->day(1),'start_time'=>'10:00','end_date'=>$this->day(1),'end_time'=>'11:00','horses'=>[$h,$two]]);self::assertSame(303,$r['status']);parse_str(parse_url($r['headers']['location'],PHP_URL_QUERY),$aquery);$appt=(int)$aquery['id'];
            $detail=$this->care->detail($a['my'],'my',null,null,'appointment',$appt);$part=$detail['participants'][0];$r=$this->http('my','my','care?section=appointments&kind=appointment&view=complete&id='.$appt.'&participant='.$part['id'].'&horse='.$h);self::assertSame(200,$r['status']);self::assertStringNotContainsString('confirm_completed',$r['body']);self::assertStringContainsString('name="completion_outcome"',$r['body']);
            $missing=$this->http('my','my','care',['_csrf'=>$csrf,'action'=>'complete','kind'=>'appointment','appointment'=>$appt,'participant'=>$part['id'],'title'=>'Retain this completion','care_date'=>$this->day()]);self::assertSame(422,$missing['status']);self::assertStringContainsString('care-completion-outcome-error',$missing['body']);self::assertStringContainsString('value="Retain this completion"',$missing['body']);
            $r=$this->http('my','my','care',['_csrf'=>$csrf,'action'=>'complete','kind'=>'appointment','appointment'=>$appt,'participant'=>$part['id'],'title'=>'Trim completed','care_date'=>$this->day(),'completion_outcome'=>'completed','cost'=>'30.00']);self::assertSame(303,$r['status']);
            $r=$this->http('my','my','care',['_csrf'=>$csrf,'kind'=>'appointment','section'=>'appointments','event_kind'=>'event','event_category'=>'Competition','title'=>'External dressage outing','date'=>$this->day(9),'start_time'=>'09:00','end_date'=>$this->day(9),'end_time'=>'17:00','venue_name'=>'Hartwell Showground','venue_address'=>'Fictional show venue']);self::assertSame(303,$r['status']);
            $r=$this->http('yard','app','care?organisation='.$org.'&location='.$site.'&section=rota');self::assertSame(200,$r['status']);$yardCsrf=$this->csrf($r);$r=$this->http('yard','app','care',['_csrf'=>$yardCsrf,'organisation'=>$org,'location'=>$site,'kind'=>'shift','section'=>'rota','account_id'=>$a['account_id'],'date'=>$this->day(1),'start_time'=>'08:00','end_date'=>$this->day(1),'end_time'=>'12:00']);self::assertSame(303,$r['status']);
            $r=$this->http('my','my','care?section=calendar&date=invalid');self::assertSame(422,$r['status']);
        }finally{unlink($file);$private=\HorseLane\Core\Config::load(dirname(__DIR__,2))->privateRoot;foreach($stored as $storage){(new \HorseLane\Care\PrivateDocuments($private.'/care-documents/test'))->discard($storage);}}
    }
}
