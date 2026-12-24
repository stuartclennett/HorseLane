<?php
declare(strict_types=1);
namespace HorseLane\Tests\Integration;

use HorseLane\Tests\Support\{DatabaseTestCase,CareFixture};
use HorseLane\Identity\IdentityRuntime;
use HorseLane\Booking\BookingService;
use HorseLane\Organisations\{OrganisationService,OrganisationDashboard};
use HorseLane\View\{Renderer,OrganisationNavigation};
use HorseLane\Http\{AccountPortal,Request};
use HorseLane\Core\Config;
use HorseLane\Security\Csrf;

final class OrganisationWorkspaceTest extends DatabaseTestCase
{
    use CareFixture {tearDown as private fixtureTearDown;}
    protected function tearDown():void
    {foreach($this->orgs as $org){foreach(['event_audit','event_items','organised_events','teaching_instructors','hire_policies'] as $table){self::$pdo->prepare('DELETE FROM '.$table.' WHERE organisation_id=?')->execute([$org]);}}$this->fixtureTearDown();}
    private function create(array $a,string $type='club'):int{$id=$this->org->create($a['app'],'Birchwood '.$type,'Europe/London',$type,bin2hex(random_bytes(16)));$this->orgs[]=$id;return $id;}
    private function grant(array $a,int $org,string $role,?int $site=null):int
    {
        $q=self::$pdo->prepare('SELECT MAX(version) FROM role_templates WHERE code=?');$q->execute([$role]);$version=(int)$q->fetchColumn();
        self::$pdo->prepare('INSERT INTO organisation_access_assignments(organisation_id,account_id,role_code,role_version,location_id,starts_at,granted_by) VALUES (?,?,?,?,?,?,?)')->execute([$org,$a['account_id'],$role,$version,$site,gmdate('Y-m-d H:i:s',$this->now),$a['account_id']]);$id=(int)self::$pdo->lastInsertId();self::$pdo->prepare('INSERT INTO assignment_capabilities(organisation_id,assignment_id,capability) SELECT ?,?,capability FROM role_template_capabilities WHERE role_code=? AND role_version=?')->execute([$org,$id,$role,$version]);return $id;
    }
    private function runtime():IdentityRuntime{return new IdentityRuntime($this->identity,$this->org,$this->horses,null,$this->care,new BookingService(self::$pdo,$this->identity,fn()=>$this->now));}

    public function testM75DNewActivityDashboardsUseRealPrerequisitesAndRejectForeignLocation():void
    {
        $owner=$this->actor('Alex Morton');$reader=$this->actor('Robin Hayes');$builder=new \HorseLane\Organisations\BusinessDashboard($this->runtime());
        foreach(['livery'=>'Set up your yard','club'=>'Start your riding club','venue'=>'Set up your venue'] as $type=>$title){$id=$this->create($owner,$type);$shell=$this->org->workspace($owner['app'],$id);$d=$builder->load($owner['app'],$shell);self::assertSame($title,$d['starts'][0]['title']);self::assertSame([], $d['agenda']);self::assertSame([], $d['attention']);self::assertStringNotContainsString('Handover',json_encode($d));$this->denied(fn()=>$builder->load($owner['app'],$shell,999999));}
    }

