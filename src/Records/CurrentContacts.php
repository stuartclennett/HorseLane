<?php
declare(strict_types=1);
namespace HorseLane\Records;
use PDO;

/** Field-limited projection. Caller must already authorise the tenant contact/horse context. */
final class CurrentContacts
{
    public const FIELDS=['title','first_name','middle_names','surname','preferred_name','telephone','email','website','preferred_contact_method','methods','addresses','address_line1','address_line2','address_line3','town','county','postcode','country'];
    private static function rows(PDO $pdo,string $sql,array $args):array{$q=$pdo->prepare($sql);$q->execute($args);return $q->fetchAll();}
    public static function project(PDO $pdo,array $contact,bool $emergency=false,?int $site=null,?string $at=null):array
    {
        $at??=gmdate('Y-m-d H:i:s');$local=$contact['profile']??json_decode($contact['profile_json']??'{}',true);$contact['profile']=$local;
        $customer=in_array('customer',array_map('trim',explode(',',$local['roles']??'')),true)||self::rows($pdo,'SELECT id FROM organisation_horses WHERE organisation_id=? AND contact_id=? LIMIT 1',[$contact['organisation_id'],$contact['id']])||self::rows($pdo,"SELECT id FROM invitations WHERE organisation_id=? AND contact_id=? AND role_code IS NULL AND state='confirmed' LIMIT 1",[$contact['organisation_id'],$contact['id']]);
        if(!$customer){return self::bounded($contact,$site,$emergency);}
        $roles=array_filter(array_map('trim',explode(',',$contact['profile']['roles']??'')));$roles[]='customer';$contact['profile']['roles']=implode(', ',array_unique($roles));
        $active=!($local['inactive']??false)&&($local['customer_status']??'active')!=='inactive';
        $person=$active?self::rows($pdo,"SELECT p.id,p.display_name,p.profile_json,a.id AS account_id FROM contact_links l JOIN persons p ON p.id=l.person_id JOIN accounts a ON a.person_id=p.id AND a.status='active' AND a.verified_at IS NOT NULL WHERE l.id=? AND l.organisation_id=? AND l.contact_id=? AND l.ends_at IS NULL AND l.starts_at<=?",[$contact['active_link_id']??null,$contact['organisation_id'],$contact['id'],$at]):[];
        if(!$person){if(!empty($contact['active_link_id'])||!empty($local['source_person_id'])||self::rows($pdo,'SELECT id FROM contact_links WHERE organisation_id=? AND contact_id=? LIMIT 1',[$contact['organisation_id'],$contact['id']])){$contact['contact_source']='historical';foreach([...self::FIELDS,'birth_date','emergency'] as $key){unset($contact['profile'][$key]);}$contact['name']='Former linked customer';$contact['email']=null;unset($contact['profile_json']);}return self::bounded($contact,$site,$emergency);}
        if($site!==null&&!self::rows($pdo,'SELECT h.id FROM organisation_horses h JOIN horse_residencies r ON r.organisation_id=h.organisation_id AND r.horse_id=h.id AND r.ends_at IS NULL WHERE h.organisation_id=? AND h.location_id=? AND h.contact_id=? LIMIT 1',[$contact['organisation_id'],$site,$contact['id']])){return ['id'=>$contact['id'],'organisation_id'=>$contact['organisation_id'],'name'=>'Historical customer relationship','email'=>null,'profile'=>[],'contact_source'=>'historical'];}
        $person=$person[0];$profile=json_decode($person['profile_json']??'{}',true);foreach([...self::FIELDS,'birth_date','emergency'] as $key){unset($contact['profile'][$key]);}
        foreach(self::FIELDS as $key){if(isset($profile[$key])){$contact['profile'][$key]=$profile[$key];}}
        if(isset($contact['profile']['addresses'])){$contact['profile']['addresses']=array_values(array_filter($contact['profile']['addresses'],static fn($a)=>in_array(strtolower(trim($a['purpose']??'')),['billing','correspondence'],true)));}
        if($emergency){$contact['profile']['emergency']=array_map(static function($entry){unset($entry['notes']);return $entry;},$profile['emergency']??[]);}
        $contact['name']=$person['display_name'];$contact['email']=$profile['email']??null;$contact['contact_source']='live';$contact['linked_person_id']=(int)$person['id'];
        $horses=self::rows($pdo,"SELECT h.id,h.identity_id,h.name,h.registered_name,'Owner / controller' AS involvement FROM personal_horses h WHERE h.person_id=? UNION SELECT h.id,h.identity_id,h.name,h.registered_name,CASE WHEN s.kind='loan' THEN 'Loan' ELSE 'Shared' END AS involvement FROM horse_shares s JOIN personal_horses h ON h.id=s.horse_id WHERE s.recipient_account_id=? AND s.state='accepted' AND s.starts_on<=? AND (s.ends_on IS NULL OR s.ends_on>=?)",[$person['id'],$person['account_id'],substr($at,0,10),substr($at,0,10)]);
        if($site!==null){$allowed=self::rows($pdo,'SELECT h.identity_id FROM organisation_horses h JOIN horse_residencies r ON r.organisation_id=h.organisation_id AND r.horse_id=h.id AND r.ends_at IS NULL WHERE h.organisation_id=? AND h.location_id=?',[$contact['organisation_id'],$site]);$roots=array_map(static fn($r)=>self::root($pdo,(int)$r['identity_id']),$allowed);$horses=array_values(array_filter($horses,static fn($h)=>in_array(self::root($pdo,(int)$h['identity_id']),$roots,true)));}
        $contact['eligible_horses']=array_map(static function($h){unset($h['identity_id']);return $h;},$horses);unset($contact['profile_json']);return self::bounded($contact,$site,$emergency);
    }
    private static function bounded(array $contact,?int $site,bool $emergency):array
    {if($site!==null){$keys=[...self::FIELDS,'roles','customer_reference','customer_status'];if($emergency){$keys[]='emergency';}$contact['profile']=array_intersect_key($contact['profile'],array_flip($keys));if(isset($contact['profile']['emergency'])){$contact['profile']['emergency']=array_map(static function($e){unset($e['notes']);return $e;},$contact['profile']['emergency']);}unset($contact['profile_json']);}return $contact;}
    private static function root(PDO $pdo,int $id):int{for($i=0;$i<32;$i++){$row=self::rows($pdo,'SELECT canonical_id FROM horse_identities WHERE id=?',[$id])[0]??[];if(empty($row['canonical_id'])){return $id;}$id=(int)$row['canonical_id'];}throw new \DomainException('Horse identity requires review.');}
}
