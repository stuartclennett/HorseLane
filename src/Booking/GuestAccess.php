<?php
declare(strict_types=1);
namespace HorseLane\Booking;
use HorseLane\Identity\{SyntheticDelivery,LoginEmail,Throttle};
use HorseLane\Http\FormError;

/** Verified organisation-scoped guest sessions never authenticate a HorseLane account. */
final readonly class GuestAccess
{
    public function __construct(private BookingService $bookings,private SyntheticDelivery $delivery,private Throttle $throttle){}
    public function request(int $org,array $input,string $peer):string
    {
        if(($input['responsible']??'')!=='1'){throw new FormError('responsible','Confirm you are at least 16 and are booking for yourself or as an authorised adult/guardian.');}$name=BookingFields::text($input,'name',120,true);$phone=BookingFields::text($input,'phone',80,true);try{$phoneType=\HorseLane\Records\RecordFields::contactType($phone);}catch(\InvalidArgumentException){throw new FormError('phone','Enter a recognisable telephone number.');}if($phoneType!=='phone'){throw new FormError('phone','Enter a telephone number.');}$email=new LoginEmail($input['email']??'');if(!str_ends_with($email->key,'.example')){throw new FormError('email','Use a fictional .example address for local testing.');}$code=bin2hex(random_bytes(32));$id=bin2hex(random_bytes(16));
        try{$ok=$this->bookings->context([],$org,function($c)use($name,$phone,$email,$peer,$code,$id){if(((!$this->bookings->policy($c['org'])['published']&&!$this->bookings->rows("SELECT id FROM organised_events WHERE organisation_id=? AND status='published' AND visibility IN ('public','unlisted') LIMIT 1",[$c['org']])&&!$this->bookings->rows('SELECT organisation_id FROM club_settings WHERE organisation_id=? AND applications=1',[$c['org']]))||$c['organisation']['state']==='archived'||(json_decode($c['organisation']['profile_json']??'{}',true)['inactive']??false))&&!$this->bookings->rows('SELECT g.id FROM hire_guests g JOIN hire_bookings b ON b.guest_id=g.id AND b.organisation_id=g.organisation_id WHERE g.organisation_id=? AND g.email=? LIMIT 1',[$c['org'],$email->key])&&!$this->bookings->rows('SELECT g.id FROM hire_guests g JOIN event_orders o ON o.guest_id=g.id AND o.organisation_id=g.organisation_id WHERE g.organisation_id=? AND g.email=? LIMIT 1',[$c['org'],$email->key])){return false;}if(!$this->throttle->allow('hire-guest-issue-peer',$peer,10,900,$this->bookings->now())||!$this->throttle->allow('hire-guest-issue-email',$email->key,5,900,$this->bookings->now())){return false;}$this->bookings->sql('INSERT INTO hire_challenges(id,organisation_id,email,name,phone,code_hash,expires_at) VALUES (?,?,?,?,?,?,?)',[$id,$c['org'],$email->key,$name,$phone,hash('sha256',$code),gmdate('Y-m-d H:i:s',$this->bookings->now()+900)]);return true;});}catch(\DomainException){$ok=false;}
        if($ok){$this->delivery->send('booking-guest',$email->address,$code);}return $id;
    }
    public function verify(int $org,string $id,#[\SensitiveParameter]string $code,string $peer):?string
    {
        return $this->bookings->context([],$org,function($c)use($id,$code,$peer){if(!$this->throttle->allow('hire-guest-verify',$peer,15,900,$this->bookings->now())){return null;}$r=$this->bookings->rows('SELECT * FROM hire_challenges WHERE id=? AND organisation_id=? FOR UPDATE',[$id,$c['org']])[0]??null;if(!$r||$r['consumed_at']!==null||$r['expires_at']<=$this->bookings->stamp()||(int)$r['attempts']>=5){return null;}$this->bookings->sql('UPDATE hire_challenges SET attempts=attempts+1 WHERE id=?',[$id]);if(!hash_equals($r['code_hash'],hash('sha256',trim($code)))){return null;}
            $guest=$this->bookings->rows('SELECT * FROM hire_guests WHERE organisation_id=? AND email=?',[$c['org'],$r['email']])[0]??null;
            if(!$guest){$this->bookings->sql('INSERT INTO contacts(organisation_id,name,email,independent_claim_allowed,profile_json) VALUES (?,?,?,1,?)',[$c['org'],$r['name'],$r['email'],json_encode(['roles'=>'customer','telephone'=>$r['phone']],JSON_THROW_ON_ERROR)]);$contact=(int)$this->bookings->pdo->lastInsertId();$this->bookings->sql('INSERT INTO hire_guests(organisation_id,contact_id,email,name,phone,verified_at) VALUES (?,?,?,?,?,?)',[$c['org'],$contact,$r['email'],$r['name'],$r['phone'],$this->bookings->stamp()]);$guestId=(int)$this->bookings->pdo->lastInsertId();}
            else{$guestId=(int)$guest['id'];$this->bookings->sql('UPDATE hire_guests SET name=?,phone=?,verified_at=? WHERE id=?',[$r['name'],$r['phone'],$this->bookings->stamp(),$guestId]);}
            $this->bookings->sql('UPDATE hire_challenges SET consumed_at=? WHERE id=?',[$this->bookings->stamp(),$id]);$token=bin2hex(random_bytes(32));$this->bookings->sql('INSERT INTO hire_guest_sessions(token_hash,guest_id,expires_at) VALUES (?,?,?)',[hash('sha256',$token),$guestId,gmdate('Y-m-d H:i:s',$this->bookings->now()+3600)]);return $token;
        });
    }
}
