<?php
declare(strict_types=1);
namespace HorseLane\Tests\Integration;
use HorseLane\Tests\Support\{DatabaseTestCase,CareFixture};
use HorseLane\Diary\DiaryService;
require_once dirname(__DIR__,2).'/bin/support/UatConsolidation.php';

final class UatConsolidationTest extends DatabaseTestCase
{
    use CareFixture{tearDown as private cleanCare;}
    public function testConsolidatesScopedRecordsAndCompositeKeysWithoutDeletingHistory():void
    {
        $old=$this->actor('Previous Personal');$current=$this->actor('Current Personal');$other=$this->actor('Unrelated Person');$h=$this->horse($old);$home=$this->horses->addPersonalLocation($old['my'],'Independent paddock','private',bin2hex(random_bytes(16)));$this->horses->placePersonal($old['my'],$h,$home,bin2hex(random_bytes(16)));$record=$this->record($old,$h,['visibility'=>'private','private_notes'=>'Author only']);$diary=new DiaryService(self::$pdo,$this->identity,$this->org);$id=$diary->save($old['my'],null,['horse'=>$h,'date'=>'2026-12-18','time'=>'16:30','body'=>'Previous diary history','condition'=>'7','behaviour'=>'8','condition_chosen'=>'1','behaviour_chosen'=>'1','operation'=>bin2hex(random_bytes(16))]);
        $before=self::$pdo->query('SELECT COUNT(*) FROM personal_horses')->fetchColumn();$result=\UatConsolidation::apply(self::$pdo,[(int)$old['account_id']=>(int)$current['account_id']],[(int)$old['person_id']=>(int)$current['person_id']],[$old['email']=>$current['email']]);self::assertTrue($result['foreign_key_checks_restored']);self::assertSame('1',(string)self::$pdo->query('SELECT @@SESSION.foreign_key_checks')->fetchColumn());self::assertSame($before,self::$pdo->query('SELECT COUNT(*) FROM personal_horses')->fetchColumn());$ref=$this->identity->authenticate($current['email'],'Synthetic care test passphrase 2033.','my','127.0.0.1');self::assertIsString($ref);self::assertSame('Previous diary history',$diary->detail($ref,$id)['body']);self::assertSame('Author only',$this->care->detail($ref,'my',null,null,'record',$record)['private_notes']);$rows=$this->horses->personal($ref);self::assertContains($h,array_column($rows['horses'],'id'));self::assertSame((int)$current['person_id'],(int)self::$pdo->query('SELECT person_id FROM personal_horse_stays WHERE horse_id='.(int)$h)->fetchColumn());self::assertNull($this->identity->authenticate($old['email'],'Synthetic care test passphrase 2033.','my','127.0.0.1'));$this->denied(fn()=>$diary->detail($other['my'],$id));
    }
    public function testRollsBackInvalidSelfSharingAndRestoresChecks():void
    {
        $old=$this->actor();$current=$this->actor('Separate Borrower');$h=$this->horse($old);self::$pdo->prepare("INSERT INTO horse_shares(person_id,horse_id,recipient_account_id,kind,party_name,recipient_email_key,code_hash,state,can_edit,can_read_care,can_record_care,starts_on,responsibilities,created_at) VALUES (?,?,?,'loan','Separate Borrower',?,?,'accepted',1,1,1,'2020-01-01','Fixture only',UTC_TIMESTAMP(6))")->execute([$old['person_id'],$h,$current['account_id'],$current['email'],hash('sha256',random_bytes(32))]);
        try{\UatConsolidation::apply(self::$pdo,[(int)$old['account_id']=>(int)$current['account_id']],[(int)$old['person_id']=>(int)$current['person_id']],[$old['email']=>$current['email']]);self::fail('Self-sharing merge accepted');}catch(\RuntimeException){self::assertSame((int)$old['person_id'],(int)self::$pdo->query('SELECT person_id FROM personal_horses WHERE id='.(int)$h)->fetchColumn());self::assertSame('active',self::$pdo->query('SELECT status FROM accounts WHERE id='.(int)$old['account_id'])->fetchColumn());self::assertSame('1',(string)self::$pdo->query('SELECT @@SESSION.foreign_key_checks')->fetchColumn());}
    }
    protected function tearDown():void{foreach($this->actors as $a){self::$pdo->prepare('DELETE FROM horse_primary_residencies WHERE personal_stay_id IN (SELECT id FROM personal_horse_stays WHERE person_id=?)')->execute([$a['person_id']]);self::$pdo->prepare('DELETE FROM personal_horse_stays WHERE person_id=?')->execute([$a['person_id']]);self::$pdo->prepare('DELETE FROM horse_diary_audit WHERE author_id=?')->execute([$a['account_id']]);self::$pdo->prepare('DELETE FROM horse_diary_entries WHERE author_id=?')->execute([$a['account_id']]);}$this->cleanCare();}
}
