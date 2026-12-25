<?php
declare(strict_types=1);
namespace HorseLane\Tests\Integration;
use HorseLane\Tests\Support\{DatabaseTestCase,CareFixture};
use HorseLane\Identity\IdentityRuntime;
use HorseLane\Records\CoreRecords;
use HorseLane\Booking\BookingService;
use HorseLane\View\GettingStarted;
final class GettingStartedTest extends DatabaseTestCase
{
    use CareFixture {tearDown as private fixtureTearDown;}
    protected function tearDown():void
    {
        foreach($this->actors as $actor){$q=self::$pdo->prepare('DELETE r FROM horse_primary_residencies r JOIN personal_horse_stays s ON s.id=r.personal_stay_id WHERE s.person_id=?');$q->execute([$actor['person_id']]);$q=self::$pdo->prepare('DELETE FROM personal_horse_stays WHERE person_id=?');$q->execute([$actor['person_id']]);}
        foreach($this->orgs as $org){$q=self::$pdo->prepare('DELETE FROM hire_policies WHERE organisation_id=?');$q->execute([$org]);}
        $this->fixtureTearDown();
    }
    private function guide():GettingStarted
    {
        $records=new CoreRecords(self::$pdo,$this->identity,$this->org,$this->horses,fn()=>$this->now);
        return new GettingStarted(new IdentityRuntime($this->identity,$this->org,$this->horses,$records,$this->care,new BookingService(self::$pdo,$this->identity,fn()=>$this->now)));
    }
    public function testIndependentPersonalProgressResumesFromRecordsWithoutOrganisationOrWizardFlags():void
    {
        $owner=$this->actor('Olivia Banks');$other=$this->actor('Sophie Bennett');$this->horse($other,'Private unrelated horse');
        $g=$this->guide();$start=$g->load($owner['my'],'my');self::assertNull($start['organisation']);self::assertCount(4,$start['steps']);self::assertFalse($start['steps'][1]['complete']);self::assertStringNotContainsString('Private unrelated horse',json_encode($start));
        $horse=$this->horse($owner,'Willow');$site=$this->horses->addPersonalLocation($owner['my'],'Orchard paddock','external',bin2hex(random_bytes(16)));$this->horses->placePersonal($owner['my'],$horse,$site,bin2hex(random_bytes(16)));
        $records=new CoreRecords(self::$pdo,$this->identity,$this->org,$this->horses,fn()=>$this->now);$person=$records->listing($owner['my'],'my','person')[0];$records->save($owner['my'],'my','person',(int)$person['id'],null,null,['first_name'=>'Olivia','surname'=>'Banks'],(int)$person['profile_revision']);
        $resumed=$g->load($owner['my'],'my');self::assertTrue($resumed['steps'][0]['complete']);self::assertTrue($resumed['steps'][1]['complete']);self::assertFalse($resumed['steps'][2]['complete']);self::assertTrue($resumed['steps'][3]['complete']);self::assertSame([],$this->org->organisations($owner['app']));self::assertStringContainsString('horse='.$horse,$resumed['suggestions'][0]['href']);self::assertSame($resumed,$g->load($owner['my'],'my'));
    }
    public function testPremisesFreeClubAndMixedActivitiesHaveAppropriateNonBlockingGuidance():void
    {
        $owner=$this->actor();$org=$this->org->create($owner['app'],'Bracken Vale Riding Club','Europe/London','club',bin2hex(random_bytes(16)));$this->orgs[]=$org;
        $guide=$this->guide()->load($owner['app'],'app',$org);$titles=array_column($guide['steps'],'title');self::assertContains('Create a membership type',$titles);self::assertNotContains('Add your location',$titles);self::assertNotContains('Add facilities',$titles);self::assertStringContainsString('dashboard?organisation='.$org,$guide['dashboard']);
        $this->org->addActivity($owner['app'],$org,'livery','Orchard livery',bin2hex(random_bytes(16)));$mixed=$this->guide()->load($owner['app'],'app',$org);$titles=array_column($mixed['steps'],'title');self::assertContains('Create a membership type',$titles);self::assertContains('Add your location',$titles);self::assertContains('Add your first customer',$titles);self::assertSame(1,count(array_filter($titles,static fn($t)=>$t==='Choose business activities')));
    }
    public function testForeignOrganisationAndEndedStaffAccessNeverBecomeSetupAuthority():void
    {
        $owner=$this->actor();$reader=$this->actor('Robin Hayes');[$org]=$this->yard($owner);$g=$this->guide();$this->denied(fn()=>$g->load($reader['app'],'app',$org));
        $contact=$this->org->contact($owner['app'],$org,'Robin Hayes',$reader['email'],true,bin2hex(random_bytes(16)));$this->org->invite($owner['app'],$org,$contact,$reader['email'],'reader',null);self::assertTrue($this->org->consent($reader['my'],'my',$this->mail->code,true,true));$q=self::$pdo->prepare("SELECT id FROM invitations WHERE organisation_id=? AND contact_id=? AND state='consented'");$q->execute([$org,$contact]);$this->org->confirm($owner['app'],$org,(int)$q->fetchColumn());
        $guide=$g->load($reader['app'],'app',$org);self::assertSame([],$guide['steps']);self::assertNull($guide['allowance']);self::assertSame('Open your dashboard',$guide['suggestions'][0]['title']);
        $q=self::$pdo->prepare('SELECT id FROM organisation_access_assignments WHERE organisation_id=? AND account_id=? AND revoked_at IS NULL');$q->execute([$org,$reader['account_id']]);$this->org->revoke($owner['app'],$org,(int)$q->fetchColumn());$this->denied(fn()=>$g->load($reader['app'],'app',$org));
    }
}
