<?php
declare(strict_types=1);
namespace HorseLane\Tests\Support;
use HorseLane\Care\{CareService,ReminderService};
use HorseLane\Database\{Migration,Migrator};
use HorseLane\Identity\{IdentityService,SyntheticDelivery};
use HorseLane\Organisations\OrganisationService;
use HorseLane\Horses\HorseService;
use HorseLane\Tests\Support\DatabaseTestCase;
use PDO;

trait CareFixture
{
    protected IdentityService $identity;protected OrganisationService $org;protected HorseService $horses;protected CareService $care;protected SyntheticDelivery $mail;
    protected int $now=2000000000;protected array $actors=[];protected array $orgs=[];protected array $buckets=[];
    public static function setUpBeforeClass():void{parent::setUpBeforeClass();(new Migrator(self::$pdo))->run(Migration::catalogue(dirname(__DIR__,2).'/database/migrations'));}
    protected function setUp():void
    {
        $this->buckets=self::$pdo->query('SELECT bucket_key FROM authentication_rate_buckets')->fetchAll(PDO::FETCH_COLUMN);
        $this->mail=new class implements SyntheticDelivery{public string $code='';public function send(string $purpose,#[\SensitiveParameter]string $email,#[\SensitiveParameter]string $code):void{$this->code=$code;}};
        $clock=fn():int=>$this->now;$this->identity=new IdentityService(self::$pdo,$this->mail,random_bytes(32),$clock);$this->org=new OrganisationService(self::$pdo,$this->identity,$this->mail,$clock);$this->horses=new HorseService(self::$pdo,$this->identity,$this->org,$clock);$this->care=new CareService(self::$pdo,$this->identity,$this->org,$clock);
    }
    protected function actor(string $name='Lucy Hart'):array
    {
        $email='m5-care-'.bin2hex(random_bytes(6)).'@m5-fixture.example';$password='Synthetic care test passphrase 2033.';$flow=$this->identity->requestRegistration($email,$password,$name,true,'127.0.0.1');self::assertTrue($this->identity->verifyRegistration($email,$this->mail->code,$flow,'127.0.0.1'));$my=$this->identity->authenticate($email,$password,'my','127.0.0.1');$app=$this->identity->authenticate($email,$password,'app','127.0.0.1');$a=['my'=>$my,'app'=>$app,'email'=>$email,...$this->identity->accountForSession($my,'my')];$this->actors[]=$a;return $a;
    }
    protected function horse(array $a,string $name='Willow'):int{return $this->horses->createPersonal($a['my'],$name,bin2hex(random_bytes(16)));}
    protected function yard(array $a):array{$org=$this->org->create($a['app'],'Birchwood Equestrian','Europe/London','livery',bin2hex(random_bytes(16)));$this->orgs[]=$org;$site=$this->org->addLocation($a['app'],$org,'Orchard Yard','Europe/London',bin2hex(random_bytes(16)));return [$org,$site];}
    protected function day(int $offset=0):string{return gmdate('Y-m-d',$this->now+$offset*86400);}
    protected function record(array $a,int $horse,array $extra=[]):int{return $this->care->saveRecord($a['my'],'my',null,null,$horse,null,0,array_replace(['category'=>'other','care_date'=>$this->day(),'title'=>'Routine care'],$extra));}
    protected function denied(\Closure $f):void{try{$f();self::fail('Unauthorised operation succeeded.');}catch(\DomainException|\InvalidArgumentException){self::assertTrue(true);}}
    protected function race(array $commands):array
    {
        $workers=[];$results=[];try{foreach($commands as $command){$pipes=[];$process=proc_open([PHP_BINARY,'-d','xdebug.mode=off','-d','xdebug.log=',dirname(__DIR__).'/Support/care-worker.php'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,dirname(__DIR__,2));self::assertIsResource($process);$workers[]=compact('process','pipes');stream_set_timeout($pipes[1],25);fwrite($pipes[0],json_encode($command,JSON_THROW_ON_ERROR)."\n");fflush($pipes[0]);}foreach($workers as $worker){self::assertSame("READY\n",fgets($worker['pipes'][1]));}foreach($workers as $worker){fwrite($worker['pipes'][0],"GO\n");fflush($worker['pipes'][0]);}foreach($workers as $worker){$results[]=json_decode((string)fgets($worker['pipes'][1]),true,8,JSON_THROW_ON_ERROR);}}finally{foreach($workers as $worker){foreach($worker['pipes'] as $pipe){if(is_resource($pipe)){fclose($pipe);}}if(proc_get_status($worker['process'])['running']){proc_terminate($worker['process']);}proc_close($worker['process']);}}return $results;
    }
    protected function tearDown():void
    {
        // Only this test's synthetic actors and source rows; never dev/demo or unrelated fixtures.
        $accounts=array_column($this->actors,'account_id');if(!$accounts){return;}$marks=implode(',',array_fill(0,count($accounts),'?'));$q=fn($sql,$args=[])=>self::$pdo->prepare($sql)->execute($args);
        $q("DELETE FROM care_revisions WHERE amended_by IN ($marks)",$accounts);$q("DELETE FROM care_notifications WHERE account_id IN ($marks)",$accounts);$q("DELETE FROM care_notification_preferences WHERE account_id IN ($marks)",$accounts);
        foreach(['record'=>'care_records','document'=>'care_documents','case'=>'care_cases'] as $kind=>$table){$q("DELETE FROM care_access WHERE kind=? AND record_id IN (SELECT id FROM $table WHERE created_by IN ($marks))",[$kind,...$accounts]);$q("DELETE FROM care_person_access WHERE kind=? AND record_id IN (SELECT id FROM $table WHERE created_by IN ($marks))",[$kind,...$accounts]);}
        $q("DELETE FROM care_documents WHERE created_by IN ($marks)",$accounts);$q("DELETE FROM care_participants WHERE appointment_id IN (SELECT id FROM care_appointments WHERE created_by IN ($marks))",$accounts);foreach(['care_due','care_records','care_cases','care_appointments','care_shifts','care_audit'] as $table){$q("DELETE FROM $table WHERE ".($table==='care_audit'?'actor_id':'created_by')." IN ($marks)",$accounts);}
        $identities=[];
        foreach($this->orgs as $org){foreach(self::$pdo->query('SELECT identity_id FROM organisation_horses WHERE organisation_id='.(int)$org)->fetchAll(PDO::FETCH_COLUMN) as $id){$identities[]=$id;}$q('DELETE p FROM horse_primary_residencies p JOIN horse_residencies r ON r.id=p.organisation_residency_id WHERE r.organisation_id=?',[$org]);foreach(['horse_links','horse_residencies','horse_events','organisation_horses'] as $table){$q('DELETE FROM '.$table.' WHERE organisation_id=?',[$org]);}$q('UPDATE livery_packages SET current_version_id=NULL WHERE organisation_id=?',[$org]);$q('UPDATE contacts SET active_link_id=NULL WHERE organisation_id=?',[$org]);foreach(['livery_package_versions','livery_packages','invitations','contact_links','assignment_capabilities','organisation_access_assignments','activity_entitlements','activity_locations','facilities','locations','contacts','organisation_activities','organisation_audit_events','setup_operations'] as $table){$q('DELETE FROM '.$table.' WHERE organisation_id=?',[$org]);}$q('DELETE FROM organisations WHERE id=?',[$org]);}
        foreach($this->actors as $a){$q('DELETE l FROM provider_category_links l JOIN record_providers p ON p.id=l.provider_id WHERE p.person_id=?',[$a['person_id']]);foreach(['core_record_events','record_providers','provider_categories'] as $table){$q('DELETE FROM '.$table.' WHERE person_id=?',[$a['person_id']]);}foreach(self::$pdo->query('SELECT identity_id FROM personal_horses WHERE person_id='.(int)$a['person_id'])->fetchAll(PDO::FETCH_COLUMN) as $id){$identities[]=$id;}foreach(['horse_shares','horse_events','personal_horses','personal_horse_locations'] as $table){$q('DELETE FROM '.$table.' WHERE person_id=?',[$a['person_id']]);}$q('DELETE FROM horse_operations WHERE actor_id=?',[$a['account_id']]);foreach(['identity_audit_events','account_challenges','authentication_sessions'] as $table){$q('DELETE FROM '.$table.' WHERE account_id=?',[$a['account_id']]);}$q('DELETE FROM accounts WHERE id=?',[$a['account_id']]);$q('DELETE FROM persons WHERE id=?',[$a['person_id']]);}
        foreach(array_unique($identities) as $id){$q('UPDATE horse_identities SET canonical_id=NULL WHERE id=?',[$id]);}foreach(array_unique($identities) as $id){$q('DELETE FROM horse_identities WHERE id=?',[$id]);}
        self::$pdo->exec("DELETE FROM registration_requests WHERE email_key LIKE 'm5-care-%@m5-fixture.example'");foreach(self::$pdo->query('SELECT bucket_key FROM authentication_rate_buckets')->fetchAll(PDO::FETCH_COLUMN) as $key){if(!in_array($key,$this->buckets,true)){$q('DELETE FROM authentication_rate_buckets WHERE bucket_key=?',[$key]);}}
    }
}
