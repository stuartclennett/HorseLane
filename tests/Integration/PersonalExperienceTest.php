<?php
declare(strict_types=1);
namespace HorseLane\Tests\Integration;

use HorseLane\Tests\Support\{DatabaseTestCase,CareFixture};
use HorseLane\Diary\DiaryService;
use HorseLane\Booking\BookingService;
use HorseLane\Identity\IdentityRuntime;
use HorseLane\View\PersonalOverview;

final class PersonalExperienceTest extends DatabaseTestCase
{
    use CareFixture {tearDown as private cleanCare;}
    private function runtime():IdentityRuntime
    {return new IdentityRuntime($this->identity,$this->org,$this->horses,null,$this->care,new BookingService(self::$pdo,$this->identity,fn()=>$this->now),null,new DiaryService(self::$pdo,$this->identity,$this->org));}
    private function journal(int $horse,string $body):array
    {return ['horse'=>$horse,'date'=>'2026-12-18','time'=>'16:30','body'=>$body,'condition'=>'5','behaviour'=>'7','condition_chosen'=>'1','behaviour_chosen'=>'1','activity'=>'Hacking','operation'=>bin2hex(random_bytes(16))];}
    public function testHomeAndHorseSummariesUseOnlyTheCurrentAuthorsDiary():void
    {
        $a=$this->actor('Olivia Banks');$b=$this->actor('Sophie Bennett');$h=$this->horse($a);$other=$this->horse($b,'Bluebell');$runtime=$this->runtime();
        $runtime->diary->save($a['my'],null,$this->journal($h,'Owner private story'));$runtime->diary->save($b['my'],null,$this->journal($other,'Borrower private story'));
        $home=(new PersonalOverview($runtime))->load($a['my']);self::assertCount(1,$home['horses']);self::assertSame('Owner private story',$home['diary'][0]['body']);self::assertSame([], $home['agenda']);
        $this->denied(fn()=>(new PersonalOverview($runtime))->load($b['my'],$h));
        // Disposable fixture grants exercise the already-established consent boundary, not email matching.
        self::$pdo->prepare("INSERT INTO horse_shares(person_id,horse_id,recipient_account_id,kind,party_name,recipient_email_key,code_hash,state,can_edit,can_read_care,can_record_care,starts_on,responsibilities,created_at) VALUES (?,?,?,'loan','Sophie Bennett',?,?,'accepted',1,1,1,'2020-01-01','Synthetic loan',UTC_TIMESTAMP(6))")->execute([$a['person_id'],$h,$b['account_id'],$b['email'],hash('sha256',random_bytes(32))]);
        $shared=(new PersonalOverview($runtime))->load($b['my'],$h);self::assertSame([], $shared['diary']);self::assertStringNotContainsString('Owner private story',json_encode($shared));
        $runtime->diary->save($b['my'],null,$this->journal($h,'My own loan diary'));$shared=(new PersonalOverview($runtime))->load($b['my'],$h);self::assertSame('My own loan diary',$shared['diary'][0]['body']);
        self::$pdo->prepare("UPDATE horse_shares SET state='ended' WHERE horse_id=?")->execute([$h]);$this->denied(fn()=>(new PersonalOverview($runtime))->load($b['my'],$h));self::assertSame(2,$runtime->diary->entries($b['my'])['total']);
    }
    public function testRealPersonalHomeRendersExistingDataWithoutPrototypeFacts():void
    {
        $a=$this->actor('Olivia Banks');$h=$this->horse($a,'Willow');$runtime=$this->runtime();$runtime->diary->save($a['my'],null,$this->journal($h,'A quiet hack through the lanes.'));
        $config=new \HorseLane\Core\Config('test',true,sys_get_temp_dir(),['my.horselane.test'=>'my']);$portal=new \HorseLane\Http\AccountPortal($config,new \HorseLane\View\Renderer(dirname(__DIR__,2).'/views'),$runtime);$session=['identity_reference'=>$a['my']];$page=$portal->handle(new \HorseLane\Http\Request('GET','my.horselane.test','/account/home',true,'127.0.0.1'),'my','my.horselane.test',$session);
        self::assertSame(200,$page->status);self::assertStringContainsString('Your day with Willow',$page->body);self::assertStringContainsString('A quiet hack through the lanes.',$page->body);self::assertStringContainsString('data-scene="home"',$page->body);self::assertStringNotContainsString('£20.00',$page->body);
        $profile=$portal->handle(new \HorseLane\Http\Request('GET','my.horselane.test','/account/horses',true,'127.0.0.1',query:['view'=>'detail','id'=>$h]),'my','my.horselane.test',$session);self::assertSame(200,$profile->status);self::assertStringContainsString('data-scene="horse-profile"',$profile->body);self::assertStringContainsString('No photo yet',$profile->body);self::assertStringContainsString('Add diary entry',$profile->body);
    }
    protected function tearDown():void
    {foreach($this->actors as $a){self::$pdo->prepare('DELETE FROM horse_diary_audit WHERE author_id=?')->execute([$a['account_id']]);self::$pdo->prepare('DELETE FROM horse_diary_entries WHERE author_id=?')->execute([$a['account_id']]);self::$pdo->prepare('DELETE FROM horse_shares WHERE recipient_account_id=?')->execute([$a['account_id']]);}$this->cleanCare();}
}