    public function testLastOrganisationSurvivesSessionChangesButNeverRevokedAccess():void
    {
        $a=$this->actor();self::assertNull($this->org->landing($a['app']));$one=$this->create($a);self::assertSame($one,$this->org->landing($a['app']));$two=$this->create($a,'instructor');self::assertNull($this->org->landing($a['app']));$this->org->workspace($a['app'],$two);
        $fresh=$this->identity->authenticate($a['email'],'Synthetic care test passphrase 2033.','app','127.0.0.1');self::assertSame($two,$this->org->landing($fresh));
        self::$pdo->prepare('UPDATE organisation_access_assignments SET revoked_at=? WHERE organisation_id=? AND account_id=?')->execute([gmdate('Y-m-d H:i:s',$this->now),$two,$a['account_id']]);self::assertSame($one,$this->org->landing($fresh));$this->denied(fn()=>$this->org->workspace($fresh,$two));self::assertSame($two,(int)self::$pdo->query('SELECT last_organisation_id FROM account_workspace_preferences WHERE account_id='.$a['account_id'])->fetchColumn());
        self::$pdo->prepare('UPDATE organisation_access_assignments SET revoked_at=? WHERE organisation_id=? AND account_id=?')->execute([gmdate('Y-m-d H:i:s',$this->now),$one,$a['account_id']]);self::assertNull($this->org->landing($fresh));
    }
    public function testCreationAllowanceIsAccountScopedAndIdempotentNotEmploymentOrMembership():void
    {
        $a=$this->actor();$owner=$this->actor();$other=$this->create($owner);$this->grant($a,$other,'reader');self::$pdo->prepare('INSERT INTO account_creation_entitlements(account_id,organisation_limit) VALUES (?,1)')->execute([$a['account_id']]);self::assertSame(0,$this->org->creationAllowance($a['app'])['used']);
        $key=bin2hex(random_bytes(16));$org=$this->org->create($a['app'],'Allowed organisation','Europe/London','club',$key);$this->orgs[]=$org;self::assertSame($org,$this->org->create($a['app'],'Allowed organisation','Europe/London','club',$key));self::assertFalse($this->org->creationAllowance($a['app'])['can_create']);$this->denied(fn()=>$this->create($a));
        $closed=new OrganisationService(self::$pdo,$this->identity,$this->mail,fn()=>$this->now,null);$this->denied(fn()=>$closed->create($owner['app'],'No configured allowance','Europe/London','club',bin2hex(random_bytes(16))));
    }
    public function testActivityAwareCombinedNavigationAndScopedDashboard():void
    {
        $owner=$this->actor();$staff=$this->actor();[$yard,$site]=$this->yard($owner);$private=$this->org->addLocation($owner['app'],$yard,'Restricted site','Europe/London',bin2hex(random_bytes(16)));$this->grant($staff,$yard,'location_manager',$site);
        $club=$this->create($owner);$shell=$this->org->workspace($owner['app'],$club);$nav=OrganisationNavigation::groups($shell);self::assertArrayNotHasKey('Livery management',$nav);self::assertArrayNotHasKey('Horse care',$nav);self::assertArrayNotHasKey('Facilities & hire',$nav);self::assertArrayHasKey('events-members',$nav['Riding club']);
        $this->org->addActivity($owner['app'],$yard,'club','Riding club',bin2hex(random_bytes(16)));$this->org->addActivity($owner['app'],$yard,'instructor','Tuition',bin2hex(random_bytes(16)));$shell=$this->org->workspace($owner['app'],$yard);$nav=OrganisationNavigation::groups($shell);self::assertArrayHasKey('Livery management',$nav);self::assertArrayHasKey('Riding club',$nav);self::assertArrayHasKey('events-instructors',$nav['Events & tuition']);$keys=[];foreach($nav as $links){$keys=[...$keys,...array_keys($links)];}self::assertSame(count($keys),count(array_unique($keys)));
        $customer=$this->org->contact($owner['app'],$yard,'Private customer',null,true,bin2hex(random_bytes(16)));$this->horses->createOrganisationHorse($owner['app'],$yard,$private,$customer,'','Hidden horse',bin2hex(random_bytes(16)));
        $scoped=$this->org->workspace($staff['app'],$yard);self::assertSame([$site],$scoped['sites']['horse.read']);$dashboard=(new OrganisationDashboard($this->runtime()))->load($staff['app'],$scoped);self::assertStringNotContainsString('Hidden horse',json_encode($dashboard));self::assertArrayNotHasKey('Riding club',$dashboard['sections']);self::assertSame(0,$dashboard['sections']['Livery yard'][0]['value']);self::assertArrayNotHasKey('events-members',OrganisationNavigation::groups($scoped)['Riding club']??[]);
        $this->denied(fn()=>$this->org->workspace($staff['app'],$club));
    }
    public function testConcurrentCreationCannotExceedAccountAllowance():void
    {
        $a=$this->actor();self::$pdo->prepare('INSERT INTO account_creation_entitlements(account_id,organisation_limit) VALUES (?,1)')->execute([$a['account_id']]);$commands=[];for($i=0;$i<2;$i++){$commands[]=['mode'=>'m7-org-create','reference'=>$a['app'],'surface'=>'app','now'=>$this->now,'operation'=>bin2hex(random_bytes(16))];}
        try{$results=$this->race($commands);self::assertCount(1,array_filter($results,static fn($r)=>$r['accepted']));self::assertSame(1,$this->org->creationAllowance($a['app'])['used']);}finally{$q=self::$pdo->prepare('SELECT id FROM organisations WHERE created_by=?');$q->execute([$a['account_id']]);$this->orgs=[...$this->orgs,...array_map('intval',$q->fetchAll(\PDO::FETCH_COLUMN))];}
    }
    public function testInstructorSummaryCountsOnlyOpenAvailableAppointments():void
    {
        $a=$this->actor();$org=$this->create($a,'instructor');$booking=new BookingService(self::$pdo,$this->identity,fn()=>$this->now);$events=new \HorseLane\Events\EventService($booking);$auth=['reference'=>$a['app'],'surface'=>'app'];
        $teacher=(new \HorseLane\Events\TeachingService($events))->saveInstructor($auth,$org,null,['name'=>'Lucy Hart','account_id'=>$a['account_id'],'active'=>'1','duration'=>'60','price'=>'25']);
        $event=$events->saveEvent($auth,$org,null,['title'=>'Private lessons','kind'=>'lesson','venue_name'=>'Customer premises','venue_confirmed'=>'1','starts_at'=>$this->day(2).'T09:00','ends_at'=>$this->day(2).'T17:00','opens_at'=>$this->day(-3).'T00:00','closes_at'=>$this->day(2).'T17:00','status'=>'published','visibility'=>'public','eligibility'=>'open','terms'=>'Synthetic lesson terms','hire_price'=>'0']);
        $item=$events->saveItem($auth,$org,$event,null,['name'=>'Morning lesson','opens_at'=>$this->day(-3).'T00:00','closes_at'=>$this->day(1).'T17:00','discipline'=>'flatwork','instructor_id'=>$teacher,'starts_at'=>$this->day(2).'T10:00','ends_at'=>$this->day(2).'T11:00','price'=>'25','capacity'=>'1','horse_required'=>'0']);
        $shell=$this->org->workspace($a['app'],$org);$dashboard=new OrganisationDashboard($this->runtime());$available=static function($d){foreach($d['sections']['Tuition'] as $metric){if($metric['label']==='Sessions with available places'){return $metric['value'];}}return null;};self::assertSame(1,$available($dashboard->load($a['app'],$shell)));
        self::$pdo->prepare('UPDATE event_items SET closes_at=? WHERE id=?')->execute([$this->day(-1).' 00:00:00',$item]);self::assertSame(0,$available($dashboard->load($a['app'],$shell)));
    }
    public function testPortalOpeningLoginAndBreadcrumbUseDashboard():void
    {
        $this->now=time();$a=$this->actor();$one=$this->create($a);$two=$this->create($a,'instructor');$root=dirname(__DIR__,2);$private=sys_get_temp_dir().'/horselane-shell-'.bin2hex(random_bytes(8));mkdir($private);mkdir($private.'/logs');
        try{$portal=new AccountPortal(new Config('test',true,$private,[]),new Renderer($root.'/views'),$this->runtime());$session=['identity_reference'=>$a['app']];
            $home=$portal->handle(new Request('GET','app.horselane.test','/account/home',true,'127.0.0.1'),'app','app.horselane.test',$session);self::assertSame('/index.php/account/organisations',$home->headers['Location']);
            $page=$portal->handle(new Request('GET','app.horselane.test','/account/dashboard',true,'127.0.0.1',query:['organisation'=>$two]),'app','app.horselane.test',$session);self::assertSame(200,$page->status);self::assertStringContainsString('<h1>Birchwood instructor</h1>',$page->body);self::assertStringContainsString('Switch Organisation',$page->body);self::assertStringNotContainsString('Livery management',$page->body);self::assertSame($two,$this->org->landing($a['app']));
            $session=[];$csrf=(new Csrf())->token($session,time());$login=$portal->handle(new Request('POST','app.horselane.test','/account/login',true,'127.0.0.1',['_csrf'=>$csrf,'email'=>$a['email'],'password'=>'Synthetic care test passphrase 2033.'],'https://app.horselane.test'),'app','app.horselane.test',$session);self::assertSame('/index.php/account/dashboard?organisation='.$two,$login->headers['Location']);
            $session['event_quote']=['organisation'=>$two];$session['hire_selection']=['organisation'=>$two];$session['hire_rule_preview']='old-preview';$csrf=(new Csrf())->token($session,time());$select=$portal->handle(new Request('POST','app.horselane.test','/account/organisation',true,'127.0.0.1',['_csrf'=>$csrf,'action'=>'select','organisation_id'=>$one],'https://app.horselane.test'),'app','app.horselane.test',$session);self::assertSame('/index.php/account/dashboard?organisation='.$one,$select->headers['Location']);self::assertArrayNotHasKey('event_quote',$session);self::assertArrayNotHasKey('hire_selection',$session);self::assertArrayNotHasKey('hire_rule_preview',$session);
            $forged=$portal->handle(new Request('GET','app.horselane.test','/account/dashboard',true,'127.0.0.1',query:['organisation'=>999999999]),'app','app.horselane.test',$session);self::assertSame(403,$forged->status);
        }finally{foreach(glob($private.'/logs/*')?:[] as $file){unlink($file);}rmdir($private.'/logs');rmdir($private);}
    }
}
