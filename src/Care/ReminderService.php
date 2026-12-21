<?php
declare(strict_types=1);
namespace HorseLane\Care;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use Throwable;

/** Local-calendar-day offsets; shared source records, durable unique outcomes, no live transport. */
final readonly class ReminderService
{
    public const OFFSETS=[7,1];
    public const HOUR='09:00';
    public function __construct(private CareService $care,private ?\HorseLane\Booking\BookingService $bookings=null){}
    private function source(string $kind,int $id):?array
    {$table=$kind==='due'?'care_due':'care_appointments';return $this->care->rows("SELECT * FROM $table WHERE id=?",[$id])[0]??null;}
    private function active(string $kind,array $r):bool
    {
        if($kind==='appointment'){return $r['status']==='scheduled'&&(bool)$r['reminder_eligible'];}
        if($r['status']!=='open'){return false;}if($r['source_record_id']!==null&&$this->care->rows("SELECT id FROM care_records WHERE id=? AND status='withdrawn'",[$r['source_record_id']])){return false;}
        return !$this->care->rows("SELECT p.id FROM care_participants p JOIN care_appointments a ON a.id=p.appointment_id WHERE p.due_id=? AND p.status='scheduled' AND a.status='scheduled'",[$r['id']]);
    }
    private function recipients(string $kind,array $r):array
    {
        if($r['responsible_account_id']!==null&&($r['arranger']??'owner')!=='owner'){return [(int)$r['responsible_account_id']];}
        $out=[];$parts=$kind==='due'?[$r]:$this->care->rows("SELECT * FROM care_participants WHERE appointment_id=? AND status='scheduled'",[$r['id']]);
        foreach($parts as $p){
            if($p['personal_horse_id']!==null){$owners=$this->care->rows('SELECT a.id FROM personal_horses h JOIN accounts a ON a.person_id=h.person_id WHERE h.id=?',[$p['personal_horse_id']]);}
            else{$owners=$this->care->rows("SELECT a.id FROM horse_links k JOIN personal_horses h ON h.id=k.personal_horse_id JOIN accounts a ON a.person_id=h.person_id WHERE k.organisation_horse_id=? AND k.organisation_id=? AND k.state='confirmed'",[$p['organisation_horse_id'],$r['organisation_id']]);}
            foreach($owners as $owner){$out[]=(int)$owner['id'];}
        }
        if($kind==='appointment'&&$r['kind']==='event'&&$r['person_id']!==null){foreach($this->care->rows('SELECT id FROM accounts WHERE person_id=?',[$r['person_id']]) as $a){$out[]=(int)$a['id'];}}
        if($r['responsible_account_id']!==null){$out[]=(int)$r['responsible_account_id'];}return array_values(array_unique($out));
    }
    /** Must run inside a transaction. Returns a fresh, permission-limited payload, never stored clinical text. */
    public function payload(string $kind,int $id,int $account):?array
    {
        $r=$this->source($kind,$id);$actor=$this->care->rows("SELECT id AS account_id,person_id,login_email AS email FROM accounts WHERE id=? AND status='active' AND verified_at IS NOT NULL",[$account])[0]??null;if(!$actor||!$r){return null;}
        $contexts=[['actor'=>$actor,'surface'=>'my','org'=>null,'site'=>null]];
        if($r['organisation_id']!==null&&$r['responsible_account_id']!==null&&(int)$r['responsible_account_id']===$account){$contexts[]=['actor'=>$actor,'surface'=>'app','org'=>(int)$r['organisation_id'],'site'=>$r['location_id']===null?null:(int)$r['location_id']];}
        foreach($contexts as $c){try{$projected=$this->care->resource($c,$kind,$id);$date=$kind==='due'?$r['due_date']:(new DateTimeImmutable($r['starts_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($r['timezone']))->format('Y-m-d');return ['title'=>$projected['title'],'category'=>$r['category'],'date'=>$date,'time'=>$kind==='appointment'&&!(bool)$r['all_day']?(new DateTimeImmutable($r['starts_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($r['timezone']))->format('H:i'):null,'surface'=>$c['surface'],'organisation'=>$c['org'],'kind'=>$kind,'id'=>$id,'email'=>$actor['email']];}catch(DomainException){}}
        return null;
    }
    public function reconcile(string $kind,int $id):void
    {
        if(!$this->care->pdo->inTransaction()){throw new \LogicException('Reminder reconciliation needs the source transaction.');}
        $r=$this->source($kind,$id);if(!$r){return;}$this->care->run("UPDATE care_notifications SET state='skipped' WHERE source_kind=? AND source_id=? AND state='pending' AND source_revision<>?",[$kind,$id,$r['revision']]);
        if(!$this->active($kind,$r)){$this->care->run("UPDATE care_notifications SET state='skipped' WHERE source_kind=? AND source_id=? AND state='pending'",[$kind,$id]);return;}
        $zone=$kind==='appointment'?$r['timezone']:'Europe/London';$date=$kind==='due'?$r['due_date']:(new DateTimeImmutable($r['starts_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($zone))->format('Y-m-d');
        foreach($this->recipients($kind,$r) as $account){$payload=$this->payload($kind,$id,$account);if(!$payload){continue;}unset($payload['email']);foreach(self::OFFSETS as $offset){$when=(new DateTimeImmutable($date.' '.self::HOUR,new DateTimeZone($zone)))->modify('-'.$offset.' days')->setTimezone(new DateTimeZone('UTC'));if($when->getTimestamp()<=$this->care->now()){continue;}
                foreach(['inapp','email'] as $channel){$this->care->run("UPDATE care_notifications SET state='pending' WHERE source_kind=? AND source_id=? AND source_revision=? AND account_id=? AND offset_days=? AND channel=? AND state='skipped' AND scheduled_at>?",[$kind,$id,$r['revision'],$account,$offset,$channel,$this->care->stamp()]);$this->care->run('INSERT IGNORE INTO care_notifications(source_kind,source_id,source_revision,account_id,offset_days,channel,scheduled_at,payload_json) VALUES (?,?,?,?,?,?,?,?)',[$kind,$id,$r['revision'],$account,$offset,$channel,$when->format('Y-m-d H:i:s'),json_encode($payload,JSON_THROW_ON_ERROR)]);}
            }}
    }
    /** Worker owns short transactions. Email is never sent while holding a database lock. */
    public function work(\Closure $send,int $limit=100):array
    {
        if($this->bookings){foreach($this->bookings->rows("SELECT DISTINCT organisation_id FROM hire_bookings WHERE status='pending' AND expires_at<=?",[$this->bookings->stamp()]) as $o){$this->bookings->context([],(int)$o['organisation_id'],static fn()=>null);}}
        if($this->bookings){foreach($this->bookings->rows("SELECT DISTINCT organisation_id FROM event_orders WHERE status='pending' AND expires_at<=?",[$this->bookings->stamp()]) as $o){(new \HorseLane\Events\EventService($this->bookings))->context([],(int)$o['organisation_id'],static fn()=>null);}}
        $counts=['inapp'=>0,'email'=>0,'skipped'=>0,'uncertain'=>0,'retry'=>0,'failed'=>0];
        // A prior worker lost after claiming an email has an uncertain outcome, never an automatic resend.
        $this->care->run("UPDATE care_notifications SET state='uncertain' WHERE state='processing' AND channel='email' AND claimed_at<DATE_SUB(?,INTERVAL 1 HOUR)",[$this->care->stamp()]);
        for($i=0;$i<$limit;$i++){
            $this->care->pdo->beginTransaction();
            try{
                $job=$this->care->rows("SELECT * FROM care_notifications WHERE state='pending' AND scheduled_at<=? ORDER BY scheduled_at,id LIMIT 1 FOR UPDATE SKIP LOCKED",[$this->care->stamp()])[0]??null;if(!$job){$this->care->pdo->commit();break;}
                if(in_array($job['source_kind'],['booking','entry','membership','club-message'],true)){
                    $payload=$this->bookings?($job['source_kind']==='booking'?\HorseLane\Booking\BookingNotifications::payload($this->bookings,$job):\HorseLane\Events\EventNotifications::payload(new \HorseLane\Events\EventService($this->bookings),$job)):null;
                    $pref=$job['account_id']===null?($job['guest_id']===null?[]:$this->care->rows('SELECT email_enabled FROM hire_guest_preferences WHERE guest_id=?',[$job['guest_id']])):$this->care->rows('SELECT email_enabled FROM care_notification_preferences WHERE account_id=?',[$job['account_id']]);
                    if(!$payload||(!$job['essential']&&$job['channel']==='email'&&$pref&&!(bool)$pref[0]['email_enabled'])){$this->care->run("UPDATE care_notifications SET state='skipped' WHERE id=?",[$job['id']]);$this->care->pdo->commit();++$counts['skipped'];continue;}
                    $email=$payload['email'];unset($payload['email']);
                    if($job['channel']==='inapp'){$this->care->run("UPDATE care_notifications SET state='sent',sent_at=?,payload_json=? WHERE id=?",[$this->care->stamp(),json_encode($payload,JSON_THROW_ON_ERROR),$job['id']]);$this->care->pdo->commit();++$counts['inapp'];continue;}
                    $this->care->run("UPDATE care_notifications SET state='processing',claimed_at=?,attempts=attempts+1 WHERE id=?",[$this->care->stamp(),$job['id']]);$this->care->pdo->commit();
                    $fresh=$this->bookings?($job['source_kind']==='booking'?\HorseLane\Booking\BookingNotifications::payload($this->bookings,$job):\HorseLane\Events\EventNotifications::payload(new \HorseLane\Events\EventService($this->bookings),$job)):null;$latestPref=$job['account_id']!==null?$this->care->rows('SELECT email_enabled FROM care_notification_preferences WHERE account_id=?',[$job['account_id']]):($job['guest_id']!==null?$this->care->rows('SELECT email_enabled FROM hire_guest_preferences WHERE guest_id=?',[$job['guest_id']]):[]);if(!$fresh||(!$job['essential']&&$latestPref&&!(bool)$latestPref[0]['email_enabled'])){$this->care->run("UPDATE care_notifications SET state='skipped' WHERE id=?",[$job['id']]);++$counts['skipped'];continue;}$email=$fresh['email'];unset($fresh['email']);$payload=$fresh;
                    try{$send($email,$payload,$job['delivery_key']);$this->care->run("UPDATE care_notifications SET state='sent',sent_at=?,payload_json=? WHERE id=?",[$this->care->stamp(),json_encode($payload,JSON_THROW_ON_ERROR),$job['id']]);++$counts['email'];}catch(UndeliveredReminder){$retry=(int)$job['attempts']<2;$this->care->run('UPDATE care_notifications SET state=? WHERE id=?',[$retry?'pending':'skipped',$job['id']]);++$counts[$retry?'retry':'failed'];break;}catch(Throwable){$this->care->run("UPDATE care_notifications SET state='uncertain' WHERE id=?",[$job['id']]);++$counts['uncertain'];}continue;
                }
                $r=$this->source($job['source_kind'],(int)$job['source_id']);$payload=$r?$this->payload($job['source_kind'],(int)$job['source_id'],(int)$job['account_id']):null;
                $pref=$this->care->rows('SELECT email_enabled FROM care_notification_preferences WHERE account_id=?',[$job['account_id']]);$enabled=$job['channel']!=='email'||!$pref||(bool)$pref[0]['email_enabled'];
                if(!$r||!$payload||!$enabled||!$this->active($job['source_kind'],$r)||(int)$r['revision']!==(int)$job['source_revision']||($job['source_kind']==='due'?$payload['date']<(new DateTimeImmutable('@'.$this->care->now()))->setTimezone(new DateTimeZone('Europe/London'))->format('Y-m-d'):$r['ends_at']<$this->care->stamp())||!in_array((int)$job['account_id'],$this->recipients($job['source_kind'],$r),true)){$this->care->run("UPDATE care_notifications SET state='skipped' WHERE id=?",[$job['id']]);$this->care->pdo->commit();++$counts['skipped'];continue;}
                $email=$payload['email'];unset($payload['email']);
                if($job['channel']==='inapp'){$this->care->run("UPDATE care_notifications SET state='sent',sent_at=?,payload_json=?,attempts=attempts+1 WHERE id=?",[$this->care->stamp(),json_encode($payload,JSON_THROW_ON_ERROR),$job['id']]);$this->care->pdo->commit();++$counts['inapp'];continue;}
                $this->care->run("UPDATE care_notifications SET state='processing',claimed_at=?,attempts=attempts+1 WHERE id=?",[$this->care->stamp(),$job['id']]);$this->care->pdo->commit();
                try{$send($email,$payload,hash('sha256',$this->care->rows('SELECT DATABASE() AS db')[0]['db'].'-'.$job['id']));$this->care->run("UPDATE care_notifications SET state='sent',sent_at=?,payload_json=? WHERE id=? AND state='processing'",[$this->care->stamp(),json_encode($payload,JSON_THROW_ON_ERROR),$job['id']]);++$counts['email'];}
                catch(UndeliveredReminder){$retry=(int)$job['attempts']<2;$this->care->run('UPDATE care_notifications SET state=? WHERE id=?',[$retry?'pending':'skipped',$job['id']]);++$counts[$retry?'retry':'failed'];break;}
                catch(Throwable){$this->care->run("UPDATE care_notifications SET state='uncertain' WHERE id=?",[$job['id']]);++$counts['uncertain'];}
            }catch(Throwable $e){if($this->care->pdo->inTransaction()){$this->care->pdo->rollBack();}throw $e;}
        }return $counts;
    }
}
