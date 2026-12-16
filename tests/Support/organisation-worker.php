<?php
declare(strict_types=1);

// Independent guarded test PDO; opaque references arrive on stdin, never argv/logs.
use HorseLane\Database\TestTarget;
use HorseLane\Identity\{IdentityService,SyntheticDelivery};
use HorseLane\Organisations\OrganisationService;
require dirname(__DIR__,2).'/vendor/autoload.php';
try{
    if(PHP_SAPI!=='cli'){throw new RuntimeException();}
    $data=json_decode((string)fgets(STDIN,8193),true,16,JSON_THROW_ON_ERROR);
    if(!is_array($data)||!is_int($data['now']??null)||!in_array($data['action']??null,['facilities','confirm','revoke','rename'],true)){throw new RuntimeException();}
    $path=getenv('HORSELANE_TEST_CONFIG');if(!is_string($path)||$path===''){$path=require dirname(__DIR__,2).'/config/test.local.php';}
    $pdo=TestTarget::load($path)->connect('test');
    $q=$pdo->prepare("SELECT 1 FROM accounts a JOIN authentication_sessions s ON s.account_id=a.id WHERE s.reference_hash=? AND a.login_email_key LIKE 'm2-org-%@m2-fixture.example'");
    $q->execute([hash('sha256',$data['reference']??'')]);if(!$q->fetchColumn()){throw new RuntimeException();}
    $fake=new class implements SyntheticDelivery {public function send(string $purpose,#[\SensitiveParameter]string $email,#[\SensitiveParameter]string $code):void{throw new RuntimeException();}};
    $identity=new IdentityService($pdo,$fake,random_bytes(32),static fn():int=>$data['now']);
    $service=new OrganisationService($pdo,$identity,$fake,static fn():int=>$data['now']);
    echo "READY\n";fflush(STDOUT);if(trim((string)fgets(STDIN,16))!=='GO'){throw new RuntimeException();}
    try{
        $result=match($data['action']){
            'facilities'=>$service->facilities($data['reference'],$data['org'],$data['location'],'outdoor_school',2,$data['operation']),
            'confirm'=>$service->confirm($data['reference'],$data['org'],$data['invitation']),
            'revoke'=>$service->revoke($data['reference'],$data['org'],$data['assignment']),
            'rename'=>$service->renameLocation($data['reference'],$data['org'],$data['location'],'M2 fixture raced',1),
        };echo json_encode(['accepted'=>true,'result'=>$result],JSON_THROW_ON_ERROR)."\n";
    }catch(DomainException){echo "{\"accepted\":false}\n";}
}catch(Throwable $error){fwrite(STDERR,"Synthetic organisation worker failed: ".$error::class.".\n");exit(1);}
