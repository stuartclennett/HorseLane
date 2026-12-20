<?php
declare(strict_types=1);
namespace HorseLane\Booking;
use HorseLane\Care\ReminderService;

/** Adapter to M5's durable queue, recipient preferences and synthetic worker. */
final class BookingNotifications
{
    public static function enqueue(BookingService $s,int $id,string $event):void
    {
        $b=$s->rows('SELECT * FROM hire_bookings WHERE id=?',[$id])[0];$s->sql("UPDATE care_notifications SET state='skipped' WHERE source_kind='booking' AND source_id=? AND state='pending' AND source_revision<>?",[$id,$b['revision']]);
        $recipients=[];if($b['account_id']!==null){$recipients[]=['account'=>(int)$b['account_id'],'guest'=>null,'role'=>'customer'];}elseif($b['guest_id']!==null){$recipients[]=['account'=>null,'guest'=>(int)$b['guest_id'],'role'=>'guest'];}
        foreach($s->rows("SELECT DISTINCT a.id FROM organisation_access_assignments g JOIN assignment_capabilities c ON c.assignment_id=g.id AND c.organisation_id=g.organisation_id JOIN accounts a ON a.id=g.account_id WHERE g.organisation_id=? AND c.capability='organisation.manage' AND g.location_id IS NULL AND g.revoked_at IS NULL AND g.starts_at<=? AND (g.ends_at IS NULL OR g.ends_at>?) AND a.status='active' AND a.verified_at IS NOT NULL",[$b['organisation_id'],$s->stamp(),$s->stamp()]) as $a){$recipients[]=['account'=>(int)$a['id'],'guest'=>null,'role'=>'organisation'];}
        foreach($recipients as $recipient){self::job($s,$b,$recipient,$event,0,$s->stamp(),true);if($recipient['role']!=='organisation'&&$b['status']==='confirmed'){foreach(ReminderService::OFFSETS as $offset){$local=(new \DateTimeImmutable($b['starts_at'],new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone($b['timezone']));$at=(new \DateTimeImmutable($local->format('Y-m-d').' '.ReminderService::HOUR,new \DateTimeZone($b['timezone'])))->modify('-'.$offset.' days')->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');if($at>$s->stamp()){self::job($s,$b,$recipient,'reminder',$offset,$at,false);}}}}
    }
    private static function job(BookingService $s,array $b,array $to,string $event,int $offset,string $at,bool $essential):void
    {foreach($to['account']!==null?['inapp','email']:['email'] as $channel){$key=hash('sha256',json_encode([$b['id'],$b['revision'],$to,$event,$offset,$channel],JSON_THROW_ON_ERROR));$s->sql("INSERT IGNORE INTO care_notifications(source_kind,source_id,source_revision,account_id,guest_id,offset_days,channel,scheduled_at,payload_json,essential,event,delivery_key) VALUES ('booking',?,?,?,?,?,?,?,?,?,?,?)",[$b['id'],$b['revision'],$to['account'],$to['guest'],$offset,$channel,$at,json_encode(['role'=>$to['role']],JSON_THROW_ON_ERROR),(int)$essential,$event,$key]);}}
    public static function payload(BookingService $s,array $job):?array
    {
        $b=$s->rows('SELECT * FROM hire_bookings WHERE id=?',[$job['source_id']])[0]??null;if(!$b||(int)$b['revision']!==(int)$job['source_revision']){return null;}if($job['event']==='reminder'&&($b['status']!=='confirmed'||$b['starts_at']<=$s->stamp())){return null;}$role=json_decode($job['payload_json'],true)['role']??null;
        $a=$job['account_id']===null?null:($s->rows("SELECT id AS account_id,person_id,login_email FROM accounts WHERE id=? AND status='active' AND verified_at IS NOT NULL",[$job['account_id']])[0]??null);$email=null;$surface='my';
        if($role==='guest'){$g=$s->rows('SELECT * FROM hire_guests WHERE id=? AND organisation_id=?',[$job['guest_id'],$b['organisation_id']])[0]??null;if(!$g||(int)$b['guest_id']!==(int)$g['id']){return null;}$email=$g['email'];$surface='book';}
        elseif($a){$c=['actor'=>$a,'surface'=>$role==='organisation'?'app':'my','guest'=>null,'org'=>(int)$b['organisation_id']];if(!$s->visible($c,$b)){return null;}$email=$a['login_email'];$surface=$c['surface'];}else{return null;}
        $snapshot=json_decode($b['snapshot_json'],true);$local=(new \DateTimeImmutable($b['starts_at'],new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone($b['timezone']));
        return ['role'=>$role,'title'=>($job['event']==='reminder'?'Booking reminder: ':($b['status']==='pending'?'Awaiting approval: ':ucfirst($b['status']).': ')).$snapshot['facility']['name'],'date'=>$local->format('Y-m-d'),'time'=>$local->format('H:i'),'kind'=>'booking','id'=>(int)$b['id'],'organisation'=>(int)$b['organisation_id'],'surface'=>$surface,'category'=>'Facility hire','status'=>$b['status'],'reference'=>$b['reference'],'price_pence'=>(int)$b['total_pence'],'terms'=>$snapshot['terms'],'cancellation'=>$snapshot['cancellation'],'expires_at'=>$b['expires_at'],'email'=>$email];
    }
}
