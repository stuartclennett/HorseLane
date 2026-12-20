<?php
declare(strict_types=1);
namespace HorseLane\Tests\Integration;
use HorseLane\Care\{CareService,ReminderService};
use HorseLane\Database\{Migration,Migrator};
use HorseLane\Identity\{IdentityService,SyntheticDelivery};
use HorseLane\Organisations\OrganisationService;
use HorseLane\Horses\HorseService;
use HorseLane\Tests\Support\DatabaseTestCase;
use PDO;

class CareTest extends DatabaseTestCase
{
    use \HorseLane\Tests\Support\CareFixture;
    public function testCategoriesCaseDetailsExactCostsAndStaleWrites():void
    {
        $a=$this->actor();$b=$this->actor('Rachel Bennett');$h=$this->horse($a);$case=$this->care->saveCase($a['my'],'my',null,null,$h,null,0,['title'=>'Lameness investigation','opened_on'=>$this->day(),'notes'=>'As supplied']);
        foreach(array_keys(\HorseLane\Care\CareFields::CATEGORIES) as $category){$id=$this->record($a,$h,['category'=>$category,'cost'=>'125.01','batch_number'=>'000AB','case_id'=>$category==='veterinary'?(string)$case:'','diseases'=>$category==='vaccination'?['Tetanus','Equine influenza']:[]]);$r=$this->care->detail($a['my'],'my',null,null,'record',$id);self::assertSame(12501,$r['cost_pence']);self::assertSame('owner',$r['arranger']);self::assertSame('owner',$r['payer']);$this->denied(fn()=>$this->care->detail($b['my'],'my',null,null,'record',$id));}
        $this->denied(fn()=>$this->care->saveRecord($a['my'],'my',null,null,$h,$id,99,['category'=>'other','care_date'=>$this->day(),'title'=>'Stale']));self::assertCount(8,$this->care->workspace($a['my'],'my',null,null,$h)['records']);
    }
    public function testBasicSharingDoesNotConferCareAndExplicitCareShareIsRevocable():void
    {
        $a=$this->actor();$b=$this->actor('Oliver Hart');$h=$this->horse($a);$private=$this->record($a,$h);$shared=$this->record($a,$h,['visibility'=>'operational','private_notes'=>'PRIVATE','cost'=>'11.00']);
        $this->horses->share($a['my'],$h,'co_owner','Oliver Hart',$b['email'],true,$this->day(),'','','127.0.0.1');self::assertTrue($this->horses->acceptShare($b['my'],$this->mail->code));$this->denied(fn()=>$this->care->detail($b['my'],'my',null,null,'record',$shared));
        $id=(int)self::$pdo->query('SELECT MAX(id) FROM horse_shares')->fetchColumn();$this->horses->endShare($a['my'],$id);
        $this->horses->share($a['my'],$h,'loan','Oliver Hart',$b['email'],false,$this->day(),'','','127.0.0.1',true,true);self::assertTrue($this->horses->acceptShare($b['my'],$this->mail->code));$r=$this->care->detail($b['my'],'my',null,null,'record',$shared);self::assertArrayNotHasKey('cost_pence',$r);self::assertArrayNotHasKey('private_notes',$r);$this->denied(fn()=>$this->care->detail($b['my'],'my',null,null,'record',$private));$this->record($b,$h,['title'=>'Care by borrower','visibility'=>'operational']);
        $id=(int)self::$pdo->query('SELECT MAX(id) FROM horse_shares')->fetchColumn();$this->horses->endShare($a['my'],$id);$this->denied(fn()=>$this->care->workspace($b['my'],'my',null,null,$h));
    }
    public function testMultiHorseAppointmentPartialCompletionAndDueIsolation():void
    {
        $a=$this->actor();$one=$this->horse($a);$two=$this->horse($a,'Jasper');$due=$this->care->saveDue($a['my'],'my',null,null,$one,null,0,['category'=>'farrier','title'=>'Farrier due','due_date'=>$this->day(8)]);
        $appt=$this->care->saveAppointment($a['my'],'my',null,null,null,0,['title'=>'Farrier visit','category'=>'farrier','date'=>$this->day(2),'start_time'=>'10:00','end_date'=>$this->day(2),'end_time'=>'11:00','horses'=>[(string)$one,(string)$two],'due_ids'=>[(string)$one=>(string)$due]]);
        $detail=$this->care->detail($a['my'],'my',null,null,'appointment',$appt);$p=$detail['participants'][0];$this->denied(fn()=>$this->care->completeParticipant($a['my'],'my',null,null,$appt,(int)$p['id'],['title'=>'No outcome','care_date'=>$this->day()]));$input=['care_date'=>$this->day(),'title'=>'Trim completed','completion_outcome'=>'completed','cost'=>'20.00'];$record=$this->care->completeParticipant($a['my'],'my',null,null,$appt,(int)$p['id'],$input);self::assertSame($record,$this->care->completeParticipant($a['my'],'my',null,null,$appt,(int)$p['id'],$input));
        self::assertSame('completed',$this->care->detail($a['my'],'my',null,null,'due',$due)['status']);$detail=$this->care->detail($a['my'],'my',null,null,'appointment',$appt);self::assertSame('scheduled',$detail['status']);self::assertSame('scheduled',$detail['participants'][1]['status']);self::assertSame(1,(int)self::$pdo->query('SELECT COUNT(*) FROM care_records WHERE appointment_id='.(int)$appt)->fetchColumn());
        $this->care->completeParticipant($a['my'],'my',null,null,$appt,(int)$detail['participants'][1]['id'],['completion_outcome'=>'cancelled']);self::assertSame('completed',$this->care->detail($a['my'],'my',null,null,'appointment',$appt)['status']);
    }
    public function testVeterinaryCompletionKeepsItsSeparateClinicalOutcome():void
    {
        $a=$this->actor();$horse=$this->horse($a);$appointment=$this->care->saveAppointment($a['my'],'my',null,null,null,0,['title'=>'Vet visit','category'=>'veterinary','date'=>$this->day(),'start_time'=>'10:00','end_time'=>'11:00','horses'=>[(string)$horse]]);
        $p=$this->care->detail($a['my'],'my',null,null,'appointment',$appointment)['participants'][0];
        $record=$this->care->completeParticipant($a['my'],'my',null,null,$appointment,(int)$p['id'],['completion_outcome'=>'completed','outcome'=>'Ongoing','title'=>'Vet examination','care_date'=>$this->day()]);
        self::assertSame('Ongoing',$this->care->detail($a['my'],'my',null,null,'record',$record)['details_json']['outcome']);
    }
    public function testSharedCareContinuityAndDepartureStopsFutureAccess():void
    {
        $a=$this->actor();$yard=$this->actor('Rachel Bennett');[$org,$site]=$this->yard($yard);$h=$this->horse($a);$yh=$this->horses->createOrganisationHorse($yard['app'],$org,$site,0,'Willow','Lucy Hart',bin2hex(random_bytes(16)));
        $this->horses->inviteLink($yard['app'],$org,$yh,$a['email'],'127.0.0.1');self::assertTrue($this->horses->consentLink($a['my'],$h,$this->mail->code));$link=(int)self::$pdo->query('SELECT MAX(id) FROM horse_links')->fetchColumn();$this->horses->confirmLink($yard['app'],$org,$link);
        $package=$this->horses->package($yard['app'],$org,$site,null,'Assisted DIY','0.00','monthly','Turnout',3,bin2hex(random_bytes(16)));$stay=$this->horses->admit($yard['app'],$org,$site,$yh,$package,bin2hex(random_bytes(16)));
        $record=$this->record($a,$h,['visibility'=>'operational','private_notes'=>'PRIVATE PERSONAL','cost'=>'45.00']);$projected=$this->care->detail($yard['app'],'app',$org,$site,'record',$record);self::assertArrayNotHasKey('cost_pence',$projected);self::assertArrayNotHasKey('private_notes',$projected);
        $yardRecord=$this->care->saveRecord($yard['app'],'app',$org,$site,$yh,null,0,['category'=>'other','care_date'=>$this->day(),'title'=>'Yard observation','visibility'=>'operational']);self::assertSame('Yard observation',$this->care->detail($a['my'],'my',null,null,'record',$yardRecord)['title']);
        $this->horses->depart($yard['app'],$org,$site,$stay);self::assertSame($record,$this->care->detail($yard['app'],'app',$org,$site,'record',$record)['id']);$new=$this->record($a,$h,['visibility'=>'operational','title'=>'Care after departure']);$this->denied(fn()=>$this->care->detail($yard['app'],'app',$org,$site,'record',$new));
        $profile=new \HorseLane\Records\CoreRecords(self::$pdo,$this->identity,$this->org,$this->horses,fn():int=>$this->now);$profile->save($a['my'],'my','person',(int)$a['person_id'],null,null,['first_name'=>'Changed','surname'=>'Private name'],1);self::assertSame('Lucy Hart',$this->care->detail($yard['app'],'app',$org,$site,'record',$record)['recorded_by']);
    }
    public function testWorkerOffsetsGroupingOptOutAndReplay():void
    {
        $a=$this->actor();$h=$this->horse($a);$due=$this->care->saveDue($a['my'],'my',null,null,$h,null,0,['category'=>'vaccination','title'=>'Vaccination due','due_date'=>$this->day(8)]);self::assertSame(4,(int)self::$pdo->query('SELECT COUNT(*) FROM care_notifications WHERE source_kind=\'due\' AND source_id='.(int)$due)->fetchColumn());
        $this->now=(int)strtotime($this->day(1).' 09:00:00 Europe/London');$sent=[];$worker=new ReminderService($this->care);$result=$worker->work(function($email,$payload,$key)use(&$sent){$sent[$key]=$payload;});self::assertSame(1,$result['email']);self::assertSame(1,$result['inapp']);self::assertCount(1,$sent);self::assertSame(0,$worker->work(static function(){self::fail('Repeated delivery');})['email']);
        self::$pdo->prepare('INSERT INTO care_notification_preferences VALUES (?,0)')->execute([$a['account_id']]);$this->now+=6*86400;$result=$worker->work(static function(){self::fail('Opt-out ignored');});self::assertSame(0,$result['email']);self::assertSame(1,$result['inapp']);
    }
    public function testDefiniteDeliveryFailureRetriesWithoutCallingItUncertain():void
    {
        $a=$this->actor();$h=$this->horse($a);$due=$this->care->saveDue($a['my'],'my',null,null,$h,null,0,['category'=>'other','title'=>'Routine check','due_date'=>$this->day(8)]);$when=(int)self::$pdo->query("SELECT MIN(UNIX_TIMESTAMP(scheduled_at)) FROM care_notifications WHERE source_kind='due' AND source_id=".(int)$due)->fetchColumn();$care=new CareService(self::$pdo,$this->identity,$this->org,static fn():int=>$when);$worker=new ReminderService($care);
        foreach([1,2,3] as $attempt){$result=$worker->work(static function(){throw new \HorseLane\Care\UndeliveredReminder('No delivery attempted');});self::assertSame(0,$result['uncertain']);self::assertSame($attempt<3?1:0,$result['retry']);self::assertSame($attempt===3?1:0,$result['failed']);}
        self::assertSame(0,$worker->work(static function(){self::fail('Exhausted failure was retried');})['email']);
    }
    public function testConcurrentCompletionAndReminderWorkersDoNotDuplicate():void
    {
        $a=$this->actor();$h=$this->horse($a);$appointment=$this->care->saveAppointment($a['my'],'my',null,null,null,0,['title'=>'Farrier visit','category'=>'farrier','date'=>$this->day(),'start_time'=>'10:00','end_date'=>$this->day(),'end_time'=>'11:00','horses'=>[(string)$h]]);$part=$this->care->detail($a['my'],'my',null,null,'appointment',$appointment)['participants'][0];
        $command=['mode'=>'complete','reference'=>$a['my'],'now'=>$this->now,'appointment'=>$appointment,'participant'=>(int)$part['id'],'input'=>['title'=>'Trim completed','care_date'=>$this->day(),'completion_outcome'=>'completed']];$result=$this->race([$command,$command]);self::assertSame($result[0]['record'],$result[1]['record']);self::assertSame(1,(int)self::$pdo->query('SELECT COUNT(*) FROM care_records WHERE appointment_id='.(int)$appointment)->fetchColumn());
        $due=$this->care->saveDue($a['my'],'my',null,null,$h,null,0,['category'=>'other','title'=>'Routine check','due_date'=>$this->day(8)]);$when=(int)self::$pdo->query("SELECT MIN(UNIX_TIMESTAMP(scheduled_at)) FROM care_notifications WHERE source_kind='due' AND source_id=".(int)$due)->fetchColumn();$sink=sys_get_temp_dir().'/horselane-care-worker-'.bin2hex(random_bytes(8));mkdir($sink,0700);
        try{$command=['mode'=>'reminders','reference'=>$a['my'],'now'=>$when,'sink'=>$sink];$result=$this->race([$command,$command]);self::assertSame(1,array_sum(array_column($result,'email')));self::assertSame(1,array_sum(array_column($result,'inapp')));self::assertSame(0,array_sum(array_column($result,'uncertain')));self::assertCount(1,glob($sink.'/*'));}finally{foreach(glob($sink.'/*') as $file){unlink($file);}rmdir($sink);}
    }
    public function testRotaSiteBoundariesAndPrivateDocuments():void
    {
        $a=$this->actor();$staff=$this->actor('Daniel Reed');[$org,$north]=$this->yard($a);$south=$this->org->addLocation($a['app'],$org,'Meadow Yard','Europe/London',bin2hex(random_bytes(16)));
        $contact=$this->org->contact($a['app'],$org,'Daniel Reed',$staff['email'],true,bin2hex(random_bytes(16)));$this->org->invite($a['app'],$org,$contact,$staff['email'],'location_manager',$north);self::assertTrue($this->org->consent($staff['my'],'my',$this->mail->code,true,true));$invite=(int)$this->org->view($a['app'],$org)['invitations'][0]['id'];$this->org->confirm($a['app'],$org,$invite);
        $allStaff=$this->care->workspace($a['app'],'app',$org,null)['staff'];self::assertContains((int)$staff['account_id'],array_map('intval',array_column($allStaff,'account_id')));
        self::assertNotContains((int)$staff['account_id'],array_map('intval',array_column($this->care->workspace($a['app'],'app',$org,$south)['staff'],'account_id')));
        $this->denied(fn()=>$this->care->saveShift($a['app'],$org,null,null,0,['account_id'=>(string)$staff['account_id'],'date'=>$this->day(),'start_time'=>'09:00','end_time'=>'10:00']));
        $h=$this->horses->createOrganisationHorse($a['app'],$org,$north,0,'Clara West','Finn',bin2hex(random_bytes(16)));$other=$this->horses->createOrganisationHorse($a['app'],$org,$south,0,'Nora Wells','Hazel',bin2hex(random_bytes(16)));
        $file=['storage_id'=>bin2hex(random_bytes(16)),'mime'=>'application/pdf','byte_size'=>100,'sha256'=>str_repeat('a',64)];
        $input=['title'=>'Original dental report','document_type'=>'dental','document_date'=>$this->day()];$private=$this->care->saveDocument($a['app'],'app',$org,$north,$h,null,0,$input,$file);$this->denied(fn()=>$this->care->detail($staff['app'],'app',$org,$north,'document',$private));
        $file['storage_id']=bin2hex(random_bytes(16));$shared=$this->care->saveDocument($a['app'],'app',$org,$north,$h,null,0,$input+['visibility'=>'operational'],$file);self::assertSame($shared,$this->care->detail($staff['app'],'app',$org,$north,'document',$shared)['id']);$this->denied(fn()=>$this->care->detail($staff['app'],'app',$org,$south,'document',$shared));
        $base=['account_id'=>(string)$staff['account_id'],'date'=>$this->day(1),'start_time'=>'22:00','end_date'=>$this->day(2),'end_time'=>'06:00'];$shift=$this->care->saveShift($a['app'],$org,$north,null,0,$base);self::assertSame($shift,$this->care->detail($staff['app'],'app',$org,$north,'shift',$shift)['id']);$this->denied(fn()=>$this->care->saveShift($staff['app'],$org,$south,null,0,$base));$this->denied(fn()=>$this->care->detail($staff['my'],'my',null,null,'shift',$shift));
        $appt=$this->care->saveAppointment($a['app'],'app',$org,null,null,0,['title'=>'Whole yard visit','category'=>'other','visibility'=>'operational','date'=>$this->day(2),'start_time'=>'10:00','end_date'=>$this->day(2),'end_time'=>'11:00','horses'=>[(string)$h,(string)$other],'participants'=>'PRIVATE OTHER CUSTOMER','notes'=>'PRIVATE GLOBAL NOTES']);
        $scoped=$this->care->detail($staff['app'],'app',$org,$north,'appointment',$appt);self::assertCount(1,$scoped['participants']);self::assertSame('Finn',$scoped['participants'][0]['horse_name']);self::assertSame('',$scoped['notes']);self::assertSame('',$scoped['venue_json']['participants']);
        $staffDue=$this->care->saveDue($a['app'],'app',$org,$north,$h,null,0,['category'=>'other','title'=>'Agreed yard review','due_date'=>$this->day(8),'arranger'=>'yard','responsible_account_id'=>(string)$staff['account_id'],'visibility'=>'operational']);
        $assignment=null;foreach($this->org->view($a['app'],$org)['staff'] as $g){if($g['role_code']==='location_manager'){$assignment=(int)$g['id'];}}$this->org->revoke($a['app'],$org,$assignment);$this->denied(fn()=>$this->care->detail($staff['app'],'app',$org,$north,'shift',$shift));
        $when=(int)self::$pdo->query("SELECT MIN(UNIX_TIMESTAMP(scheduled_at)) FROM care_notifications WHERE source_kind='due' AND source_id=".(int)$staffDue)->fetchColumn();$workerCare=new CareService(self::$pdo,$this->identity,$this->org,static fn():int=>$when);$result=(new ReminderService($workerCare))->work(static function(){self::fail('Revoked staff received email');});self::assertSame(0,$result['email']);self::assertGreaterThanOrEqual(2,$result['skipped']);
    }
    public function testHistoricalProviderSnapshotsAndRevisionVisibility():void
    {
        $a=$this->actor();$other=$this->actor();$h=$this->horse($a);$records=new \HorseLane\Records\CoreRecords(self::$pdo,$this->identity,$this->org,$this->horses,fn():int=>$this->now);$provider=$records->save($a['my'],'my','provider',null,null,null,['name'=>'Old Practice Name','categories'=>'Vet','telephone'=>'01632 960123'],0);
        $entry=$this->record($a,$h,['category'=>'veterinary','provider_id'=>(string)$provider,'cost'=>'12.00']);$records->save($a['my'],'my','provider',$provider,null,null,['name'=>'Renamed practice','categories_present'=>'1','inactive'=>'1'],(int)$records->detail($a['my'],'my','provider',$provider)['profile_revision']);
        $this->care->saveRecord($a['my'],'my',null,null,$h,$entry,1,['category'=>'veterinary','care_date'=>$this->day(),'title'=>'Corrected supplied observation','provider_id'=>(string)$provider,'cost'=>'15.00']);$current=$this->care->detail($a['my'],'my',null,null,'record',$entry);self::assertSame('Old Practice Name',$current['provider_snapshot']['name']);self::assertSame([1],$current['revisions']);$old=$this->care->revision($a['my'],'my',null,null,'record',$entry,1);self::assertSame(1200,$old['cost_pence']);self::assertSame('Routine care',$old['title']);$this->denied(fn()=>$this->care->revision($other['my'],'my',null,null,'record',$entry,1));
        $file=['storage_id'=>bin2hex(random_bytes(16)),'mime'=>'application/pdf','byte_size'=>100,'sha256'=>str_repeat('a',64)];$input=['title'=>'Original report','document_type'=>'other','document_date'=>$this->day()];$doc=$this->care->saveDocument($a['my'],'my',null,null,$h,null,0,$input,$file);$new=$file;$new['storage_id']=bin2hex(random_bytes(16));$this->care->saveDocument($a['my'],'my',null,null,$h,$doc,1,$input,$new);self::assertSame($file['storage_id'],$this->care->revision($a['my'],'my',null,null,'document',$doc,1)['storage_id']);
    }
    public function testAppointmentsReuseAuthorisedVenuesWithoutExposingPrivateLocationFields():void
    {
        $a=$this->actor();$other=$this->actor();$h=$this->horse($a);$records=new \HorseLane\Records\CoreRecords(self::$pdo,$this->identity,$this->org,$this->horses,fn():int=>$this->now);$place=$records->save($a['my'],'my','personal-location',null,null,null,['name'=>'Rosewood Paddocks','address_line1'=>'12 Fictional Lane','gate_code'=>'PRIVATE-GATE'],0);$foreign=$records->save($other['my'],'my','personal-location',null,null,null,['name'=>'Private other location'],0);
        $input=['event_kind'=>'event','event_category'=>'Riding lesson','title'=>'Lesson','date'=>$this->day(2),'start_time'=>'10:00','end_date'=>$this->day(2),'end_time'=>'11:00','venue_kind'=>'personal','venue_id'=>(string)$place];$id=$this->care->saveAppointment($a['my'],'my',null,null,null,0,$input);$event=$this->care->detail($a['my'],'my',null,null,'appointment',$id);self::assertSame('Rosewood Paddocks',$event['venue_json']['name']);self::assertSame('12 Fictional Lane',$event['venue_json']['address']);self::assertStringNotContainsString('PRIVATE-GATE',json_encode($event));self::assertSame((int)$a['account_id'],(int)$event['responsible_account_id']);$input['venue_id']=(string)$foreign;$this->denied(fn()=>$this->care->saveAppointment($a['my'],'my',null,null,null,0,$input));
        [$org,$site]=$this->yard($a);unset($input['venue_kind'],$input['venue_id']);$input['venue_name']='Independent training venue';$id=$this->care->saveAppointment($a['app'],'app',$org,null,null,0,$input);self::assertSame((int)$a['account_id'],(int)$this->care->detail($a['app'],'app',$org,null,'appointment',$id)['responsible_account_id']);
    }
    public function testAppointmentReminderGroupingRescheduleAndCancelledAppointmentRestoresDue():void
    {
        $a=$this->actor();$one=$this->horse($a);$two=$this->horse($a,'Jasper');$due=$this->care->saveDue($a['my'],'my',null,null,$one,null,0,['title'=>'Farrier due','category'=>'farrier','due_date'=>$this->day(10)]);
        $input=['title'=>'Farrier visit','category'=>'farrier','date'=>$this->day(10),'start_time'=>'10:00','end_date'=>$this->day(10),'end_time'=>'11:00','horses'=>[(string)$one,(string)$two],'due_ids'=>[(string)$one=>(string)$due]];$appt=$this->care->saveAppointment($a['my'],'my',null,null,null,0,$input);
        self::assertSame(4,(int)self::$pdo->query("SELECT COUNT(*) FROM care_notifications WHERE source_kind='appointment' AND source_id=".(int)$appt." AND state='pending'")->fetchColumn());self::assertSame(0,(int)self::$pdo->query("SELECT COUNT(*) FROM care_notifications WHERE source_kind='due' AND source_id=".(int)$due." AND state='pending'")->fetchColumn());
        $input['date']=$this->day(12);$input['end_date']=$this->day(12);$this->care->saveAppointment($a['my'],'my',null,null,$appt,1,$input);self::assertSame(4,(int)self::$pdo->query("SELECT COUNT(*) FROM care_notifications WHERE source_kind='appointment' AND source_id=".(int)$appt." AND state='pending' AND source_revision=2")->fetchColumn());
        $input['status']='cancelled';$this->care->saveAppointment($a['my'],'my',null,null,$appt,2,$input);self::assertSame(4,(int)self::$pdo->query("SELECT COUNT(*) FROM care_notifications WHERE source_kind='due' AND source_id=".(int)$due." AND state='pending'")->fetchColumn());
        $this->now=(int)self::$pdo->query("SELECT MIN(UNIX_TIMESTAMP(scheduled_at)) FROM care_notifications WHERE source_kind='due' AND source_id=".(int)$due." AND state='pending'")->fetchColumn();$worker=new ReminderService($this->care);$result=$worker->work(static function(){throw new \RuntimeException('Uncertain external outcome');});self::assertSame(1,$result['uncertain']);self::assertSame(0,$worker->work(static function(){self::fail('Uncertain delivery was retried');})['email']);
    }
}
