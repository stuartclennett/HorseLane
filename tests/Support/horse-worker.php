<?php
declare(strict_types=1);
use HorseLane\Database\TestTarget;
use HorseLane\Identity\{IdentityService,SyntheticDelivery};
use HorseLane\Organisations\OrganisationService;
use HorseLane\Horses\HorseService;
require dirname(__DIR__,2).'/vendor/autoload.php';
try{
    $data=json_decode((string)fgets(STDIN,8193),true,16,JSON_THROW_ON_ERROR);$path=getenv('HORSELANE_TEST_CONFIG');if(!is_string($path)||$path===''){$path=require dirname(__DIR__,2).'/config/test.local.php';}$pdo=TestTarget::load($path)->connect('test');
    $q=$pdo->prepare("SELECT 1 FROM accounts a JOIN authentication_sessions s ON s.account_id=a.id WHERE s.reference_hash=? AND a.login_email_key LIKE 'm3-horse-%@m3-fixture.example'");$q->execute([hash('sha256',$data['reference']??'')]);if(!$q->fetchColumn()){throw new RuntimeException();}
    $mail=new class implements SyntheticDelivery{public function send(string $purpose,#[SensitiveParameter]string $email,#[SensitiveParameter]string $code):void{throw new RuntimeException();}};
    $identity=new IdentityService($pdo,$mail,random_bytes(32),static fn():int=>$data['now']);$org=new OrganisationService($pdo,$identity,$mail,static fn():int=>$data['now']);$horses=new HorseService($pdo,$identity,$org,static fn():int=>$data['now']);
    echo "READY\n";fflush(STDOUT);if(trim((string)fgets(STDIN,16))!=='GO'){throw new RuntimeException();}
    try{$horses->admit($data['reference'],$data['org'],$data['site'],$data['horse'],$data['package'],$data['operation']);echo "{\"accepted\":true}\n";}catch(DomainException){echo "{\"accepted\":false}\n";}
}catch(Throwable){fwrite(STDERR,"Guarded horse concurrency worker failed.\n");exit(1);}
