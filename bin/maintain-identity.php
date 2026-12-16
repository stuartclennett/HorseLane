<?php
declare(strict_types=1);
use HorseLane\Database\{Credentials,TestTarget};
use HorseLane\Identity\Maintenance;
require dirname(__DIR__).'/vendor/autoload.php';
try{
    if(PHP_SAPI!=='cli'){throw new RuntimeException();}$options=getopt('',['config:','environment:','delivery:']);$environment=$options['environment']??'';
    if(!in_array($environment,['dev','test'],true)){throw new RuntimeException();}
    $credentials=$environment==='test'?TestTarget::load($options['config']??''):Credentials::fromFile($options['config']??'');
    if($credentials->environment!==$environment||$credentials->host!=='127.0.0.1'||$credentials->port!==3307){throw new RuntimeException();}
    $delivery=realpath($options['delivery']??'');
    if($delivery===false||!in_array(basename($delivery),['delivery','m2-test-delivery'],true)||str_starts_with(strtolower(str_replace('\\','/',$delivery)).'/',strtolower(str_replace('\\','/',dirname(__DIR__))).'/')){throw new RuntimeException();}
    Maintenance::sweep($credentials->connect($environment==='test'?'test':'runtime'),$delivery,time());
    echo "Bounded local synthetic identity maintenance completed; no accounts, organisation history or diagnostic logs deleted.\n";
}catch(Throwable){fwrite(STDERR,"Maintenance rejected; use explicit local dev/test runtime configuration and private synthetic delivery directory.\n");exit(1);}
