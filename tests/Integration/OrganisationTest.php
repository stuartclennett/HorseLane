<?php
declare(strict_types=1);

namespace HorseLane\Tests\Integration;

use DomainException;
use HorseLane\Database\{Migration,Migrator};
use HorseLane\Identity\{IdentityService,SyntheticDelivery};
use HorseLane\Organisations\OrganisationService;
use HorseLane\Tests\Support\DatabaseTestCase;
use PDOException;

final class OrganisationTest extends DatabaseTestCase
{
    private IdentityService $identity;
    private OrganisationService $organisations;
    private SyntheticDelivery $delivery;
    private int $now=2000000000;
    private int $auditStart;
    private array $buckets;
    private const string PASSWORD='Fictional organisation password 2033.';

    public static function setUpBeforeClass(): void
    { parent::setUpBeforeClass();(new Migrator(self::$pdo))->run(Migration::catalogue(dirname(__DIR__,2).'/database/migrations')); }

    protected function setUp(): void
    {
        $this->auditStart=(int)self::$pdo->query('SELECT COALESCE(MAX(id),0) FROM identity_audit_events')->fetchColumn();
        $this->buckets=self::$pdo->query('SELECT bucket_key FROM authentication_rate_buckets')->fetchAll(\PDO::FETCH_COLUMN);
        $this->delivery=new class implements SyntheticDelivery {
            public array $messages=[];
            public function send(string $purpose,#[\SensitiveParameter]string $email,#[\SensitiveParameter]string $code): void {$this->messages[]=compact('purpose','email','code');}
        };
        $this->identity=new IdentityService(self::$pdo,$this->delivery,random_bytes(32),fn():int=>$this->now);
        $this->organisations=new OrganisationService(self::$pdo,$this->identity,$this->delivery,fn():int=>$this->now);
    }

    protected function tearDown(): void
    {
        if(self::$pdo->inTransaction()){self::$pdo->rollBack();}
        $accounts=self::$pdo->query("SELECT id,person_id FROM accounts WHERE login_email_key LIKE 'm2-org-%@m2-fixture.example'")->fetchAll();
        foreach($accounts as $account){
            $q=self::$pdo->prepare('SELECT id FROM organisations WHERE created_by=?');$q->execute([$account['id']]);
            foreach($q->fetchAll(\PDO::FETCH_COLUMN) as $org){
                self::$pdo->prepare('UPDATE contacts SET active_link_id=NULL WHERE organisation_id=?')->execute([$org]);
                foreach(['organisation_audit_events','setup_operations','invitations','contact_links','contacts','assignment_capabilities','organisation_access_assignments','activity_entitlements','activity_locations','facilities','locations','organisation_activities'] as $table){self::$pdo->prepare('DELETE FROM '.$table.' WHERE organisation_id=?')->execute([$org]);}
                self::$pdo->prepare('DELETE FROM organisations WHERE id=?')->execute([$org]);
            }
        }
        self::$pdo->prepare('DELETE FROM identity_audit_events WHERE id>?')->execute([$this->auditStart]);
        foreach($accounts as $account){foreach(['authentication_sessions','account_challenges'] as $table){self::$pdo->prepare('DELETE FROM '.$table.' WHERE account_id=?')->execute([$account['id']]);}self::$pdo->prepare('DELETE FROM accounts WHERE id=?')->execute([$account['id']]);self::$pdo->prepare('DELETE FROM persons WHERE id=?')->execute([$account['person_id']]);}
        self::$pdo->exec("DELETE FROM registration_requests WHERE email_key LIKE 'm2-org-%@m2-fixture.example'");
        foreach(self::$pdo->query('SELECT bucket_key FROM authentication_rate_buckets')->fetchAll(\PDO::FETCH_COLUMN) as $key){if(!in_array($key,$this->buckets,true)){self::$pdo->prepare('DELETE FROM authentication_rate_buckets WHERE bucket_key=?')->execute([$key]);}}
    }

    private function actor(): array
    {
        $email='m2-org-'.bin2hex(random_bytes(6)).'@m2-fixture.example';
        $flow=$this->identity->requestRegistration($email,self::PASSWORD,'Fictional actor',true,'127.0.0.1');$message=$this->delivery->messages[array_key_last($this->delivery->messages)];
        self::assertTrue($this->identity->verifyRegistration($email,$message['code'],$flow,'127.0.0.1'));
        $app=$this->identity->authenticate($email,self::PASSWORD,'app','127.0.0.1');$my=$this->identity->authenticate($email,self::PASSWORD,'my','127.0.0.1');
        return ['app'=>$app,'my'=>$my,'email'=>$email,'id'=>$this->identity->accountForSession($app,'app')['account_id']];
    }
    private function operation(): string {return bin2hex(random_bytes(16));}
    private function denied(callable $operation): void {try{$operation();self::fail('Unauthorised operation succeeded.');}catch(DomainException){self::assertTrue(true);}}

    public function testInvitationPreviewRegrantAndNamedFacilitiesKeepCanonicalIdentityAndScope(): void
    {
        $owner=$this->actor();$staff=$this->actor();$other=$this->actor();$org=$this->organisations->create($owner['app'],'M2 fixture UAT','Europe/London','livery',$this->operation());
        $site=$this->organisations->addLocation($owner['app'],$org,'M2 fixture north','Europe/London',$this->operation());$south=$this->organisations->addLocation($owner['app'],$org,'M2 fixture south','Europe/London',$this->operation());
        $facility=$this->organisations->facilities($owner['app'],$org,$site,'outdoor_school',1,$this->operation())[0];$restricted=$this->organisations->facilities($owner['app'],$org,$south,'outdoor_school',1,$this->operation())[0];
        $contact=$this->organisations->contact($owner['app'],$org,'M2 fixture staff',null,true,$this->operation());
        $this->organisations->invite($owner['app'],$org,$contact,$staff['email'],'location_manager',$site);$code=$this->delivery->messages[array_key_last($this->delivery->messages)]['code'];
        self::assertNull($this->organisations->invitationOffer($other['my'],'my',$code));$offer=$this->organisations->invitationOffer($staff['my'],'my',$code);self::assertSame('M2 fixture north',$offer['location']);self::assertSame('location_manager',$offer['role_code']);self::assertArrayNotHasKey('code_hash',$offer);
        self::assertTrue($this->organisations->consent($staff['my'],'my',$code,true,true));$this->organisations->confirm($owner['app'],$org,(int)$offer['id']);
        $view=$this->organisations->view($owner['app'],$org);$assignment=null;foreach($view['staff'] as $grant){if((int)$grant['account_id']===$staff['id']){$assignment=(int)$grant['id'];}}
        $this->organisations->renameFacility($staff['app'],$org,$facility,'M2 fixture named school',1);$this->denied(fn()=>$this->organisations->renameFacility($staff['app'],$org,$facility,'Stale name',1));$this->denied(fn()=>$this->organisations->renameFacility($staff['app'],$org,$restricted,'Forbidden',1));
        $this->organisations->revoke($owner['app'],$org,$assignment);$this->denied(fn()=>$this->organisations->renameFacility($staff['app'],$org,$facility,'Revoked',2));
        $this->denied(fn()=>$this->organisations->invite($owner['app'],$org,$contact,$other['email'],'reader',null));
        $this->organisations->invite($owner['app'],$org,$contact,$staff['email'],'location_manager',$site);$code=$this->delivery->messages[array_key_last($this->delivery->messages)]['code'];$offer=$this->organisations->invitationOffer($staff['my'],'my',$code);
        self::assertTrue($this->organisations->consent($staff['my'],'my',$code,true,true));$this->organisations->confirm($owner['app'],$org,(int)$offer['id']);$this->organisations->renameFacility($staff['app'],$org,$facility,'M2 fixture restored access',2);
        self::assertCount(1,$this->organisations->personalLinks($staff['my']));$q=self::$pdo->prepare('SELECT COUNT(*) FROM contact_links WHERE organisation_id=? AND contact_id=?');$q->execute([$org,$contact]);self::assertSame(1,(int)$q->fetchColumn());
        self::assertNull($this->organisations->invitationOffer($staff['my'],'my',$code));$view=$this->organisations->view($owner['app'],$org);self::assertSame('Fictional actor',$view['staff'][0]['display_name']);
    }

    private function race(array $commands): array
    {
        $workers=[];$results=[];
        try{
            foreach($commands as $command){
                $pipes=[];$process=proc_open([PHP_BINARY,'-d','xdebug.mode=off','-d','xdebug.log=',dirname(__DIR__).'/Support/organisation-worker.php'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,dirname(__DIR__,2));
                self::assertIsResource($process);$workers[]=compact('process','pipes');stream_set_timeout($pipes[1],20);
                fwrite($pipes[0],json_encode([...$command,'now'=>$this->now],JSON_THROW_ON_ERROR)."\n");fflush($pipes[0]);
            }
            foreach($workers as $worker){self::assertSame("READY\n",fgets($worker['pipes'][1]));}
            foreach($workers as $worker){fwrite($worker['pipes'][0],"GO\n");fflush($worker['pipes'][0]);}
            foreach($workers as $worker){$line=fgets($worker['pipes'][1]);if($line===false){self::fail('Worker returned no result: '.stream_get_contents($worker['pipes'][2]));}$row=json_decode($line,true,16,JSON_THROW_ON_ERROR);self::assertIsBool($row['accepted']);$results[]=$row;}
            return $results;
        }finally{foreach($workers as $worker){foreach($worker['pipes'] as $pipe){if(is_resource($pipe)){fclose($pipe);}}if(proc_get_status($worker['process'])['running']){proc_terminate($worker['process']);}proc_close($worker['process']);}}
    }

    public function testConcurrentSetupAndClaimAreSingleEffectAndLastOwnerCannotBeRemoved(): void
    {
        $owner=$this->actor();$recipient=$this->actor();$org=$this->organisations->create($owner['app'],'M2 fixture races','Europe/London','livery',$this->operation());
        $site=$this->organisations->addLocation($owner['app'],$org,'M2 fixture site','Europe/London',$this->operation());
        $command=['action'=>'facilities','reference'=>$owner['app'],'org'=>$org,'location'=>$site,'operation'=>$this->operation()];
        $results=$this->race([$command,$command]);self::assertTrue($results[0]['accepted']);self::assertSame($results[0],$results[1]);self::assertCount(2,$this->organisations->view($owner['app'],$org)['facilities']);
        $contact=$this->organisations->contact($owner['app'],$org,'M2 fixture recipient',null,true,$this->operation());
        $this->organisations->invite($owner['app'],$org,$contact,$recipient['email'],'reader',null);$code=$this->delivery->messages[array_key_last($this->delivery->messages)]['code'];
        self::assertTrue($this->organisations->consent($recipient['my'],'my',$code,true,true));$invitation=(int)$this->organisations->view($owner['app'],$org)['invitations'][0]['id'];
        $command=['action'=>'confirm','reference'=>$owner['app'],'org'=>$org,'invitation'=>$invitation];$accepted=array_column($this->race([$command,$command]),'accepted');sort($accepted);self::assertSame([false,true],$accepted);
        self::assertCount(1,$this->organisations->personalLinks($recipient['my']));$ownerGrant=null;foreach($this->organisations->view($owner['app'],$org)['staff'] as $grant){if($grant['role_code']==='owner'){$ownerGrant=(int)$grant['id'];}}
        $command=['action'=>'revoke','reference'=>$owner['app'],'org'=>$org,'assignment'=>$ownerGrant];self::assertSame([false,false],array_column($this->race([$command,$command]),'accepted'));
        $this->denied(fn()=>$this->organisations->leaveStaffAccess($owner['app'],'app',$org));
    }

    public function testExpiredReissuedAndMinorInvitationsFailWithoutPartialLinks(): void
    {
        $owner=$this->actor();$recipient=$this->actor();$org=$this->organisations->create($owner['app'],'M2 fixture invitations','Europe/London','club',$this->operation());
        $minor=$this->organisations->contact($owner['app'],$org,'M2 fixture minor',null,false,$this->operation());
        $this->denied(fn()=>$this->organisations->invite($owner['app'],$org,$minor,$recipient['email'],null,null));
        $this->now+=3601;$owner['app']=$this->identity->authenticate($owner['email'],self::PASSWORD,'app','127.0.0.1');$recipient['my']=$this->identity->authenticate($recipient['email'],self::PASSWORD,'my','127.0.0.1');
        $contact=$this->organisations->contact($owner['app'],$org,'M2 fixture adult',null,true,$this->operation());
        $this->organisations->invite($owner['app'],$org,$contact,$recipient['email'],null,null);$old=$this->delivery->messages[array_key_last($this->delivery->messages)]['code'];
        $this->organisations->invite($owner['app'],$org,$contact,$recipient['email'],null,null);$new=$this->delivery->messages[array_key_last($this->delivery->messages)]['code'];
        self::assertFalse($this->organisations->consent($recipient['my'],'my',$old,true,false));
        self::$pdo->prepare('UPDATE invitations SET expires_at=? WHERE organisation_id=?')->execute([gmdate('Y-m-d H:i:s',$this->now),$org]);
        self::assertFalse($this->organisations->consent($recipient['my'],'my',$new,true,false));self::assertCount(0,$this->organisations->personalLinks($recipient['my']));
        try{$this->organisations->invite($owner['app'],$org,$contact,$recipient['email'],'owner',null);self::fail('Owner grant accepted.');}catch(\InvalidArgumentException){self::assertTrue(true);}
    }

    public function testIssuerAuthorityIsRecheckedAndRevocationSerializesWithExistingWriter(): void
    {
        $owner=$this->actor();$staff=$this->actor();$org=$this->organisations->create($owner['app'],'M2 fixture revoke','Europe/London','livery',$this->operation());
        $site=$this->organisations->addLocation($owner['app'],$org,'M2 fixture site','Europe/London',$this->operation());
        $contact=$this->organisations->contact($owner['app'],$org,'M2 fixture staff',null,true,$this->operation());
        $this->organisations->invite($owner['app'],$org,$contact,$staff['email'],'location_manager',$site);$code=$this->delivery->messages[array_key_last($this->delivery->messages)]['code'];
        self::assertTrue($this->organisations->consent($staff['my'],'my',$code,true,true));$view=$this->organisations->view($owner['app'],$org);$invitation=(int)$view['invitations'][0]['id'];$ownerGrant=(int)$view['staff'][0]['id'];
        self::$pdo->prepare("DELETE FROM assignment_capabilities WHERE organisation_id=? AND assignment_id=? AND capability='staff.invite'")->execute([$org,$ownerGrant]);
        $this->denied(fn()=>$this->organisations->confirm($owner['app'],$org,$invitation));self::assertCount(0,$this->organisations->personalLinks($staff['my']));
        self::$pdo->prepare("INSERT INTO assignment_capabilities VALUES (?,?,'staff.invite')")->execute([$org,$ownerGrant]);$this->organisations->confirm($owner['app'],$org,$invitation);
        $assignment=null;foreach($this->organisations->view($owner['app'],$org)['staff'] as $grant){if((int)$grant['account_id']===$staff['id']){$assignment=(int)$grant['id'];}}
        $results=$this->race([['action'=>'revoke','reference'=>$owner['app'],'org'=>$org,'assignment'=>$assignment],['action'=>'rename','reference'=>$staff['app'],'org'=>$org,'location'=>$site]]);
        self::assertTrue($results[0]['accepted']);$this->denied(fn()=>$this->organisations->renameLocation($staff['app'],$org,$site,'M2 forbidden post-revoke',1));
        // A writer that linearizes first may finish; none can finish after committed revocation.
        self::assertCount(1,$this->organisations->personalLinks($staff['my']));
    }

    public function testPremisesFreeClubDuplicateActivityAndRetrySafeLocationFacilities(): void
    {
        $owner=$this->actor();$key=$this->operation();$org=$this->organisations->create($owner['app'],'M2 fixture club','Europe/London','club',$key);
        self::assertSame($org,$this->organisations->create($owner['app'],'M2 fixture club','Europe/London','club',$key));
        self::assertCount(0,$this->organisations->view($owner['app'],$org)['locations']);
        $this->denied(fn()=>$this->organisations->create($owner['app'],'Different payload','Europe/London','club',$key));
        $activity=$this->organisations->addActivity($owner['app'],$org,'club','Second club activity',$this->operation());
        $location=$this->organisations->addLocation($owner['app'],$org,'M2 fixture first','Europe/London',$this->operation());
        $setup=$this->operation();$facilities=$this->organisations->facilities($owner['app'],$org,$location,'outdoor_school',2,$setup);
        self::assertSame($facilities,$this->organisations->facilities($owner['app'],$org,$location,'outdoor_school',2,$setup));
        $this->denied(fn()=>$this->organisations->facilities($owner['app'],$org,$location,'outdoor_school',3,$setup));
        $this->organisations->addLocation($owner['app'],$org,'M2 fixture second','Europe/London',$this->operation());
        $view=$this->organisations->view($owner['app'],$org);self::assertCount(2,$view['activities']);self::assertCount(2,$view['locations']);self::assertCount(2,$view['facilities']);
        $this->organisations->associate($owner['app'],$org,(int)$view['activities'][0]['id'],$location);$this->organisations->associate($owner['app'],$org,$activity,$location);
        self::assertCount(2,$this->organisations->view($owner['app'],$org)['facilities']);
        self::assertSame(0,(int)self::$pdo->query('SELECT COUNT(*) FROM activity_entitlements')->fetchColumn());
    }

    public function testTwoPartyLinkAndScopedStaffRevocationPreservePersonalProjection(): void
    {
        $owner=$this->actor();$staff=$this->actor();$other=$this->actor();
        $a=$this->organisations->create($owner['app'],'M2 fixture A','Europe/London','livery',$this->operation());
        $b=$this->organisations->create($other['app'],'M2 fixture B','Europe/London','venue',$this->operation());
        $one=$this->organisations->addLocation($owner['app'],$a,'M2 fixture one','Europe/London',$this->operation());
        $two=$this->organisations->addLocation($owner['app'],$a,'M2 fixture two','Europe/London',$this->operation());
        $contact=$this->organisations->contact($owner['app'],$a,'Fictional staff/customer','household@m2-fixture.example',true,$this->operation());
        $this->organisations->contact($owner['app'],$a,'Other fictional contact','household@m2-fixture.example',true,$this->operation());
        $this->organisations->invite($owner['app'],$a,$contact,$staff['email'],'location_manager',$one);$code=$this->delivery->messages[array_key_last($this->delivery->messages)]['code'];
        self::assertFalse($this->organisations->consent($other['my'],'my',$code,true,true));
        self::assertTrue($this->organisations->consent($staff['my'],'my',$code,true,true));
        self::assertCount(0,$this->organisations->personalLinks($staff['my']));
        $invitation=(int)$this->organisations->view($owner['app'],$a)['invitations'][0]['id'];
        $this->organisations->confirm($owner['app'],$a,$invitation);
        self::assertCount(1,$this->organisations->personalLinks($staff['my']));
        $ownOrg=$this->organisations->create($staff['app'],'M2 fixture same-person owned club','Europe/London','club',$this->operation());
        self::assertCount(2,$this->organisations->organisations($staff['app']));self::assertGreaterThan(0,$ownOrg);
        $view=$this->organisations->view($staff['app'],$a);self::assertCount(1,$view['locations']);self::assertCount(0,$view['contacts']);
        $this->organisations->renameLocation($staff['app'],$a,$one,'M2 fixture updated',1);
        $this->denied(fn()=>$this->organisations->renameLocation($staff['app'],$a,$two,'Forbidden',1));
        $this->denied(fn()=>$this->organisations->view($staff['app'],$b));
        self::assertFalse($this->organisations->consent($staff['my'],'my',$code,true,true));
        $this->denied(fn()=>$this->organisations->confirm($owner['app'],$a,$invitation));
        $assignments=$this->organisations->view($owner['app'],$a)['staff'];$id=null;
        foreach($assignments as $assignment){if((int)$assignment['account_id']===$staff['id']){$id=(int)$assignment['id'];}}
        self::assertIsInt($id);$this->organisations->revoke($owner['app'],$a,$id);
        $this->denied(fn()=>$this->organisations->renameLocation($staff['app'],$a,$one,'Revoked',2));
        self::assertCount(1,$this->organisations->personalLinks($staff['my']));
        $this->denied(fn()=>$this->organisations->revoke($owner['app'],$a,(int)$assignments[0]['id']));
    }

    public function testEntitlementAndPermissionBothRequiredAndCrossTenantFkRejected(): void
    {
        $owner=$this->actor();$outsider=$this->actor();
        $a=$this->organisations->create($owner['app'],'M2 fixture entitlement A','Europe/London','livery',$this->operation());
        $b=$this->organisations->create($outsider['app'],'M2 fixture entitlement B','Europe/London','venue',$this->operation());
        $activity=(int)$this->organisations->view($owner['app'],$a)['activities'][0]['id'];
        $this->denied(fn()=>$this->organisations->enableActivity($owner['app'],$a,$activity));
        self::$pdo->prepare("INSERT INTO activity_entitlements(organisation_id,activity_id,feature,source,starts_at,ends_at) VALUES (?,?,'activity.enable','synthetic',?,?)")->execute([$a,$activity,gmdate('Y-m-d H:i:s',$this->now-1),gmdate('Y-m-d H:i:s',$this->now+60)]);
        $this->denied(fn()=>$this->organisations->enableActivity($outsider['app'],$a,$activity));
        $this->organisations->enableActivity($owner['app'],$a,$activity);$this->now+=60;
        $this->denied(fn()=>$this->organisations->enableActivity($owner['app'],$a,$activity));
        self::assertCount(1,$this->organisations->view($owner['app'],$a)['activities']);
        self::$pdo->prepare('UPDATE activity_entitlements SET ends_at=NULL,revoked_at=? WHERE organisation_id=?')->execute([gmdate('Y-m-d H:i:s',$this->now),$a]);
        $this->denied(fn()=>$this->organisations->enableActivity($owner['app'],$a,$activity));
        $location=$this->organisations->addLocation($outsider['app'],$b,'M2 fixture B site','Europe/London',$this->operation());
        try{self::$pdo->prepare('INSERT INTO activity_locations VALUES (?,?,?)')->execute([$a,$activity,$location]);self::fail('Cross-tenant FK accepted.');}catch(PDOException $e){self::assertSame(1452,(int)$e->errorInfo[1]);}
    }

    public function testAssignmentExpiryAndRoleLabelAloneCannotAuthorize(): void
    {
        $owner=$this->actor();$staff=$this->actor();$org=$this->organisations->create($owner['app'],'M2 fixture expiry','Europe/London','club',$this->operation());
        $contact=$this->organisations->contact($owner['app'],$org,'M2 fixture reader',null,true,$this->operation());$this->organisations->invite($owner['app'],$org,$contact,$staff['email'],'reader',null);
        $code=$this->delivery->messages[array_key_last($this->delivery->messages)]['code'];self::assertTrue($this->organisations->consent($staff['my'],'my',$code,true,true));$invitation=(int)$this->organisations->view($owner['app'],$org)['invitations'][0]['id'];$this->organisations->confirm($owner['app'],$org,$invitation);
        $q=self::$pdo->prepare('SELECT id FROM organisation_access_assignments WHERE organisation_id=? AND account_id=?');$q->execute([$org,$staff['id']]);$grant=(int)$q->fetchColumn();
        self::$pdo->prepare('DELETE FROM assignment_capabilities WHERE organisation_id=? AND assignment_id=?')->execute([$org,$grant]);
        $this->denied(fn()=>$this->organisations->view($staff['app'],$org));self::assertCount(0,$this->organisations->organisations($staff['app']));$this->denied(fn()=>$this->organisations->addLocation($staff['app'],$org,'Forbidden','Europe/London',$this->operation()));
        self::$pdo->prepare('UPDATE organisation_access_assignments SET ends_at=? WHERE organisation_id=? AND id=?')->execute([gmdate('Y-m-d H:i:s',$this->now+1),$org,$grant]);$this->now++;
        $this->denied(fn()=>$this->organisations->view($staff['app'],$org));self::assertCount(1,$this->organisations->personalLinks($staff['my']));
    }
}
