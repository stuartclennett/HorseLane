<?php
declare(strict_types=1);
use HorseLane\Core\Config;
use HorseLane\Identity\{IdentityRuntime,FileSyntheticDelivery};
use HorseLane\Care\ReminderService;
require dirname(__DIR__).'/vendor/autoload.php';
try{
    if(PHP_SAPI!=='cli'){throw new RuntimeException();}$config=Config::load(dirname(__DIR__));if(!in_array($config->environment,['local','test'],true)){throw new RuntimeException();}
    $runtime=IdentityRuntime::load($config);$settings=json_decode(file_get_contents($config->identityConfig),true,16,JSON_THROW_ON_ERROR);$transport=new FileSyntheticDelivery($settings['delivery_directory'],$config->environment);
    $result=(new ReminderService($runtime->care??throw new RuntimeException(),$runtime->bookings))->work(fn($email,$payload,$key)=>$transport->sendReminder($email,$payload,$key));
    echo json_encode(['success'=>true,'outcomes'=>$result],JSON_THROW_ON_ERROR).PHP_EOL;
}catch(Throwable){fwrite(STDERR,"Care worker could not complete; review protected diagnostics and durable outcomes. No real email is enabled.\n");exit(1);}
