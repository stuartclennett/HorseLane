<?php
declare(strict_types=1);
use HorseLane\Database\TestTarget;
use HorseLane\Identity\{IdentityService,SyntheticDelivery};
use HorseLane\Organisations\OrganisationService;
use HorseLane\Care\{CareService,ReminderService};
require dirname(__DIR__,2).'/vendor/autoload.php';
try{
    $data=json_decode((string)fgets(STDIN,8193),true,16,JSON_THROW_ON_ERROR);$path=getenv('HORSELANE_TEST_CONFIG');if(!is_string($path)||$path===''){$path=require dirname(__DIR__,2).'/config/test.local.php';}$pdo=TestTarget::load($path)->connect('test');
    $q=$pdo->prepare("SELECT a.id FROM accounts a JOIN authentication_sessions s ON s.account_id=a.id WHERE s.reference_hash=? AND a.login_email_key LIKE 'm5-care-%@m5-fixture.example'");$q->execute([hash('sha256',$data['reference']??'')]);if(!$q->fetchColumn()){throw new RuntimeException();}
    $mail=new class implements SyntheticDelivery{public function send(string $purpose,#[SensitiveParameter]string $email,#[SensitiveParameter]string $code):void{throw new RuntimeException();}};
    $clock=static fn():int=>$data['now'];$identity=new IdentityService($pdo,$mail,random_bytes(32),$clock);$org=new OrganisationService($pdo,$identity,$mail,$clock);$care=new CareService($pdo,$identity,$org,$clock);
    echo "READY\n";fflush(STDOUT);if(trim((string)fgets(STDIN,16))!=='GO'){throw new RuntimeException();}
    if(str_starts_with($data['mode']??'','m7-')){$events=new \HorseLane\Events\EventService(new \HorseLane\Booking\BookingService($pdo,$identity,$clock));$auth=['reference'=>$data['reference'],'surface'=>$data['surface']??'my'];try{$value=match($data['mode']){'m7-org-create'=>$org->create($data['reference'],'Concurrent synthetic organisation','Europe/London','club',$data['operation']),'m7-entry'=>$events->enter($auth,$data['organisation'],$data['selections'],$data['input']),'m7-item'=>$events->saveItem($auth,$data['organisation'],$data['event'],null,$data['input']),'m7-reserve'=>$events->reserveVenue($auth,$data['organisation'],$data['event'],$data['input']),default=>throw new RuntimeException()};echo json_encode(['accepted'=>true,'id'=>is_int($value)?$value:null],JSON_THROW_ON_ERROR)."\n";}catch(DomainException|InvalidArgumentException){echo json_encode(['accepted'=>false],JSON_THROW_ON_ERROR)."\n";}}
    elseif(str_starts_with($data['mode']??'','hire-')){
        $hire=new \HorseLane\Booking\BookingService($pdo,$identity,$clock);$auth=!empty($data['anonymous'])?[]:(isset($data['guest'])?['guest'=>$data['guest']]:['reference'=>$data['reference'],'surface'=>$data['surface']??'my']);
        try{$value=match($data['mode']){'hire-book'=>$hire->book($auth,$data['organisation'],$data['facility'],$data['date'],$data['slots'],$data['quote'],$data['operation']),'hire-rule'=>$hire->saveRule($auth,$data['organisation'],$data['facility'],$data['id'],$data['revision'],$data['input']),'hire-block'=>$hire->saveBlock($auth,$data['organisation'],null,0,$data['input']),'hire-approve'=>$hire->change($auth,$data['organisation'],$data['id'],$data['revision'],'approve'),'hire-refresh'=>$hire->workspace($auth,$data['organisation']),default=>throw new RuntimeException()};echo json_encode(['accepted'=>true,'id'=>is_int($value)?$value:null],JSON_THROW_ON_ERROR)."\n";}catch(DomainException|InvalidArgumentException){echo json_encode(['accepted'=>false],JSON_THROW_ON_ERROR)."\n";}
    }
    elseif(($data['mode']??'')==='complete'){$result=$care->completeParticipant($data['reference'],'my',null,null,$data['appointment'],$data['participant'],$data['input']);echo json_encode(['record'=>$result],JSON_THROW_ON_ERROR)."\n";}
    else{
        $sink=realpath($data['sink']??'');if(!$sink||dirname($sink)!==realpath(sys_get_temp_dir())||!str_starts_with(basename($sink),'horselane-care-worker-')){throw new RuntimeException();}
        $result=(new ReminderService($care))->work(static function($email,$payload,$key)use($sink){$file=fopen($sink.'/'.$key,'xb');if($file===false){throw new RuntimeException('Duplicate synthetic delivery');}fwrite($file,'synthetic');fclose($file);});echo json_encode($result,JSON_THROW_ON_ERROR)."\n";
    }
}catch(Throwable){fwrite(STDERR,"Guarded care concurrency worker failed.\n");exit(1);}
