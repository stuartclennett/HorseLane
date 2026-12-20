<?php
declare(strict_types=1);
namespace HorseLane\Tests\Integration;
use HorseLane\Tests\Support\{DatabaseTestCase,CareFixture};
use HorseLane\Diary\{DiaryService,DiaryPdf};

final class DiaryTest extends DatabaseTestCase
{
    use CareFixture{tearDown as private cleanCare;}
    private function diary():DiaryService{return new DiaryService(self::$pdo,$this->identity,$this->org);}
    private function input(int $horse,array $extra=[]):array{return array_replace(['horse'=>$horse,'date'=>'2026-12-18','time'=>'16:30','body'=>"Lovely hack today.\n\nSettled nicely — café and £ signs.",'condition'=>'8','behaviour'=>'9','condition_chosen'=>'1','behaviour_chosen'=>'1','activity'=>'Hacking','operation'=>bin2hex(random_bytes(16))],$extra);}
    public function testAuthorOnlyPrivacyIdempotencyCorrectionsAndRetainedHistory():void
    {
        $a=$this->actor();$b=$this->actor('Tom Ellis');$h=$this->horse($a);$service=$this->diary();$input=$this->input($h);$id=$service->save($a['my'],null,$input);self::assertSame($id,$service->save($a['my'],null,$input));self::assertSame(1,$service->entries($a['my'])['total']);self::assertSame(0,$service->entries($b['my'])['total']);$this->denied(fn()=>$service->detail($b['my'],$id));$this->denied(fn()=>$service->save($b['my'],null,$this->input($h)));$this->denied(fn()=>$service->save($b['my'],$id,$input+['revision'=>'1']));$this->denied(fn()=>$service->remove($b['my'],$id,1));
        $service->save($a['my'],$id,$this->input($h,['revision'=>'1','body'=>'Corrected entry']));$this->denied(fn()=>$service->save($a['my'],$id,$input+['revision'=>'1']));self::assertSame('Corrected entry',$service->detail($a['my'],$id)['body']);
        self::$pdo->prepare("UPDATE personal_horses SET profile_json=? WHERE id=?")->execute(['{"inactive":true}',$h]);self::assertSame(1,$service->entries($a['my'])['total']);self::assertFalse($service->horses($a['my'])[0]['can_write']);$this->denied(fn()=>$service->save($a['my'],null,$this->input($h)));$service->save($a['my'],$id,$this->input($h,['revision'=>'2','body'=>'Historical correction']));$service->remove($a['my'],$id,3);self::assertSame(0,$service->entries($a['my'])['total']);self::assertSame(4,(int)self::$pdo->query('SELECT COUNT(*) FROM horse_diary_audit WHERE entry_id='.(int)$id)->fetchColumn());
    }
    public function testPaginationFiltersSameDayOrderAndFullExport():void
    {
        $a=$this->actor();$h=$this->horse($a);$other=$this->horse($a,'Bramble');$s=$this->diary();for($i=0;$i<23;$i++){$s->save($a['my'],null,$this->input($h,['time'=>sprintf('10:%02d',$i),'body'=>'Observation '.$i]));}$s->save($a['my'],null,$this->input($other,['activity'=>'None','date'=>'2025-01-01']));$page=$s->entries($a['my']);self::assertCount(20,$page['rows']);self::assertSame(24,$page['total']);self::assertCount(4,$s->entries($a['my'],[],2)['rows']);$all=$s->entries($a['my'],['horse'=>$h,'order'=>'oldest'],null);self::assertCount(23,$all['rows']);self::assertSame('10:00:00',$all['rows'][0]['local_time']);self::assertSame('10:22:00',$all['rows'][22]['local_time']);self::assertSame(0,$s->entries($a['my'],['activity'=>'Schooling'])['total']);self::assertSame(1,$s->entries($a['my'],['to'=>'2025-12-31'])['total']);
        $html=DiaryPdf::html($all['rows'],'Willow');self::assertStringContainsString('Observation 0',$html);self::assertStringContainsString('Observation 22',$html);
    }
    public function testSharedHorseDoesNotExposeAnotherAuthorsDiary():void
    {
        $a=$this->actor();$b=$this->actor('Ella Banks');$h=$this->horse($a);$s=$this->diary();$id=$s->save($a['my'],null,$this->input($h));self::$pdo->prepare("INSERT INTO horse_shares(person_id,horse_id,recipient_account_id,kind,party_name,recipient_email_key,code_hash,state,can_edit,can_read_care,can_record_care,starts_on,responsibilities,created_at) VALUES (?,?,?,'loan','Ella Banks',?,?,'accepted',1,1,1,'2020-01-01','Synthetic loan',UTC_TIMESTAMP(6))")->execute([$a['person_id'],$h,$b['account_id'],$b['email'],hash('sha256',random_bytes(32))]);
        self::assertSame(0,$s->entries($b['my'])['total']);$this->denied(fn()=>$s->detail($b['my'],$id));$own=$s->save($b['my'],null,$this->input($h,['body'=>'Borrower private journal']));self::assertSame(1,$s->entries($b['my'])['total']);self::$pdo->prepare("UPDATE horse_shares SET state='ended' WHERE horse_id=?")->execute([$h]);self::assertSame('Borrower private journal',$s->detail($b['my'],$own)['body']);$this->denied(fn()=>$s->save($b['my'],null,$this->input($h)));self::assertSame(1,$s->entries($a['my'])['total']);
    }
    public function testHiddenTimezoneDefaultsAndHistoricalZonePreservation():void
    {
        $a=$this->actor();$h=$this->horse($a);$s=$this->diary();$id=$s->save($a['my'],null,$this->input($h,['timezone'=>'America/New_York']));self::assertSame('Europe/London',$s->detail($a['my'],$id)['timezone']);
        self::$pdo->prepare("UPDATE horse_diary_entries SET timezone='America/New_York',authored_at='2026-12-18 21:30:00' WHERE id=?")->execute([$id]);$s->save($a['my'],$id,$this->input($h,['revision'=>'1','time'=>'17:30','timezone'=>'Europe/London']));$r=$s->detail($a['my'],$id);self::assertSame('America/New_York',$r['timezone']);self::assertSame('2026-12-18 22:30:00',$r['authored_at']);self::assertSame('17:30:00',$r['local_time']);
    }
    protected function tearDown():void
    {foreach($this->actors as $a){self::$pdo->prepare('DELETE FROM horse_diary_audit WHERE author_id=?')->execute([$a['account_id']]);self::$pdo->prepare('DELETE FROM horse_diary_entries WHERE author_id=?')->execute([$a['account_id']]);}foreach($this->actors as $a){self::$pdo->prepare('DELETE FROM horse_shares WHERE recipient_account_id=?')->execute([$a['account_id']]);}$this->cleanCare();}
}
