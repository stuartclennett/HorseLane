<?php
declare(strict_types=1);

namespace HorseLane\Organisations;

use Closure;
use DomainException;
use HorseLane\Identity\{IdentityService, LoginEmail, SyntheticDelivery};
use InvalidArgumentException;
use PDO;

/** Explicit tenant/resource commands; authenticated account/session locks span writes. */
final readonly class OrganisationService
{
    private Closure $clock;
    public function __construct(private PDO $pdo, private IdentityService $identity, private SyntheticDelivery $delivery, ?Closure $clock = null, private ?int $developmentOrganisationLimit = 25)
    { $this->clock = $clock ?? static fn(): int => time(); }

    public function create(string $reference, string $name, string $timezone, string $type, string $operation): int
    {
        $name = $this->name($name); $this->zone($timezone); $this->type($type); $this->key($operation);
        return $this->identity->asActor($reference, 'app', function ($actor) use ($name, $timezone, $type, $operation): int {
            $digest = $this->digest([$name, $timezone, $type]);
            $query = $this->pdo->prepare('SELECT id,creation_digest FROM organisations WHERE created_by=? AND creation_key=? FOR UPDATE');
            $query->execute([$actor['account_id'], $operation]); $old = $query->fetch();
            if ($old) { $this->requireCapability((int) $old['id'], $actor['account_id'], 'organisation.manage'); if (!hash_equals($old['creation_digest'], $digest)) { throw new DomainException('Operation already used with different data.'); } return (int) $old['id']; }
            $allowance=$this->allowanceFor($actor['account_id']);
            if(!$allowance['can_create']){throw new DomainException('Organisation creation allowance reached. Existing employment or membership does not consume this allowance.');}
            $this->pdo->prepare('INSERT INTO organisations(public_id,name,timezone,created_by,creation_key,creation_digest,created_at) VALUES (?,?,?,?,?,?,?)')
                ->execute([bin2hex(random_bytes(16)), $name, $timezone, $actor['account_id'], $operation, $digest, $this->date()]);
            $id = (int) $this->pdo->lastInsertId();
            $this->grant($id, $actor['account_id'], 'owner', null, $actor['account_id']);
            $this->pdo->prepare('INSERT INTO organisation_activities(organisation_id,type,name) VALUES (?,?,?)')->execute([$id, $type, ucfirst($type)]);
            $this->audit($id, $actor['account_id'], 'organisation.create', $id);
            return $id;
        });
    }

    public function organisations(string $reference, string $surface = 'app'): array
    {
        return $this->identity->asActor($reference, $surface, function ($actor): array {
            $q = $this->pdo->prepare("SELECT DISTINCT o.id,o.name,o.state,(SELECT GROUP_CONCAT(DISTINCT a.type ORDER BY a.type SEPARATOR ', ') FROM organisation_activities a WHERE a.organisation_id=o.id AND a.state<>'archived') AS activity_types FROM organisations o JOIN organisation_access_assignments g ON g.organisation_id=o.id JOIN assignment_capabilities c ON c.organisation_id=g.organisation_id AND c.assignment_id=g.id WHERE g.account_id=? AND c.capability IN ('organisation.read','location.read','facility.read') AND g.revoked_at IS NULL AND g.starts_at<=? AND (g.ends_at IS NULL OR g.ends_at>?) ORDER BY o.id FOR UPDATE");
            $q->execute([$actor['account_id'], $this->date(), $this->date()]); return $q->fetchAll();
        });
    }

    private function allowanceFor(int $account):array
    {
        $q=$this->pdo->prepare('SELECT organisation_limit FROM account_creation_entitlements WHERE account_id=? FOR UPDATE');$q->execute([$account]);$limit=$q->fetchColumn();$limit=$limit===false?$this->developmentOrganisationLimit:(int)$limit;
        // Current read: the session lookup may have established an older RR snapshot
        // before this request waited for the account lock held by another creator.
        $q=$this->pdo->prepare('SELECT id FROM organisations WHERE created_by=? FOR UPDATE');$q->execute([$account]);$used=count($q->fetchAll());
        return ['limit'=>$limit,'used'=>$used,'can_create'=>$limit!==null&&$used<$limit];
    }

    public function creationAllowance(string $reference):array
    {return $this->identity->asActor($reference,'app',fn($actor)=>$this->allowanceFor($actor['account_id']));}

    /** A saved ID is a preference only; current capability grants remain authoritative. */
    public function landing(string $reference):?int
    {
        $accessible=$this->organisations($reference);
        return $this->identity->asActor($reference,'app',function($actor)use($accessible){$q=$this->pdo->prepare('SELECT last_organisation_id FROM account_workspace_preferences WHERE account_id=?');$q->execute([$actor['account_id']]);$last=(int)$q->fetchColumn();foreach($accessible as $org){if((int)$org['id']===$last){return $last;}}return count($accessible)===1?(int)$accessible[0]['id']:null;});
    }

    public function workspace(string $reference,int $org,bool $remember=true):array
    {
        $tenant=$this->view($reference,$org);$accessible=$this->organisations($reference);
        return $this->identity->asActor($reference,'app',function($actor)use($tenant,$accessible,$org,$remember){
            $q=$this->pdo->prepare("SELECT g.id FROM organisation_access_assignments g JOIN assignment_capabilities c ON c.organisation_id=g.organisation_id AND c.assignment_id=g.id WHERE g.organisation_id=? AND g.account_id=? AND c.capability IN ('organisation.read','location.read','facility.read') AND g.revoked_at IS NULL AND g.starts_at<=? AND (g.ends_at IS NULL OR g.ends_at>?) LIMIT 1 FOR UPDATE");$q->execute([$org,$actor['account_id'],$this->date(),$this->date()]);if(!$q->fetchColumn()){throw new DomainException('You do not have access to this page.');}$caps=[];
            foreach(['organisation.manage','activity.read','activity.manage','location.read','location.manage','facility.read','facility.manage','contact.read','contact.manage','staff.read','horse.read','horse.manage'] as $cap){$caps[$cap]=$this->allowed($org,$actor['account_id'],$cap);}
            $sites=[];foreach($tenant['locations'] as $site){foreach(['location.read','location.manage','facility.read','facility.manage','horse.read','horse.manage'] as $cap){if($this->allowed($org,$actor['account_id'],$cap,(int)$site['id'])){$sites[$cap][]=(int)$site['id'];}}}
            $q=$this->pdo->prepare("SELECT id,type,name,state FROM organisation_activities WHERE organisation_id=? AND state<>'archived' ORDER BY id");$q->execute([$org]);$activities=$q->fetchAll();
            if($remember){$this->pdo->prepare('INSERT INTO account_workspace_preferences(account_id,last_organisation_id) VALUES (?,?) ON DUPLICATE KEY UPDATE last_organisation_id=VALUES(last_organisation_id)')->execute([$actor['account_id'],$org]);}
            $q=$this->pdo->prepare('SELECT id FROM teaching_instructors WHERE organisation_id=? AND account_id=? AND active=1');$q->execute([$org,$actor['account_id']]);$teaching=(bool)$q->fetchColumn();
            $q=$this->pdo->prepare('SELECT id FROM club_teams WHERE organisation_id=? AND manager_account_id=? AND active=1 AND starts_on<=? AND (ends_on IS NULL OR ends_on>=?)');$q->execute([$org,$actor['account_id'],substr($this->date(),0,10),substr($this->date(),0,10)]);$teams=(bool)$q->fetchColumn();
            return ['organisation'=>$tenant['organisation'],'activities'=>$activities,'types'=>array_values(array_unique(array_column($activities,'type'))),'capabilities'=>$caps,'sites'=>$sites,'locations'=>$tenant['locations'],'facilities'=>$tenant['facilities'],'switch'=>count($accessible)>1,'teaching'=>$teaching,'teams'=>$teams];
        });
    }

    public function view(string $reference, int $org): array
    {
        return $this->identity->asActor($reference, 'app', function ($actor) use ($org): array {
            $row = $this->lockOrganisation($org);
            $grants = $this->pdo->prepare("SELECT g.id FROM organisation_access_assignments g JOIN assignment_capabilities c ON c.organisation_id=g.organisation_id AND c.assignment_id=g.id WHERE g.organisation_id=? AND g.account_id=? AND c.capability IN ('organisation.read','location.read','facility.read') AND g.revoked_at IS NULL AND g.starts_at<=? AND (g.ends_at IS NULL OR g.ends_at>?) FOR UPDATE");
            $grants->execute([$org, $actor['account_id'], $this->date(), $this->date()]);
            if (!$grants->fetch()) { throw new DomainException('You do not have access to this page.'); }
            $out = ['organisation' => ['id'=>$org,'name'=>$row['name'],'timezone'=>$row['timezone'],'state'=>$row['state']], 'locations'=>[], 'facilities'=>[], 'activities'=>[], 'contacts'=>[], 'invitations'=>[], 'staff'=>[]];
            foreach ($this->rows('locations', $org) as $location) {
                if ($this->allowed($org, $actor['account_id'], 'location.read', (int) $location['id'])) {
                    $location['can_manage']=$this->allowed($org,$actor['account_id'],'location.manage',(int)$location['id']);
                    $location['can_manage_facilities']=$this->allowed($org,$actor['account_id'],'facility.manage',(int)$location['id']);
                    $out['locations'][] = $location;
                }
            }
            foreach ($this->rows('facilities', $org) as $facility) {
                if ($this->allowed($org, $actor['account_id'], 'facility.read', (int) $facility['location_id'])) {
                    $facility['can_manage']=$this->allowed($org,$actor['account_id'],'facility.manage',(int)$facility['location_id']);
                    $out['facilities'][] = $facility;
                }
            }
            foreach (['activity.read'=>'activities','contact.read'=>'contacts','staff.read'=>'staff','contact_link.approve'=>'invitations'] as $cap=>$key) {
                if ($this->allowed($org, $actor['account_id'], $cap)) { $out[$key] = $this->rows(['activities'=>'organisation_activities','contacts'=>'contacts','staff'=>'organisation_access_assignments','invitations'=>'invitations'][$key], $org); }
            }
            foreach($out['contacts'] as &$contact){$contact=\HorseLane\Records\CurrentContacts::project($this->pdo,$contact,false,null,$this->date());}unset($contact);
            $out['can_manage'] = $this->allowed($org, $actor['account_id'], 'organisation.manage');
            foreach($out['staff'] as &$staff){$q=$this->pdo->prepare('SELECT p.display_name FROM accounts a JOIN persons p ON p.id=a.person_id WHERE a.id=?');$q->execute([$staff['account_id']]);$staff['display_name']=$q->fetchColumn();}unset($staff);
            foreach($out['invitations'] as &$invitation){$q=$this->pdo->prepare('SELECT name FROM contacts WHERE organisation_id=? AND id=?');$q->execute([$org,$invitation['contact_id']]);$invitation['contact_name']=$q->fetchColumn();}unset($invitation);
            $out['associations']=[];
            if($this->allowed($org,$actor['account_id'],'activity.read')){$q=$this->pdo->prepare('SELECT a.activity_id,a.location_id FROM activity_locations a WHERE a.organisation_id=?');$q->execute([$org]);$visible=array_column($out['locations'],'id');foreach($q->fetchAll() as $association){if(in_array($association['location_id'],$visible,true)){$out['associations'][]=$association;}}}
            return $out;
        });
    }

    public function addActivity(string $reference, int $org, string $type, string $name, string $operation): int
    {
        $this->type($type); $name = $this->name($name);
        return $this->write($reference, $org, 'activity.manage', null, function ($actor) use ($org, $type, $name, $operation): int {
            return $this->once($org, $actor, $operation, ['activity',$type,$name], function () use ($org,$type,$name): int {
                $this->pdo->prepare('INSERT INTO organisation_activities(organisation_id,type,name) VALUES (?,?,?)')->execute([$org,$type,$name]); return (int) $this->pdo->lastInsertId();
            });
        });
    }

    public function addLocation(string $reference, int $org, string $name, string $timezone, string $operation): int
    {
        $name = $this->name($name); $this->zone($timezone);
        return $this->write($reference,$org,'location.manage',null,function($actor) use($org,$name,$timezone,$operation): int {
            return $this->once($org,$actor,$operation,['location',$name,$timezone],function() use($org,$name,$timezone): int {
                $this->pdo->prepare('INSERT INTO locations(organisation_id,name,timezone) VALUES (?,?,?)')->execute([$org,$name,$timezone]); return (int)$this->pdo->lastInsertId();
            });
        });
    }

    public function renameLocation(string $reference, int $org, int $location, string $name, int $version): void
    {
        $name=$this->name($name);
        $this->write($reference,$org,'location.manage',$location,function($actor) use($org,$location,$name,$version): void {
            $q=$this->pdo->prepare('UPDATE locations SET name=?,version=version+1,profile_revision=profile_revision+1 WHERE organisation_id=? AND id=? AND version=? AND state=\'active\''); $q->execute([$name,$org,$location,$version]);
            if($q->rowCount()!==1){throw new DomainException('Location changed or is unavailable. Reload before retrying.');}
            $this->audit($org,$actor,'location.rename',$location);
        });
    }

    public function facilities(string $reference,int $org,int $location,string $type,int $quantity,string $operation): array
    {
        if($quantity<0||$quantity>50){throw new InvalidArgumentException('Choose between 0 and 50 facilities of this type.');}
        return $this->write($reference,$org,'facility.manage',$location,function($actor) use($org,$location,$type,$quantity,$operation): array {
            $this->resource('locations',$org,$location);
            $q=$this->pdo->prepare('SELECT label FROM facility_types WHERE code=?');$q->execute([$type]);$label=$q->fetchColumn();
            if(!is_string($label)){throw new InvalidArgumentException('Choose an available facility type.');}
            return $this->once($org,$actor,$operation,['facilities',$location,$type,$quantity],function() use($org,$location,$type,$quantity,$label): array {
                $ids=[];for($i=1;$i<=$quantity;$i++){$this->pdo->prepare('INSERT INTO facilities(organisation_id,location_id,type_code,name) VALUES (?,?,?,?)')->execute([$org,$location,$type,$label.' '.$i]);$ids[]=(int)$this->pdo->lastInsertId();}return $ids;
            });
        });
    }

    public function renameFacility(string $reference,int $org,int $facility,string $name,int $version): void
    {
        $name=$this->name($name);
        $this->identity->asActor($reference,'app',function($actor)use($org,$facility,$name,$version):void{
            $this->lockOrganisation($org);$row=$this->resource('facilities',$org,$facility);
            $this->requireCapability($org,$actor['account_id'],'facility.manage',(int)$row['location_id']);
            $q=$this->pdo->prepare("UPDATE facilities SET name=?,version=version+1,profile_revision=profile_revision+1 WHERE organisation_id=? AND id=? AND version=? AND state='active'");$q->execute([$name,$org,$facility,$version]);
            if($q->rowCount()!==1){throw new DomainException('Facility changed or is unavailable. Reload before retrying.');}
            $this->audit($org,$actor['account_id'],'facility.rename',$facility);
        });
    }

    public function associate(string $reference,int $org,int $activity,int $location): void
    {
        $this->write($reference,$org,'activity.manage',null,function($actor) use($org,$activity,$location): void {
            $this->resource('organisation_activities',$org,$activity);$this->resource('locations',$org,$location);
            $this->pdo->prepare('INSERT INTO activity_locations VALUES (?,?,?) ON DUPLICATE KEY UPDATE activity_id=activity_id')->execute([$org,$activity,$location]);
            $this->audit($org,$actor,'activity.location',$activity);
        });
    }

    public function contact(string $reference,int $org,string $name,?string $email,bool $independent,string $operation): int
    {
        $name=$this->name($name);$address=$email===null||$email===''?null:new LoginEmail($email);
        return $this->write($reference,$org,'contact.manage',null,function($actor) use($org,$name,$address,$independent,$operation): int {
            return $this->once($org,$actor,$operation,['contact',$name,$address?->address,$independent],function() use($org,$name,$address,$independent): int {
                $this->pdo->prepare('INSERT INTO contacts(organisation_id,name,email,independent_claim_allowed) VALUES (?,?,?,?)')->execute([$org,$name,$address?->address,(int)$independent]);return (int)$this->pdo->lastInsertId();
            });
        });
    }

    public function invite(string $reference,int $org,int $contact,string $email,?string $role,?int $location,string $source='127.0.0.1'): void
    {
        $address=new LoginEmail($email);
        if(!in_array($role,[null,'reader','location_manager'],true)||(($role==='location_manager')!==($location!==null))){throw new InvalidArgumentException('Choose an allowed staff scope.');}
        if(!$this->identity->reserveSyntheticDelivery($address->key,$source)){throw new DomainException('Please try this invitation later.');}
        $this->write($reference,$org,'staff.invite',null,function($actor) use($org,$contact,$address,$role,$location): void {
            $row=$this->resource('contacts',$org,$contact);
            if(!(bool)$row['independent_claim_allowed']){throw new DomainException('This claim requires review.');}
            if($row['active_link_id']!==null){
                $q=$this->pdo->prepare("SELECT 1 FROM contact_links l JOIN accounts a ON a.person_id=l.person_id WHERE l.organisation_id=? AND l.contact_id=? AND l.id=? AND l.ends_at IS NULL AND a.login_email_key=? AND a.status='active' AND a.verified_at IS NOT NULL");
                $q->execute([$org,$contact,$row['active_link_id'],$address->key]);if(!$q->fetchColumn()){throw new DomainException('This claim requires review.');}
            }
            if($location!==null){$this->resource('locations',$org,$location);}
            $this->pdo->prepare("UPDATE invitations SET state='revoked' WHERE organisation_id=? AND contact_id=? AND state IN ('issued','consented')")->execute([$org,$contact]);
            $code=bin2hex(random_bytes(32));
            $this->pdo->prepare('INSERT INTO invitations(organisation_id,contact_id,issuer_account_id,recipient_email_key,code_hash,role_code,location_id,expires_at,created_at) VALUES (?,?,?,?,?,?,?,?,?)')->execute([$org,$contact,$actor,$address->key,hash('sha256',$code),$role,$location,$this->date(259200),$this->date()]);
            $this->identity->deliver('invitation',$address->address,$code);$this->audit($org,$actor,'invitation.issue',$contact);
        });
    }
    public static function contactRevision(array $row):string{return hash('sha256',json_encode([$row['name'],$row['email'],(int)$row['independent_claim_allowed']],JSON_THROW_ON_ERROR));}
    public function editContact(string $reference,int $org,int $contact,string $name,string $email,bool $independent,string $revision):void{
        $name=$this->name($name);$email=$email===''?null:(new LoginEmail($email))->address;
        $this->write($reference,$org,'contact.manage',null,function($actor)use($org,$contact,$name,$email,$independent,$revision):void{$row=$this->resource('contacts',$org,$contact);if((\HorseLane\Records\CurrentContacts::project($this->pdo,$row,false,null,$this->date())['contact_source']??'')==='live'){throw new DomainException('Current personal contact details are maintained in My profile.');}if(!hash_equals(self::contactRevision($row),$revision)){throw new DomainException('Contact changed; reload before retrying.');}$this->pdo->prepare('UPDATE contacts SET name=?,email=?,independent_claim_allowed=?,profile_revision=profile_revision+1 WHERE organisation_id=? AND id=?')->execute([$name,$email,(int)$independent,$org,$contact]);$this->audit($org,$actor,'contact.edit',$contact);});
    }

    public function consent(string $reference,string $surface,mixed $code,bool $link,bool $grant): bool
    {
        if(!is_string($code)||!preg_match('/\A[0-9a-f]{64}\z/D',$code)){return false;}
        return $this->identity->asActor($reference,$surface,function($actor) use($code,$link,$grant): bool {
            $q=$this->pdo->prepare('SELECT * FROM invitations WHERE code_hash=?');$q->execute([hash('sha256',$code)]);$row=$q->fetch();
            if(!$row){return false;}$org=(int)$row['organisation_id'];$this->lockOrganisation($org);
            $contact=$this->resource('contacts',$org,(int)$row['contact_id']);
            if(!$contact['independent_claim_allowed']){return false;}
            if($contact['active_link_id']!==null){$q=$this->pdo->prepare('SELECT 1 FROM contact_links WHERE organisation_id=? AND contact_id=? AND id=? AND person_id=? AND ends_at IS NULL');$q->execute([$org,$contact['id'],$contact['active_link_id'],$actor['person_id']]);if(!$q->fetchColumn()){return false;}}
            $row=$this->resource('invitations',$org,(int)$row['id']);
            $email=$this->pdo->prepare('SELECT login_email_key FROM accounts WHERE id=?');$email->execute([$actor['account_id']]);
            if($row['state']!=='issued'||$row['expires_at']<=$this->date()||!hash_equals($row['recipient_email_key'],$email->fetchColumn())||!$link||($row['role_code']!==null&&!$grant)){return false;}
            $this->pdo->prepare("UPDATE invitations SET claimant_account_id=?,link_consent=1,grant_consent=?,state='consented' WHERE organisation_id=? AND id=?")->execute([$actor['account_id'],(int)$grant,$org,$row['id']]);
            $this->audit($org,$actor['account_id'],'invitation.consent',(int)$row['id']);return true;
        });
    }

    public function invitationOffer(string $reference,string $surface,mixed $code): ?array
    {
        if(!is_string($code)||!preg_match('/\A[0-9a-f]{64}\z/D',$code)){return null;}
        return $this->identity->asActor($reference,$surface,function($actor)use($code):?array{
            $q=$this->pdo->prepare("SELECT i.id,o.name AS organisation,c.name AS contact,i.role_code,l.name AS location FROM invitations i JOIN organisations o ON o.id=i.organisation_id JOIN contacts c ON c.organisation_id=i.organisation_id AND c.id=i.contact_id JOIN accounts a ON a.id=? LEFT JOIN locations l ON l.organisation_id=i.organisation_id AND l.id=i.location_id LEFT JOIN contact_links cl ON cl.organisation_id=c.organisation_id AND cl.contact_id=c.id AND cl.id=c.active_link_id WHERE i.code_hash=? AND i.recipient_email_key=a.login_email_key AND i.state='issued' AND i.expires_at>? AND c.independent_claim_allowed=1 AND (c.active_link_id IS NULL OR (cl.person_id=a.person_id AND cl.ends_at IS NULL))");
            $q->execute([$actor['account_id'],hash('sha256',$code),$this->date()]);return $q->fetch()?:null;
        });
    }

    public function confirm(string $reference,int $org,int $invitation): void
    {
        $q=$this->pdo->prepare('SELECT issuer_account_id,claimant_account_id FROM invitations WHERE organisation_id=? AND id=?');$q->execute([$org,$invitation]);$ids=$q->fetch();
        $related=$ids?array_values(array_unique(array_map('intval',array_filter($ids)))):[];
        $this->identity->asActor($reference,'app',function($actor) use($org,$invitation): void {
            $this->lockOrganisation($org);$this->requireCapability($org,$actor['account_id'],'contact_link.approve');
            $peek=$this->resource('invitations',$org,$invitation);$contact=$this->resource('contacts',$org,(int)$peek['contact_id']);
            $row=$this->resource('invitations',$org,$invitation);
            if($row['state']!=='consented'||$row['expires_at']<=$this->date()||!$row['link_consent']||!$row['claimant_account_id']||!$contact['independent_claim_allowed']){throw new DomainException('Claim unavailable or requires review.');}
            $this->requireCapability($org,(int)$row['issuer_account_id'],'staff.invite');
            $account=$this->pdo->prepare("SELECT person_id,login_email_key FROM accounts WHERE id=? AND status='active' AND verified_at IS NOT NULL");$account->execute([$row['claimant_account_id']]);$person=$account->fetch();
            if(!$person||!hash_equals($row['recipient_email_key'],$person['login_email_key'])){throw new DomainException('Claim requires review.');}
            if($contact['active_link_id']===null){
                $this->pdo->prepare('INSERT INTO contact_links(organisation_id,contact_id,person_id,consented_by,confirmed_by,starts_at) VALUES (?,?,?,?,?,?)')->execute([$org,$contact['id'],$person['person_id'],$row['claimant_account_id'],$actor['account_id'],$this->date()]);$link=(int)$this->pdo->lastInsertId();
                $this->pdo->prepare('UPDATE contacts SET active_link_id=? WHERE organisation_id=? AND id=?')->execute([$link,$org,$contact['id']]);
            }else{
                $q=$this->pdo->prepare('SELECT 1 FROM contact_links WHERE organisation_id=? AND contact_id=? AND id=? AND person_id=? AND ends_at IS NULL');$q->execute([$org,$contact['id'],$contact['active_link_id'],$person['person_id']]);if(!$q->fetchColumn()){throw new DomainException('Claim requires review.');}
            }
            if($row['role_code']!==null){if(!$row['grant_consent']){throw new DomainException('Staff consent required.');}$this->requireCapability($org,$actor['account_id'],'staff.grant');$this->grant($org,(int)$row['claimant_account_id'],$row['role_code'],$row['location_id']===null?null:(int)$row['location_id'],$actor['account_id']);}
            $this->pdo->prepare("UPDATE invitations SET state='confirmed',confirmed_at=? WHERE organisation_id=? AND id=?")->execute([$this->date(),$org,$invitation]);$this->audit($org,$actor['account_id'],'invitation.confirm.known',$invitation);
        },$related);
    }

    public function revoke(string $reference,int $org,int $assignment): void
    {
        $this->write($reference,$org,'staff.revoke',null,function($actor) use($org,$assignment): void {
            $row=$this->resource('organisation_access_assignments',$org,$assignment);
            if($row['role_code']==='owner'){throw new DomainException('Ownership changes are not available. The last owner must be retained.');}
            $this->pdo->prepare('UPDATE organisation_access_assignments SET revoked_at=? WHERE organisation_id=? AND id=?')->execute([$this->date(),$org,$assignment]);$this->audit($org,$actor,'staff.revoke',$assignment);
        });
    }

    public function enableActivity(string $reference,int $org,int $activity): void
    {
        $this->write($reference,$org,'activity.manage',null,function($actor) use($org,$activity): void {
            $this->resource('organisation_activities',$org,$activity);
            $q=$this->pdo->prepare("SELECT id FROM activity_entitlements WHERE organisation_id=? AND activity_id=? AND feature='activity.enable' AND source='synthetic' AND revoked_at IS NULL AND starts_at<=? AND (ends_at IS NULL OR ends_at>?) FOR UPDATE");$q->execute([$org,$activity,$this->date(),$this->date()]);
            if(!$q->fetch()){throw new DomainException('This activity is not enabled. You can still complete its setup.');}
            $this->pdo->prepare("UPDATE organisation_activities SET state='ready' WHERE organisation_id=? AND id=?")->execute([$org,$activity]);$this->audit($org,$actor,'activity.ready',$activity);
        });
    }

    public function leaveStaffAccess(string $reference,string $surface,int $org): void
    {
        $this->identity->asActor($reference,$surface,function($actor)use($org):void{
            $this->lockOrganisation($org);
            $current=$this->pdo->prepare('SELECT id FROM organisation_access_assignments WHERE organisation_id=? AND account_id=? AND revoked_at IS NULL AND starts_at<=? AND (ends_at IS NULL OR ends_at>?) FOR UPDATE');$current->execute([$org,$actor['account_id'],$this->date(),$this->date()]);
            if(!$current->fetch()){throw new DomainException('No current staff access to end.');}
            $q=$this->pdo->prepare("SELECT id FROM organisation_access_assignments WHERE organisation_id=? AND account_id=? AND role_code='owner' AND revoked_at IS NULL AND (ends_at IS NULL OR ends_at>?) FOR UPDATE");$q->execute([$org,$actor['account_id'],$this->date()]);
            if($q->fetch()){throw new DomainException('Ownership transfer is not available. Retain the last owner.');}
            $this->pdo->prepare('UPDATE organisation_access_assignments SET revoked_at=? WHERE organisation_id=? AND account_id=? AND revoked_at IS NULL')->execute([$this->date(),$org,$actor['account_id']]);
            $this->audit($org,$actor['account_id'],'staff.leave',null);
        });
    }

    public function personalLinks(string $reference,string $surface='my'): array
    {
        return $this->identity->asActor($reference,$surface,function($actor): array {
            $q=$this->pdo->prepare('SELECT o.name AS organisation,c.name AS contact,l.starts_at,l.ends_at FROM contact_links l JOIN contacts c ON c.organisation_id=l.organisation_id AND c.id=l.contact_id JOIN organisations o ON o.id=l.organisation_id WHERE l.person_id=? ORDER BY l.id');$q->execute([$actor['person_id']]);return $q->fetchAll();
        });
    }

    public function inScope(string $reference,int $org,string $cap,?int $location,Closure $operation,array $related=[]): mixed
    {return $this->write($reference,$org,$cap,$location,$operation,$related);}
    public function assertInTransaction(int $org,int $actor,string $cap,int $location):void
    {if(!$this->pdo->inTransaction()){throw new \RuntimeException('A scoped transaction is required.');}$this->requireCapability($org,$actor,$cap,$location);}
    private function write(string $reference,int $org,string $cap,?int $location,Closure $operation,array $related=[]): mixed
    { return $this->identity->asActor($reference,'app',function($actor) use($org,$cap,$location,$operation){$this->lockOrganisation($org);$this->requireCapability($org,$actor['account_id'],$cap,$location);return $operation($actor['account_id']);},$related); }
    private function lockOrganisation(int $org): array { $q=$this->pdo->prepare('SELECT * FROM organisations WHERE id=? FOR UPDATE');$q->execute([$org]);return $q->fetch()?:throw new DomainException('You do not have access to this page.'); }
    private function allowed(int $org,int $actor,string $cap,?int $location=null): bool
    {
        $q=$this->pdo->prepare('SELECT g.id FROM organisation_access_assignments g JOIN assignment_capabilities c ON c.organisation_id=g.organisation_id AND c.assignment_id=g.id JOIN accounts a ON a.id=g.account_id WHERE g.organisation_id=? AND g.account_id=? AND c.capability=? AND a.status=\'active\' AND g.revoked_at IS NULL AND g.starts_at<=? AND (g.ends_at IS NULL OR g.ends_at>?) AND (g.location_id IS NULL OR g.location_id=?) LIMIT 1 FOR UPDATE');$q->execute([$org,$actor,$cap,$this->date(),$this->date(),$location]);return (bool)$q->fetchColumn();
    }
    private function requireCapability(int $org,int $actor,string $cap,?int $location=null): void { if(!$this->allowed($org,$actor,$cap,$location)){throw new DomainException('You do not have access to this page.');} }
    private function resource(string $table,int $org,int $id): array { $this->table($table);$q=$this->pdo->prepare('SELECT * FROM '.$table.' WHERE organisation_id=? AND id=? FOR UPDATE');$q->execute([$org,$id]);return $q->fetch()?:throw new DomainException('Resource unavailable.'); }
    private function rows(string $table,int $org): array { $this->table($table);$q=$this->pdo->prepare('SELECT * FROM '.$table.' WHERE organisation_id=? ORDER BY id');$q->execute([$org]);$rows=$q->fetchAll();foreach($rows as &$row){unset($row['code_hash'],$row['recipient_email_key']);}return $rows; }
    private function table(string $table): void { if(!in_array($table,['locations','facilities','contacts','organisation_activities','organisation_access_assignments','invitations'],true)){throw new \RuntimeException('Invalid repository table.');} }
    private function grant(int $org,int $account,string $role,?int $location,int $grantor): void
    {
        $q=$this->pdo->prepare('SELECT id FROM organisation_access_assignments WHERE organisation_id=? AND account_id=? AND role_code=? AND location_id <=> ? AND revoked_at IS NULL AND starts_at<=? AND (ends_at IS NULL OR ends_at>?)');$q->execute([$org,$account,$role,$location,$this->date(),$this->date()]);if($q->fetchColumn()){return;}
        $q=$this->pdo->prepare('SELECT MAX(version) FROM role_templates WHERE code=?');$q->execute([$role]);$version=(int)$q->fetchColumn();
        $this->pdo->prepare('INSERT INTO organisation_access_assignments(organisation_id,account_id,role_code,role_version,location_id,starts_at,granted_by) VALUES (?,?,?,?,?,?,?)')->execute([$org,$account,$role,$version,$location,$this->date(),$grantor]);$id=(int)$this->pdo->lastInsertId();
        $this->pdo->prepare('INSERT INTO assignment_capabilities SELECT ?,?,capability FROM role_template_capabilities WHERE role_code=? AND role_version=?')->execute([$org,$id,$role,$version]);
    }
    private function once(int $org,int $actor,string $key,array $payload,Closure $operation): mixed
    {
        $this->key($key);$digest=$this->digest($payload);$q=$this->pdo->prepare('SELECT * FROM setup_operations WHERE organisation_id=? AND operation_key=? FOR UPDATE');$q->execute([$org,$key]);$old=$q->fetch();
        if($old){if((int)$old['actor_id']!==$actor||!hash_equals($old['payload_digest'],$digest)){throw new DomainException('Operation already used with different data.');}return json_decode($old['result_json'],true,512,JSON_THROW_ON_ERROR);}
        $result=$operation();$this->pdo->prepare('INSERT INTO setup_operations VALUES (?,?,?,?,?)')->execute([$org,$key,$actor,$digest,json_encode($result,JSON_THROW_ON_ERROR)]);$this->audit($org,$actor,'setup.complete',null);return $result;
    }
    private function audit(int $org,int $actor,string $event,?int $target): void { $this->pdo->prepare('INSERT INTO organisation_audit_events(organisation_id,actor_id,event_key,target_id,created_at) VALUES (?,?,?,?,?)')->execute([$org,$actor,$event,$target,$this->date()]); }
    private function date(int $plus=0): string { return gmdate('Y-m-d H:i:s',($this->clock)()+$plus).'.000000'; }
    private function name(string $value): string { $value=trim($value);if(!mb_check_encoding($value,'UTF-8')||mb_strlen($value)<1||mb_strlen($value)>120||preg_match('/[\x00-\x1f\x7f]/',$value)){throw new \HorseLane\Http\FormError('name','Enter a name of 1 to 120 characters.');}return $value; }
    private function zone(string $zone): void { if(!in_array($zone,\DateTimeZone::listIdentifiers(),true)){throw new \HorseLane\Http\FormError('timezone','Choose a valid time zone.');} }
    private function type(string $type): void { if(!in_array($type,['livery','club','venue','instructor'],true)){throw new \HorseLane\Http\FormError('type','Choose an activity type.');} }
    private function key(string $key): void { if(!preg_match('/\A[0-9a-f]{32,64}\z/D',$key)){throw new InvalidArgumentException('Invalid operation key.');} }
    private function digest(array $data): string { return hash('sha256',json_encode($data,JSON_THROW_ON_ERROR)); }
}
