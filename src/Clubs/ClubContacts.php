<?php
declare(strict_types=1);
namespace HorseLane\Clubs;

use HorseLane\Events\EventService;
use HorseLane\Events\EventFields as F;
use HorseLane\Records\{CurrentContacts,RecordFields};
use HorseLane\Http\FormError;

/** Club-local contact writes never become canonical personal-profile writes. */
final readonly class ClubContacts
{
    public function __construct(private EventService $events){}
    public function projection(array $c,array $contact):array
    {
        $r=CurrentContacts::project($this->events->bookings->pdo,$contact,false,null,$this->events->now());$p=$r['profile'];$mobile='';$other='';foreach($p['methods']??[] as $method){if(($method['type']??'')!=='phone'){continue;}if(stripos($method['label']??'','mobile')!==false){$mobile=$method['value'];}elseif($other===''){$other=$method['value'];}}
        $phone=$p['telephone']??'';if($other===''&&$phone!==$mobile){$other=$phone;}
        return ['contact_name'=>$r['name'],'contact_email'=>$r['email']??$p['email']??'','mobile_phone'=>$mobile,'other_phone'=>$other,'contact_address'=>implode("\n",array_filter(array_map(static fn($key)=>$p[$key]??'',['address_line1','address_line2','address_line3','town','county']))),'contact_postcode'=>$p['postcode']??'','contact_source'=>$r['contact_source']??'local','contact_revision'=>(int)($contact['profile_revision']??1)];
    }
    public function save(array $c,?int $id,array $i):int
    {
        $s=$this->events;$row=$id?$s->row($c,'contacts',$id):null;$projection=$row?$this->projection($c,$row):null;
        if($row&&in_array($projection['contact_source'],['live','historical'],true)){return $id;}
        $fields=['contact_name','contact_email','confirm_contact_email','mobile_phone','other_phone','contact_address','contact_postcode'];$provided=(bool)array_intersect($fields,array_keys($i));
        if($row&&!$provided){return $id;}if($row&&(!isset($i['contact_revision'])||(int)$i['contact_revision']!==(int)$row['profile_revision'])){throw new FormError('contact_name','Contact details changed. Reload before editing.');}
        $name=F::text($i,'contact_name',120)?:($row['name']??F::text($i,'new_name',120));if($name===''){throw new FormError('contact_name','Enter the member’s full name.');}$email=F::text($i,'contact_email',254)?:F::text($i,'new_email',254);
        $confirm=F::text($i,'confirm_contact_email',254);if($email!==''&&(!filter_var($email,FILTER_VALIDATE_EMAIL)||!str_ends_with(strtolower($email),'.example'))){throw new FormError('contact_email','Use a valid fictional .example email address.');}if($email!==$confirm){throw new FormError('confirm_contact_email','The email addresses must match.');}
        $profile=$row?json_decode($row['profile_json']??'{}',true):['roles'=>'member'];$methods=$profile['methods']??[];
        foreach(['mobile_phone'=>'Mobile','other_phone'=>'Other phone'] as $key=>$label){$phone=F::text($i,$key,80);if($phone!==''){try{if(RecordFields::contactType($phone)!=='phone'){throw new \InvalidArgumentException();}}catch(\InvalidArgumentException){throw new FormError($key,'Enter a recognisable telephone number.');}}$methods=array_values(array_filter($methods,static fn($m)=>($m['label']??'')!==$label));if($phone!==''){$methods[]=['label'=>$label,'type'=>'phone','value'=>$phone,'primary'=>$key==='mobile_phone'?'1':'0'];}}
        $profile['methods']=$methods;$profile['telephone']=F::text($i,'mobile_phone',80)?:F::text($i,'other_phone',80);$profile['email']=$email;
        $address=explode("\n",str_replace("\r",'',F::text($i,'contact_address',1000)));foreach(['address_line1','address_line2','address_line3','town','county'] as $n=>$key){$profile[$key]=$n===4?implode("\n",array_slice($address,4)):($address[$n]??'');}$profile['postcode']=F::text($i,'contact_postcode',20);
        if($row){$s->audit($c,'amend','club-contact',$id,$row);$s->sql('UPDATE contacts SET name=?,email=?,profile_json=?,profile_revision=profile_revision+1 WHERE organisation_id=? AND id=?',[$name,$email,json_encode($profile,JSON_THROW_ON_ERROR),$c['org'],$id]);return $id;}
        return $s->insert('contacts',['organisation_id'=>$c['org'],'name'=>$name,'email'=>$email,'independent_claim_allowed'=>0,'profile_json'=>json_encode($profile,JSON_THROW_ON_ERROR)]);
    }
}
