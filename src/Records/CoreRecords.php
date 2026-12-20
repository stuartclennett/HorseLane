<?php
declare(strict_types=1);
namespace HorseLane\Records;

use Closure;
use DomainException;
use InvalidArgumentException;
use PDO;
use HorseLane\Identity\IdentityService;
use HorseLane\Organisations\OrganisationService;

/** One scoped transaction per command; personal and tenant profiles never share a write model. */
final readonly class CoreRecords
{
    private const TABLES=['horse'=>'personal_horses','yard-horse'=>'organisation_horses','person'=>'persons','contact'=>'contacts','organisation'=>'organisations','activity'=>'organisation_activities','location'=>'locations','facility'=>'facilities','personal-location'=>'personal_horse_locations','provider'=>'record_providers','venue'=>'external_venues'];
    public function __construct(private PDO $pdo,private IdentityService $identity,private OrganisationService $organisations,private ?\HorseLane\Horses\HorseService $horses=null,private ?Closure $clock=null){}
    private function now():string{return gmdate('Y-m-d H:i:s',($this->clock??static fn()=>time())());}
    public static function supportsMedia(string $kind):bool{return in_array($kind,['horse','yard-horse','person','contact','organisation'],true);}
    public function categories(string $reference,string $surface,?int $org):array{return $this->scope($reference,$surface,'provider',$org,null,false,fn($actor,$person)=>(new ProviderCategories($this->pdo))->available($org,$person));}
    public function addCategory(string $reference,string $surface,?int $org,string $label,?string $role):int{return $this->scope($reference,$surface,'provider',$org,null,true,fn($actor,$person)=>(new ProviderCategories($this->pdo))->add($org,$person,$label,$role));}
    public function nominationChoices(string $reference,string $surface,string $kind,?int $org,?int $site,?int $id):array
    {return $this->scope($reference,$surface,$kind,$org,$site,true,function($actor,$person)use($kind,$org,$site,$id){if($id!==null){$this->record($kind,$id,$org,$person,$site);}[$where,$args]=$this->clause('provider',$org,$person,null);$choices=[];foreach($this->rows('SELECT * FROM record_providers WHERE '.$where.' ORDER BY name,id',$args) as $row){$p=json_decode($row['profile_json']??'{}',true);if($p['inactive']??false){continue;}$categories=(new ProviderCategories($this->pdo))->forProvider((int)$row['id']);$choices[]=['id'=>$row['id'],'name'=>$row['name'],'category_roles'=>array_values(array_filter(array_column($categories,'nomination_role')))];}return $choices;});}
    private function rows(string $sql,array $values=[]):array{$q=$this->pdo->prepare($sql);$q->execute($values);return $q->fetchAll();}
    private function run(string $sql,array $values=[]):void{$this->pdo->prepare($sql)->execute($values);}
    private function table(string $kind):string{return self::TABLES[$kind]??throw new InvalidArgumentException('Record type unavailable.');}
    private function scope(string $reference,string $surface,string $kind,?int $org,?int $site,bool $write,Closure $work):mixed
    {
        $this->table($kind);
        if($surface==='my'){
            if($org!==null||!in_array($kind,['horse','person','personal-location','provider'],true)){throw new DomainException('Record unavailable.');}
            return $this->identity->asActor($reference,'my',fn($actor)=>$work((int)$actor['account_id'],(int)$actor['person_id']));
        }
        if($surface!=='app'||$org===null||in_array($kind,['horse','person','personal-location'],true)){throw new DomainException('Record unavailable.');}
        $cap=match($kind){'yard-horse'=>'horse','location'=>'location','facility'=>'facility','contact'=>!$write&&$site!==null?'horse':'contact','activity'=>'activity',default=>'organisation'};
        // Provider/external-venue directories contain private commercial notes, not reader projections.
        $action=$write||in_array($kind,['provider','venue'],true)?'manage':'read';
        return $this->organisations->inScope($reference,$org,$cap.'.'.$action,$site,fn($actor)=>$work($actor,null));
    }
    private function clause(string $kind,?int $org,?int $person,?int $site):array
    {
        if($org!==null){$where=$kind==='organisation'?'id=?':'organisation_id=?';$args=[$org];if($site!==null&&in_array($kind,['yard-horse','facility'],true)){$where.=' AND location_id=?';$args[]=$site;}if($site!==null&&$kind==='location'){$where.=' AND id=?';$args[]=$site;}if($site!==null&&$kind==='contact'){$where.=' AND id IN (SELECT h.contact_id FROM organisation_horses h JOIN horse_residencies r ON r.organisation_id=h.organisation_id AND r.horse_id=h.id AND r.ends_at IS NULL WHERE h.organisation_id=? AND h.location_id=?)';array_push($args,$org,$site);}return [$where,$args];}
        return [$kind==='person'?'id=?':'person_id=?',[$person]];
    }
    private function unpack(array $row,string $kind):array
    {
        $profile=json_decode($row['profile_json']??'{}',true,32,JSON_THROW_ON_ERROR)??[];
        $row['profile']=$profile;$row['name']=$row['name']??$row['display_name'];unset($row['profile_json']);
        if($kind==='horse'){foreach(['breed','sex','birth_year','registered_name'] as $field){$row['profile'][$field]=$row[$field]??'';}}
        if($kind==='yard-horse'){$row['profile']['registered_name']=$row['registered_name']??'';}
        if($kind==='provider'){$categories=(new ProviderCategories($this->pdo))->forProvider((int)$row['id']);$row['category_ids']=array_column($categories,'id');$row['category_roles']=array_values(array_filter(array_column($categories,'nomination_role')));$row['profile']['categories']=implode(', ',array_column($categories,'label'));}
        if($kind==='contact'){
            $roles=array_filter(array_map('trim',explode(',',$profile['roles']??'')));
            if($this->rows('SELECT id FROM organisation_horses WHERE organisation_id=? AND contact_id=? LIMIT 1',[$row['organisation_id'],$row['id']])){$roles[]='customer';}
            if($row['active_link_id']!==null&&$this->rows('SELECT g.id FROM contact_links l JOIN accounts a ON a.person_id=l.person_id JOIN organisation_access_assignments g ON g.account_id=a.id AND g.organisation_id=l.organisation_id WHERE l.id=? AND g.revoked_at IS NULL AND (g.ends_at IS NULL OR g.ends_at>UTC_TIMESTAMP(6))',[$row['active_link_id']])){$roles[]='staff';}
            $row['profile']['roles']=implode(', ',array_unique($roles));if(in_array('customer',$roles,true)&&empty($row['profile']['customer_reference'])){$row['profile']['customer_reference']='C-'.str_pad((string)$row['id'],5,'0',STR_PAD_LEFT);}$row['profile']['email']=$row['email']??'';
        }
        return $row;
    }
    public function listing(string $reference,string $surface,string $kind,?int $org=null,?int $site=null,string $search='',string $role='',bool $inactive=false):array
    {
        return $this->scope($reference,$surface,$kind,$org,$site,false,function($actor,$person)use($kind,$org,$site,$search,$role,$inactive){[$where,$args]=$this->clause($kind,$org,$person,$site);$table=$this->table($kind);$name=$kind==='person'?'display_name':'name';
            if($search!==''&&$kind!=='contact'){$where.=" AND ($name LIKE ?";$args[]='%'.str_replace(['=','%','_'],['==','=%','=_'],$search).'%';$where.=" ESCAPE '='";if(in_array($kind,['horse','yard-horse'],true)){$where.=" OR registered_name LIKE ? ESCAPE '='";$args[]=end($args);}$where.=')';}
            $rows=$this->rows("SELECT * FROM $table WHERE $where ORDER BY $name,id",$args);$result=[];
            foreach($rows as $row){$row=$this->unpack($row,$kind);if($kind==='contact'){$row=$this->projectContact($row,$site,$actor,false);if($search!==''&&mb_stripos($row['name'],$search)===false){continue;}}if(!$inactive&&($row['profile']['inactive']??false)){continue;}if($role!==''&&!in_array($role,array_map('trim',explode(',',$row['profile']['roles']??'')),true)){continue;}$row['media_id']=$this->rows('SELECT id FROM record_media WHERE record_kind=? AND record_id=?',[$kind,$row['id']])[0]['id']??null;$result[]=$row;}return $result;
        });
    }
    public function detail(string $reference,string $surface,string $kind,int $id,?int $org=null,?int $site=null):array
    {
        return $this->scope($reference,$surface,$kind,$org,$site,false,function($actor,$person)use($kind,$id,$org,$site){$row=$this->record($kind,$id,$org,$person,$site);$row=$this->unpack($row,$kind);if($kind==='contact'){$row=$this->projectContact($row,$site,$actor,true);}$media=$this->rows('SELECT id FROM record_media WHERE record_kind=? AND record_id=?',[$kind,$id]);$row['media_id']=$media[0]['id']??null;$row['related']=$this->related($kind,$row,$org,$person,$site,$actor);$row['provider_contacts']=$this->providerContacts($kind,$row,$org,$person,$actor);if($kind==='activity'){$orgProfile=json_decode($this->record('organisation',$org,$org,null,null)['profile_json']??'{}',true);foreach(['telephone','email','website'] as $field){$row['effective_contacts'][$field]=$row['profile'][$field]??$orgProfile[$field]??'';}}return $row;});
    }
    public function assertWritable(string $reference,string $surface,string $kind,?int $id,?int $org=null,?int $site=null):void
    {$authorizationSite=$id===null&&$kind==='location'?null:$site;$this->scope($reference,$surface,$kind,$org,$authorizationSite,true,function($actor,$person)use($kind,$id,$org,$site){if($id!==null){$this->record($kind,$id,$org,$person,$site);}});}
    public function assertReadable(string $reference,string $surface,string $kind,?int $org=null,?int $site=null):void
    {$this->scope($reference,$surface,$kind,$org,$site,false,static fn()=>null);}
    private function projectContact(array $row,?int $site,int $actor,bool $emergency):array
    {if($site!==null){try{$this->organisations->assertInTransaction((int)$row['organisation_id'],$actor,'contact.read',0);$site=null;}catch(DomainException){}}return CurrentContacts::project($this->pdo,$row,$emergency,$site,$this->now());}
    private function record(string $kind,int $id,?int $org,?int $person,?int $site):array
    {[$where,$args]=$this->clause($kind,$org,$person,$site);$args[]=$id;return $this->rows('SELECT * FROM '.$this->table($kind)." WHERE $where AND id=? FOR UPDATE",$args)[0]??throw new DomainException('Record unavailable.');}
    public function save(string $reference,string $surface,string $kind,?int $id,?int $org,?int $site,array $input,int $revision,?string $image=null,bool $removeImage=false):int
    {
        return $this->scope($reference,$surface,$kind,$org,$site,true,function($actor,$person)use($kind,$id,$org,$site,$revision,$input,$image,$removeImage){
        $old=$id===null?null:$this->record($kind,$id,$org,$person,$site);$live=$kind==='contact'&&$old!==null&&!empty($old['active_link_id'])&&in_array(CurrentContacts::project($this->pdo,$old,false,null,$this->now())['contact_source']??'',['live','historical'],true);
        $previous=json_decode($old['profile_json']??'{}',true);foreach(['vet','farrier','dentist'] as $role){$key=$role.'_provider_id';if(!array_key_exists($key,$input)&&isset($previous[$key])&&!(new ProviderCategories($this->pdo))->eligible((int)$previous[$key],$role)){$input[$key]=(string)$previous[$key];}}
        if($live){foreach(['name',...CurrentContacts::FIELDS,'birth_date','emergency'] as $key){if(array_key_exists($key,$input)){throw new InvalidArgumentException('Current personal details are maintained by the customer in My profile.');}}}
        $profile=RecordFields::validate($kind,$input,!$live);$name=$live?$old['name']:trim(is_string($input['name']??null)?$input['name']:'');
        if(!$live&&in_array($kind,['person','contact'],true)&&($profile['contact_kind']??'person')!=='business'){$name=trim(($profile['preferred_name']??$profile['first_name']).' '.$profile['surname']);}
        if($kind==='contact'&&($profile['contact_kind']??'')==='business'){$name=$profile['business_name']??'';}
        if($name===''||!mb_check_encoding($name,'UTF-8')||mb_strlen($name)>120||preg_match('/[\x00-\x1f\x7f]/',$name)){throw new \HorseLane\Http\FormError('name','Enter a name of 1–120 characters.');}
            if($old!==null&&(int)$old['profile_revision']!==$revision){throw new DomainException('This record changed. Reload before editing.');}
            if($kind==='contact'&&$old!==null&&$old['active_link_id']!==null&&($profile['contact_kind']??'person')==='business'){throw new InvalidArgumentException('A linked person cannot be changed into a business contact.');}
            foreach(['vet','farrier','dentist'] as $role){if(isset($profile[$role.'_provider_id'])){$provider=$this->record('provider',$profile[$role.'_provider_id'],$org,$person,null);$oldProfile=json_decode($old['profile_json']??'{}',true);if(!(new ProviderCategories($this->pdo))->eligible((int)$provider['id'],$role)&&(int)($oldProfile[$role.'_provider_id']??0)!==(int)$provider['id']){throw new InvalidArgumentException('Choose a provider in the appropriate '.$role.' category.');}if(json_decode($provider['profile_json']??'{}',true)['inactive']??false){throw new InvalidArgumentException('Choose an active provider.');}}}
            foreach($profile['business_contact_ids']??[] as $contactId){$c=$this->record('contact',$contactId,$org,null,null);if($id===$contactId||(json_decode($c['profile_json']??'{}',true)['contact_kind']??'person')==='business'){throw new InvalidArgumentException('Nominate human contacts for a business.');}}
            foreach(['billing_contact_id','owner_contact_id','carer_contact_id','payer_contact_id','manager_contact_id'] as $key){if(isset($profile[$key])){$value=$profile[$key];if($org===null||!ctype_digit($value)){throw new InvalidArgumentException('Choose an authorised contact.');}$contact=$this->record('contact',(int)$value,$org,null,null);try{$this->organisations->assertInTransaction($org,$actor,'contact.read',0);}catch(DomainException){if(!$old||!isset($old['contact_id'])||(int)$old['contact_id']!==(int)$contact['id']){throw new DomainException('Contact unavailable in this location scope.');}}}}
            if($kind==='contact'&&isset($profile['customer_reference'])){foreach($this->rows('SELECT id,profile_json FROM contacts WHERE organisation_id=?',[$org]) as $c){if((int)$c['id']!==$id&&(json_decode($c['profile_json']??'{}',true)['customer_reference']??null)===$profile['customer_reference']){throw new InvalidArgumentException('Customer reference is already used in this organisation.');}}}
            if($id!==null&&$profile['inactive']){$this->checkInactive($kind,$id,$org,$person);}
            $table=$this->table($kind);$column=$kind==='person'?'display_name':'name';
            if($id===null){
                if($kind==='location'){$this->organisations->assertInTransaction($org,$actor,'location.manage',0);}
                if(!in_array($kind,['horse','contact','provider','venue','personal-location','location','activity','facility'],true)){throw new InvalidArgumentException('Create this record using its existing creation workflow.');}
                if($kind==='horse'){$id=($this->horses??throw new \RuntimeException('Horse service unavailable.'))->createPersonalInTransaction(['account_id'=>$actor,'person_id'=>$person],$name,$profile['registered_name']??'');}
                elseif($kind==='location'){$this->run('INSERT INTO locations(organisation_id,name,timezone) VALUES (?,?,?)',[$org,$name,'Europe/London']);}
                elseif($kind==='activity'){$type=$input['activity_type']??'livery';if(!in_array($type,['livery','club','venue','instructor'],true)){throw new InvalidArgumentException('Choose an activity type.');}$this->run('INSERT INTO organisation_activities(organisation_id,name,type) VALUES (?,?,?)',[$org,$name,$type]);}
                elseif($kind==='facility'){$location=filter_var($input['facility_location']??$site,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($location===false){throw new InvalidArgumentException('Choose a location.');}$this->organisations->assertInTransaction($org,$actor,'facility.manage',$location);$this->record('location',$location,$org,null,$location);$type=$input['facility_type']??'other';if(!is_string($type)||!$this->rows('SELECT code FROM facility_types WHERE code=?',[$type])){throw new InvalidArgumentException('Choose a facility type.');}$this->run('INSERT INTO facilities(organisation_id,location_id,name,type_code) VALUES (?,?,?,?)',[$org,$location,$name,$type]);}
                elseif($org!==null){$this->run("INSERT INTO $table(organisation_id,name) VALUES (?,?)",[$org,$name]);}else{if($kind==='personal-location'){$this->run("INSERT INTO $table(person_id,name,kind) VALUES (?,?,'external')",[$person,$name]);}else{$this->run("INSERT INTO $table(person_id,name) VALUES (?,?)",[$person,$name]);}}
                if($kind!=='horse'){$id=(int)$this->pdo->lastInsertId();}
            }
            $saved=$profile;$oldProfile=json_decode($old['profile_json']??'{}',true);foreach(['contact_shares','source_person_id','source_shared_at'] as $metadata){if(isset($oldProfile[$metadata])){$saved[$metadata]=$oldProfile[$metadata];}}
            if($live){foreach([...CurrentContacts::FIELDS,'birth_date','emergency'] as $key){unset($saved[$key]);if(isset($oldProfile[$key])){$saved[$key]=$oldProfile[$key];}}}
            if($kind==='provider'){foreach(['categories','emergency'] as $key){if(isset($oldProfile[$key])){$saved[$key]=$oldProfile[$key];}}}
            if(!in_array($kind,['person','contact'],true)&&isset($oldProfile['emergency'])){$saved['emergency']=$oldProfile['emergency'];}
            if($kind==='organisation'&&empty($saved['reference'])){$saved['reference']='HL-'.str_pad((string)$id,5,'0',STR_PAD_LEFT);}
            if($kind==='contact'&&empty($saved['customer_reference'])&&in_array('customer',array_map('trim',explode(',',$saved['roles']??'')),true)){$saved['customer_reference']='C-'.str_pad((string)$id,5,'0',STR_PAD_LEFT);}
            $extra=in_array($kind,['organisation','location','facility'],true)?',version=version+1':'';$args=[$name,json_encode($saved,JSON_THROW_ON_ERROR)];
            if($kind==='horse'){$extra=',registered_name=?,breed=?,sex=?,birth_year=?,version=version+1';array_push($args,$saved['registered_name']??null,$saved['breed']??'',$saved['sex']??'unknown',empty($saved['birth_year'])?null:(int)$saved['birth_year']);}
            if($kind==='yard-horse'){$extra=',registered_name=?,version=version+1';$args[]=$saved['registered_name']??null;}
            if($kind==='contact'){$extra=',email=?';$args[]=$live?$old['email']:($saved['email']??null);}
            if($kind==='facility'){$type=$input['facility_type']??$old['type_code']??'other';if(!is_string($type)||!$this->rows('SELECT code FROM facility_types WHERE code=?',[$type])){throw new InvalidArgumentException('Choose a facility type.');}$extra.=',type_code=?';$args[]=$type;}
            $args[]=$id;$this->run("UPDATE $table SET $column=?,profile_json=?,profile_revision=profile_revision+1$extra WHERE id=?",$args);
            if($kind==='provider'){(new ProviderCategories($this->pdo))->set($id,$org,$person,$input);}
            if($image!==null||$removeImage){$this->writeMedia($actor,$kind,$id,$org,$person,$image,$removeImage);}
            $this->audit($actor,$org,$person,$kind,$id,'profile.saved');return $id;
        });
    }
    private function checkInactive(string $kind,int $id,?int $org,?int $person):void
    {
        $queries=match($kind){
            'horse'=>[['SELECT id FROM personal_horse_stays WHERE horse_id=? AND ends_at IS NULL',[$id]]],
            'yard-horse'=>[['SELECT id FROM horse_residencies WHERE horse_id=? AND ends_at IS NULL',[$id]]],
            'location'=>[['SELECT id FROM horse_residencies WHERE organisation_id=? AND location_id=? AND ends_at IS NULL',[$org,$id]],['SELECT id FROM facilities WHERE organisation_id=? AND location_id=? AND state=\'active\' AND COALESCE(JSON_EXTRACT(profile_json,\'$.inactive\'),\'false\')<>\'true\'',[$org,$id]]],
            'personal-location'=>[['SELECT id FROM personal_horse_stays WHERE location_id=? AND ends_at IS NULL',[$id]]],
            'contact'=>[['SELECT h.id FROM organisation_horses h JOIN horse_residencies r ON r.organisation_id=h.organisation_id AND r.horse_id=h.id AND r.ends_at IS NULL WHERE h.organisation_id=? AND h.contact_id=?',[$org,$id]]],
            'organisation'=>[['SELECT id FROM horse_residencies WHERE organisation_id=? AND ends_at IS NULL',[$org]]],
            default=>[],
        };
        foreach($queries as [$sql,$args]){if($this->rows($sql,$args)){throw new DomainException('This record has active or retained dependencies. Resolve these before marking it inactive; history will not be deleted.');}}
        if($kind==='provider'){
            foreach(['horse','yard-horse','organisation','location','personal-location'] as $source){if(($org!==null&&in_array($source,['horse','personal-location'],true))||($org===null&&!in_array($source,['horse','personal-location'],true))){continue;}[$where,$args]=$this->clause($source,$org,$person,null);foreach($this->rows('SELECT profile_json FROM '.$this->table($source).' WHERE '.$where,$args) as $row){$p=json_decode($row['profile_json']??'{}',true);foreach(['vet','farrier','dentist'] as $role){if((int)($p[$role.'_provider_id']??0)===$id){throw new DomainException('Remove this provider nomination before marking the provider inactive.');}}}}
        }
    }
    private function audit(int $actor,?int $org,?int $person,string $kind,int $id,string $event):void
    {$this->run('INSERT INTO core_record_events(actor_id,organisation_id,person_id,record_kind,record_id,event_key,created_at) VALUES (?,?,?,?,?,?,UTC_TIMESTAMP(6))',[$actor,$org,$person,$kind,$id,$event]);}
    private function related(string $kind,array $record,?int $org,?int $person,?int $site,int $actor):array
    {
        $related=[];$id=(int)$record['id'];
        if($kind==='horse'){$owner=$this->record('person',$person,null,$person,null);$p=json_decode($owner['profile_json']??'{}',true);$related['Owner / account controller']=[['name'=>$owner['display_name'],'kind'=>'person','id'=>$person,'telephone'=>$p['telephone']??'','email'=>$p['email']??'','emergency'=>$p['emergency']??[]]];}
        if($kind==='contact'){foreach($record['profile']['business_contact_ids']??[] as $contactId){$c=$this->record('contact',$contactId,$org,null,null);$p=json_decode($c['profile_json']??'{}',true);$related['Business contacts'][]=['name'=>$c['name'],'kind'=>'contact','id'=>$c['id'],'telephone'=>$p['telephone']??'','email'=>$c['email']??''];}}
        if($kind==='yard-horse'){
            $contactSite=$site??(int)$record['location_id'];try{$this->organisations->assertInTransaction($org,$actor,'contact.read',0);$contactSite=null;}catch(DomainException){}
            // Necessary operational projection only: do not expose the customer's DOB, notes or other providers.
            $c=CurrentContacts::project($this->pdo,$this->record('contact',(int)$record['contact_id'],$org,null,null),true,$contactSite,$this->now());$p=$c['profile'];
            $related['Responsible customer']=[['name'=>$c['name'],'kind'=>'contact','id'=>$c['id'],'telephone'=>$p['telephone']??'','email'=>$c['email']??'','emergency'=>$p['emergency']??[]]];
            foreach(['owner_contact_id'=>'Declared owner','carer_contact_id'=>'Day-to-day carer','payer_contact_id'=>'Payer'] as $key=>$heading){$selected=(int)($record['profile'][$key]??$record['contact_id']);$contact=CurrentContacts::project($this->pdo,$this->record('contact',$selected,$org,null,null),true,$contactSite,$this->now());$p=$contact['profile'];$related[$heading]=[['name'=>$contact['name'],'kind'=>'contact','id'=>$selected,'telephone'=>$p['telephone']??'','email'=>$contact['email']??'']];}
        }
        if(in_array($kind,['organisation','location','activity'],true)&&$org!==null){
            $site=$kind==='location'?$id:$site;
            foreach(['location'=>['locations','location.read'],'facility'=>['facilities','facility.read'],'activity'=>['organisation_activities','activity.read']] as $relatedKind=>[$table,$cap]){
                $sql='SELECT id,name'.($relatedKind==='facility'?',location_id':'').' FROM '.$table.' WHERE organisation_id=?';$args=[$org];if($site!==null&&$relatedKind==='facility'){$sql.=' AND location_id=?';$args[]=$site;}
                if($kind==='activity'&&$relatedKind==='location'){$sql.=' AND id IN (SELECT location_id FROM activity_locations WHERE organisation_id=? AND activity_id=?)';array_push($args,$org,$id);}
                foreach($this->rows($sql,$args) as $r){$scope=$relatedKind==='location'?(int)$r['id']:($relatedKind==='facility'?(int)$r['location_id']:0);try{$this->organisations->assertInTransaction($org,$actor,$cap,$scope);}catch(DomainException){continue;}$related[ucfirst($relatedKind).' records'][]=['name'=>$r['name'],'kind'=>$relatedKind,'id'=>$r['id'],'location'=>$scope?:null];}
            }
        }
        if(in_array($kind,['contact','location','facility'],true)&&$org!==null){
            $args=[$org];$where='h.organisation_id=?';if($kind==='contact'){$where.=' AND h.contact_id=?';$args[]=$id;}else{$where.=' AND h.location_id=?';$args[]=$kind==='location'?$id:$record['location_id'];}
            // Current scope is revalidated separately for every linked horse/location.
            foreach($this->rows('SELECT h.id,h.name,h.location_id,EXISTS(SELECT 1 FROM horse_residencies r WHERE r.organisation_id=h.organisation_id AND r.horse_id=h.id AND r.ends_at IS NULL) AS currently_resident FROM organisation_horses h WHERE '.$where,$args) as $horse){try{$this->organisations->assertInTransaction($org,$actor,'horse.read',(int)$horse['location_id']);}catch(DomainException){continue;}$related['Horses'][]=['name'=>$horse['name'],'kind'=>'yard-horse','id'=>$horse['id'],'location'=>$horse['location_id'],'relationship_status'=>$horse['currently_resident']?'Current resident':'No current residency'];}
        }
        if($org!==null){foreach($related as &$items){foreach($items as &$item){if($item['kind']==='contact'){try{$this->organisations->assertInTransaction($org,$actor,'contact.read',0);$item['can_open']=true;}catch(DomainException){$item['can_open']=false;$contactSite=$kind==='yard-horse'?(int)$record['location_id']:$site;if($contactSite!==null){try{$this->organisations->assertInTransaction($org,$actor,'horse.read',$contactSite);$this->record('contact',(int)$item['id'],$org,null,$contactSite);$item['can_open']=true;$item['location']=$contactSite;}catch(DomainException){}}}}}unset($item);}unset($items);}
        return $related;
    }
    public function contactShares(string $reference):array
    {
        return $this->identity->asActor($reference,'my',fn($actor)=>$this->rows('SELECT c.id,c.name,o.name AS organisation FROM contacts c JOIN contact_links l ON l.id=c.active_link_id AND l.organisation_id=c.organisation_id AND l.contact_id=c.id JOIN organisations o ON o.id=c.organisation_id WHERE l.person_id=? AND l.ends_at IS NULL',[$actor['person_id']]));
    }
    private function providerContacts(string $kind,array $record,?int $org,?int $person,int $actor):array
    {
        if(!in_array($kind,['horse','yard-horse','organisation','location','personal-location'],true)){return [];}
        $canOpen=$org===null;if($org!==null){try{$this->organisations->assertInTransaction($org,$actor,'organisation.manage',0);$canOpen=true;}catch(DomainException){}}$profiles=[];
        if($org!==null){$profiles[]=json_decode($this->record('organisation',$org,$org,null,null)['profile_json']??'{}',true);if($kind==='yard-horse'){$profiles[]=json_decode($this->record('location',(int)$record['location_id'],$org,null,(int)$record['location_id'])['profile_json']??'{}',true);}}
        if($kind==='horse'){$stay=$this->rows('SELECT l.profile_json FROM personal_horse_stays s JOIN personal_horse_locations l ON l.id=s.location_id AND l.person_id=s.person_id WHERE s.person_id=? AND s.horse_id=? AND s.ends_at IS NULL',[$person,$record['id']]);if($stay){$profiles[]=json_decode($stay[0]['profile_json']??'{}',true);}}
        $profiles[]=$record['profile'];$result=[];
        foreach(['vet','farrier','dentist'] as $role){$selected=null;$source='';foreach($profiles as $index=>$p){if(isset($p[$role.'_provider_id'])){$selected=(int)$p[$role.'_provider_id'];$source=$index===count($profiles)-1?'This record':'Applicable location / organisation default';}}if($selected===null){continue;}$provider=$this->record('provider',$selected,$org,$person,null);$p=json_decode($provider['profile_json']??'{}',true);$result[]=['id'=>$selected,'can_open'=>$canOpen,'role'=>$role,'name'=>$provider['name'],'telephone'=>$p['telephone']??'','email'=>$p['email']??'','emergency_telephone'=>$p['emergency_telephone']??'','source'=>$source];}
        return $result;
    }
    public function shareContact(string $reference,int $contact,bool $withdraw=false):void
    {throw new DomainException('Manual contact snapshots have been replaced by authorised live contact information.');}
    public function admissionChoices(string $reference,string $surface,?int $org=null):array
    {
        if($surface==='my'){return $this->identity->asActor($reference,'my',function($actor){return ['requests'=>$this->requestNames($this->rows('SELECT r.*,o.name AS organisation,c.name AS customer,h.name AS horse FROM horse_admission_requests r JOIN organisations o ON o.id=r.organisation_id JOIN contacts c ON c.id=r.contact_id LEFT JOIN personal_horses h ON h.id=r.personal_horse_id WHERE r.person_id=? ORDER BY r.id DESC',[$actor['person_id']])),'yards'=>$this->rows('SELECT c.id,c.organisation_id,o.name FROM contacts c JOIN contact_links l ON l.id=c.active_link_id AND l.organisation_id=c.organisation_id AND l.contact_id=c.id JOIN organisations o ON o.id=c.organisation_id WHERE l.person_id=? AND l.ends_at IS NULL',[$actor['person_id']])];});}
        if($org===null){throw new DomainException('Organisation unavailable.');}
        return $this->organisations->inScope($reference,$org,'horse.associate',null,function($actor)use($org){return ['requests'=>$this->requestNames($this->rows('SELECT r.*,c.name AS customer,r.horse_name AS horse FROM horse_admission_requests r JOIN contacts c ON c.id=r.contact_id WHERE r.organisation_id=? ORDER BY r.id DESC',[$org])),'customers'=>$this->rows('SELECT c.id,c.name FROM contacts c JOIN contact_links l ON l.id=c.active_link_id AND l.organisation_id=c.organisation_id AND l.contact_id=c.id WHERE c.organisation_id=? AND l.ends_at IS NULL',[$org])];});
    }
    private function requestNames(array $requests):array
    {foreach($requests as &$request){if(in_array($request['state'],['pending','consented'],true)){$c=$this->rows('SELECT * FROM contacts WHERE organisation_id=? AND id=?',[$request['organisation_id'],$request['contact_id']])[0]??null;if($c!==null){$request['customer']=CurrentContacts::project($this->pdo,$c,false,null,$this->now())['name'];}}}unset($request);return $requests;}
    public function requestAdmission(string $reference,string $surface,int $contact,?int $horse,?int $org=null):int
    {
        $work=function(int $actor,?int $person)use($surface,$contact,$horse,$org){
            $query='SELECT c.*,l.person_id AS linked_person FROM contacts c JOIN contact_links l ON l.id=c.active_link_id AND l.contact_id=c.id AND l.organisation_id=c.organisation_id WHERE c.id=? AND l.ends_at IS NULL';$args=[$contact];
            if($surface==='my'){$query.=' AND l.person_id=?';$args[]=$person;}else{$query.=' AND c.organisation_id=?';$args[]=$org;}
            $c=$this->rows($query,$args)[0]??throw new DomainException('A currently confirmed customer account link is required.');
            $chosen=null;if($surface==='my'){if($horse===null){throw new InvalidArgumentException('Choose your horse.');}$chosen=$this->record('horse',$horse,null,$person,null);}
            $this->run('INSERT INTO horse_admission_requests(organisation_id,contact_id,person_id,personal_horse_id,state,initiated_by,created_at,updated_at) VALUES (?,?,?,?,?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6))',[$c['organisation_id'],$contact,$c['linked_person'],$surface==='my'?$horse:null,$surface==='my'?'consented':'pending',$surface==='my'?'owner':'yard']);$id=(int)$this->pdo->lastInsertId();if($chosen!==null){$this->run('UPDATE horse_admission_requests SET horse_name=?,registered_name=? WHERE id=?',[$chosen['name'],$chosen['registered_name'],$id]);}$this->audit($actor,$surface==='my'?null:(int)$c['organisation_id'],$surface==='my'?$person:null,'admission',$id,'admission.requested');return $id;
        };
        if($surface==='my'){return $this->identity->asActor($reference,'my',fn($actor)=>$work((int)$actor['account_id'],(int)$actor['person_id']));}
        if($org===null){throw new DomainException('Organisation unavailable.');}return $this->organisations->inScope($reference,$org,'horse.associate',null,fn($actor)=>$work($actor,null));
    }
    public function consentAdmission(string $reference,int $request,int $horse,bool $withdraw=false):void
    {
        $this->identity->asActor($reference,'my',function($actor)use($request,$horse,$withdraw){$r=$this->rows('SELECT r.* FROM horse_admission_requests r JOIN contacts c ON c.id=r.contact_id JOIN contact_links l ON l.id=c.active_link_id AND l.person_id=r.person_id AND l.organisation_id=r.organisation_id AND l.contact_id=c.id WHERE r.id=? AND r.person_id=? AND l.ends_at IS NULL FOR UPDATE',[$request,$actor['person_id']])[0]??throw new DomainException('Request unavailable.');if(!in_array($r['state'],['pending','consented'],true)){throw new DomainException('Request is no longer awaiting agreement.');}
            if(!$withdraw){$chosen=$this->record('horse',$horse,null,(int)$actor['person_id'],null);$this->run('UPDATE horse_admission_requests SET horse_name=?,registered_name=? WHERE id=?',[$chosen['name'],$chosen['registered_name'],$request]);}$this->run('UPDATE horse_admission_requests SET state=?,personal_horse_id=?,updated_at=UTC_TIMESTAMP(6) WHERE id=?',[$withdraw?'withdrawn':'consented',$withdraw?$r['personal_horse_id']:$horse,$request]);$this->audit((int)$actor['account_id'],null,(int)$actor['person_id'],'admission',$request,$withdraw?'admission.withdrawn':'admission.consented');});
    }
    public function confirmAdmission(string $reference,int $org,int $site,int $request,int $package):int
    {
        return $this->organisations->inScope($reference,$org,'horse.associate',null,function($actor)use($org,$site,$request,$package){
            $this->organisations->assertInTransaction($org,$actor,'livery.manage',$site);
            $r=$this->rows('SELECT r.* FROM horse_admission_requests r JOIN contacts c ON c.id=r.contact_id AND c.organisation_id=r.organisation_id JOIN contact_links l ON l.id=c.active_link_id AND l.person_id=r.person_id AND l.contact_id=c.id AND l.organisation_id=c.organisation_id WHERE r.id=? AND r.organisation_id=? AND l.ends_at IS NULL FOR UPDATE',[$request,$org])[0]??throw new DomainException('Request unavailable.');
            if($r['state']==='confirmed'){return (int)$r['organisation_horse_id'];}if($r['state']!=='consented'){throw new DomainException('The horse owner must choose and consent first.');}
            $h=$this->record('horse',(int)$r['personal_horse_id'],null,(int)$r['person_id'],null);$root=(int)$h['identity_id'];
            for($i=0;$i<32;$i++){$identity=$this->rows('SELECT canonical_id FROM horse_identities WHERE id=? FOR UPDATE',[$root])[0]??throw new DomainException('Horse unavailable.');if($identity['canonical_id']===null){break;}$root=(int)$identity['canonical_id'];if($i===31){throw new DomainException('Identity requires review.');}}
            $existing=[];
            foreach($this->rows('SELECT id,identity_id,location_id,contact_id FROM organisation_horses WHERE organisation_id=? FOR UPDATE',[$org]) as $candidate){
                $candidateRoot=(int)$candidate['identity_id'];
                for($depth=0;$depth<32;$depth++){$next=$this->rows('SELECT canonical_id FROM horse_identities WHERE id=?',[$candidateRoot])[0]??throw new DomainException('Horse identity unavailable.');if($next['canonical_id']===null){break;}$candidateRoot=(int)$next['canonical_id'];if($depth===31){throw new DomainException('Identity requires review.');}}
                if($candidateRoot===$root){$existing[]=$candidate;}
            }
            if(count($existing)>1){throw new DomainException('Existing yard records need an explicit association review. No record has been merged or replaced.');}
            if($existing){$local=(int)$existing[0]['id'];if((int)$existing[0]['contact_id']!==(int)$r['contact_id']){throw new DomainException('Existing customer responsibility needs an explicit review.');}$this->run('UPDATE organisation_horses SET location_id=? WHERE id=?',[$site,$local]);}
            else{$this->record('location',$site,$org,null,$site);$this->run('INSERT INTO organisation_horses(organisation_id,identity_id,location_id,contact_id,name,registered_name,created_at) VALUES (?,?,?,?,?,?,UTC_TIMESTAMP(6))',[$org,$root,$site,$r['contact_id'],$r['horse_name'],$r['registered_name']]);$local=(int)$this->pdo->lastInsertId();}
            // Explicit consent establishes a canonical association, not access to either private profile.
            $link=$this->rows("SELECT id FROM horse_links WHERE organisation_id=? AND organisation_horse_id=? AND personal_horse_id=? AND state='confirmed'",[$org,$local,$h['id']]);
            if(!$link){$account=$this->rows('SELECT login_email_key FROM accounts WHERE person_id=?',[$r['person_id']])[0]??throw new DomainException('Account unavailable.');$this->run("INSERT INTO horse_links(organisation_id,organisation_horse_id,personal_horse_id,issuer_account_id,recipient_email_key,code_hash,state,expires_at,created_at) VALUES (?,?,?,?,?,?,'confirmed',UTC_TIMESTAMP(6),UTC_TIMESTAMP(6))",[$org,$local,$h['id'],$actor,$account['login_email_key'],hash('sha256',random_bytes(32))]);}
            ($this->horses??throw new \RuntimeException('Admission service unavailable.'))->admitInTransaction($actor,$org,$site,$local,$package);
            $this->run("UPDATE horse_admission_requests SET state='confirmed',organisation_horse_id=?,location_id=?,updated_at=UTC_TIMESTAMP(6) WHERE id=?",[$local,$site,$request]);$this->audit($actor,$org,null,'admission',$request,'admission.confirmed');return $local;
        });
    }
    public function media(string $reference,string $surface,string $kind,int $id,?int $org,?int $site,?string $replacement=null,bool $remove=false):?string
    {
        return $this->scope($reference,$surface,$kind,$org,$site,$replacement!==null||$remove,function($actor,$person)use($kind,$id,$org,$site,$replacement,$remove){$this->record($kind,$id,$org,$person,$site);$old=$this->rows('SELECT id FROM record_media WHERE record_kind=? AND record_id=? FOR UPDATE',[$kind,$id])[0]['id']??null;
            if($remove||$replacement!==null){$this->writeMedia($actor,$kind,$id,$org,$person,$replacement,$remove);}
            return $replacement??($remove?null:$old);
        });
    }
    private function writeMedia(int $actor,string $kind,int $id,?int $org,?int $person,?string $replacement,bool $remove):void
    {
        if(!self::supportsMedia($kind)){throw new DomainException('Photographs are available for horses and people; organisations may have logos. Existing files are retained.');}
        if($kind==='contact'&&(CurrentContacts::project($this->pdo,$this->record($kind,$id,$org,null,null),false,null,$this->now())['contact_source']??'')==='live'){throw new DomainException('The person manages their photograph in My profile.');}
        $this->run('DELETE FROM record_media WHERE record_kind=? AND record_id=?',[$kind,$id]);if($replacement!==null){$this->run('INSERT INTO record_media(id,organisation_id,person_id,record_kind,record_id,created_by,created_at) VALUES (?,?,?,?,?,?,UTC_TIMESTAMP(6))',[$replacement,$org,$person,$kind,$id,$actor]);}$this->audit($actor,$org,$person,$kind,$id,$remove?'photo.removed':'photo.saved');
    }
}
