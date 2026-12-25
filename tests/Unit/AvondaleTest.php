<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;
use PHPUnit\Framework\TestCase;
use HorseLane\Database\Credentials;
require_once dirname(__DIR__,2).'/bin/support/AvondaleSource.php';
require_once dirname(__DIR__,2).'/bin/support/AvondaleStore.php';
require_once dirname(__DIR__,2).'/bin/support/LegacyUatGuard.php';
require_once dirname(__DIR__,2).'/bin/support/AvondaleFiles.php';
require_once dirname(__DIR__,2).'/bin/support/AvondaleVerify.php';

final class AvondaleTest extends TestCase
{
    public function testSourceKeysAreStableAcrossOrderAndChanceLoanRows():void
    {
        $rows=[['Chance','Jade','Cob','Chestnut','Loan'],['Dante','Adam Stonley- Harrington','Oldenburg','Black',''],['Chance','Ellie Johnson','Cob','Chestnut','']];
        $first=\AvondaleSource::horseRows($rows);$second=\AvondaleSource::horseRows(array_reverse($rows));self::assertSame($first,$second);self::assertSame(['h02','h04'],array_keys($first));self::assertSame('c04',$first['h04']['owner']);self::assertSame('c02',$first['h02']['owner']);self::assertSame('c08',\AvondaleSource::character('Madison Buckly'));self::assertSame('c20',\AvondaleSource::character('Felix Shnieder'));
    }
    public function testUnexpectedSameNameHorsesAreRejectedRatherThanMerged():void
    {$this->expectException(\RuntimeException::class);\AvondaleSource::horseRows([['Milan','Jazzmine Hill'],['Milan','Mark Goodlass']]);}
    public function testOnlyConfirmedLoopbackDevTargetIsAccepted():void
    {
        \AvondaleStore::guard(new Credentials('127.0.0.1',3307,'horselane_dev','hl_dev_app','unused','dev'));self::assertTrue(true);
        foreach([['127.0.0.1',3306,'horselane_dev','hl_dev_app','dev'],['127.0.0.1',3307,'horselane_demo','hl_demo_app','demo'],['remote.test',3307,'horselane_dev','hl_dev_app','dev'],['127.0.0.1',3307,'horselane_test','hl_test','test']] as [$host,$port,$db,$user,$environment]){try{\AvondaleStore::guard(new Credentials($host,$port,$db,$user,'unused',$environment));self::fail('Unsafe reset target accepted.');}catch(\RuntimeException){self::assertTrue(true);}}
    }
    private function tables():array
    {return ['accounts'=>['keys'=>['id'],'rows'=>[['id'=>1,'person_id'=>1],['id'=>6,'person_id'=>6]]],'persons'=>['keys'=>['id'],'rows'=>[['id'=>1],['id'=>6]]],'organisations'=>['keys'=>['id'],'rows'=>[['id'=>1,'created_by'=>1],['id'=>3,'created_by'=>6]]],'contacts'=>['keys'=>['id'],'rows'=>[['id'=>1,'organisation_id'=>1],['id'=>2,'organisation_id'=>3]]],'horse_identities'=>['keys'=>['id'],'rows'=>[]],'dependent'=>['keys'=>['id'],'rows'=>[['id'=>99,'contact_id'=>1]]]];}
    public function testClosureSelectsDependentsAndPreservesUnrelatedOwner():void
    {
        $tables=$this->tables();$fk=[['child'=>'dependent','parent'=>'contacts','child_keys'=>'contact_id','parent_keys'=>'id']];$plan=\AvondaleStore::plan($tables,$fk,[1],[1],[1]);self::assertCount(1,$plan['accounts']);self::assertArrayHasKey('["99"]',$plan['dependent']);self::assertArrayNotHasKey('["6"]',$plan['accounts']);self::assertArrayNotHasKey('["3"]',$plan['organisations']);self::assertSame($plan,\AvondaleStore::plan($tables,$fk,[1],[1],[1]));
    }
    public function testClosureCannotSweepRecordsOwnedByProtectedPerson():void
    {
        $tables=$this->tables();$tables['dependent']['rows'][0]['person_id']=6;$this->expectException(\RuntimeException::class);\AvondaleStore::plan($tables,[['child'=>'dependent','parent'=>'contacts','child_keys'=>'contact_id','parent_keys'=>'id']],[1],[1],[1]);
    }
    public function testLegacyPreparationFailsClosedWhenReplacementJournalExists():void
    {
        $root=sys_get_temp_dir().'/hl-avondale-'.bin2hex(random_bytes(6));mkdir($root.'/avondale',0700,true);file_put_contents($root.'/avondale/dataset.private.json','{}');
        try{$this->expectException(\RuntimeException::class);\LegacyUatGuard::check($root);}finally{unlink($root.'/avondale/dataset.private.json');rmdir($root.'/avondale');rmdir($root);}
    }
    public function testCleanupCannotEscapePrivateRuntime():void
    {$this->expectException(\RuntimeException::class);\AvondaleFiles::backup(sys_get_temp_dir(),sys_get_temp_dir(),['../outside.bin'=>['sha256'=>str_repeat('a',64),'kind'=>'document']]);}
    public function testRepeatFingerprintDetectsChangedIdentityAndIgnoresObjectOrder():void
    {
        $a=['ids'=>['persons'=>['c01'=>101]],'people'=>['c01'=>['password'=>'unused synthetic test value','name'=>'Example']],'media'=>[]];$b=['media'=>[],'people'=>$a['people'],'ids'=>$a['ids']];self::assertSame(\AvondaleVerify::fingerprint($a,''),\AvondaleVerify::fingerprint($b,''));$b['ids']['persons']['c01']=102;self::assertNotSame(\AvondaleVerify::fingerprint($a,''),\AvondaleVerify::fingerprint($b,''));
    }
}
