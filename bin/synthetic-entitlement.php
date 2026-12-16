<?php
declare(strict_types=1);

use HorseLane\Database\{Credentials,TestTarget};
require dirname(__DIR__).'/vendor/autoload.php';
try{
    if(PHP_SAPI!=='cli'){throw new RuntimeException();}
    $options=getopt('',['config:','environment:','organisation:','activity:']);
    $environment=$options['environment']??'';
    if(!in_array($environment,['dev','test'],true)){throw new RuntimeException();}
    $credentials=$environment==='test'?TestTarget::load($options['config']??''):Credentials::fromFile($options['config']??'');
    if($credentials->environment!==$environment||$credentials->host!=='127.0.0.1'||$credentials->port!==3307){throw new RuntimeException();}
    $org=filter_var($options['organisation']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $activity=filter_var($options['activity']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if($org===false||$activity===false){throw new RuntimeException();}
    $pdo=$credentials->connect($environment==='test'?'test':'runtime');$pdo->beginTransaction();
    $query=$pdo->prepare('SELECT id FROM organisations WHERE id=? FOR UPDATE');$query->execute([$org]);if(!$query->fetch()){throw new RuntimeException();}
    $query=$pdo->prepare("SELECT id FROM organisation_activities WHERE organisation_id=? AND id=? AND state<>'archived' FOR UPDATE");$query->execute([$org,$activity]);if(!$query->fetch()){throw new RuntimeException();}
    $pdo->prepare("INSERT INTO activity_entitlements(organisation_id,activity_id,feature,source,starts_at,ends_at) VALUES (?,?,'activity.enable','synthetic',UTC_TIMESTAMP(6),DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 24 HOUR))")->execute([$org,$activity]);
    $pdo->commit();echo "Synthetic activity entitlement granted for 24 hours; no subscription/payment/publication.\n";
}catch(Throwable){if(isset($pdo)&&$pdo->inTransaction()){$pdo->rollBack();}fwrite(STDERR,"Synthetic entitlement rejected. Use explicit guarded dev/test runtime credentials and matching organisation/activity.\n");exit(1);}
