<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
require __DIR__.'/support/AvondaleVerify.php';
try{
    if(PHP_SAPI!=='cli'||!in_array('--twice',$argv,true)){throw new RuntimeException('Explicit --twice required.');}
    $config=HorseLane\Core\Config::load(dirname(__DIR__));if($config->environment!=='local'){throw new RuntimeException('Local fixture only.');}
    $path=$config->privateRoot.'/avondale/dataset.private.json';$results=[];$fingerprints=[];
    foreach([1,2] as $run){$process=proc_open([PHP_BINARY,'-d','xdebug.mode=off',__DIR__.'/reset-avondale.php','--apply','--confirm=horselane_dev'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,dirname(__DIR__));if(!is_resource($process)){throw new RuntimeException('Reset process unavailable.');}fclose($pipes[0]);$output=stream_get_contents($pipes[1]);$error=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$exit=proc_close($process);if($exit!==0){throw new RuntimeException('Guarded reset stopped; inspect its private journal.');}$results[]=json_decode($output,true,16,JSON_THROW_ON_ERROR);$state=json_decode(file_get_contents($path),true,128,JSON_THROW_ON_ERROR);$fingerprints[]=AvondaleVerify::fingerprint($state,$config->privateRoot.'/media/local');}
    if(!hash_equals($fingerprints[0],$fingerprints[1])){throw new RuntimeException('Repeat changed identities, credentials, links, counts or media.');}
    $evidence=['success'=>true,'runs'=>$results,'identities_credentials_links_counts_media_equal'=>true,'fingerprint'=>$fingerprints[0],'verified_at'=>gmdate('c')];file_put_contents($config->privateRoot.'/avondale/repeat-verification.private.json',json_encode($evidence,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX);
    echo json_encode(['success'=>true,'runs'=>2,'identities_credentials_links_counts_media_equal'=>true,'credentials_printed'=>false]).PHP_EOL;
}catch(Throwable){fwrite(STDERR,'Avondale repeat verification stopped; inspect private evidence. No credentials printed.'.PHP_EOL);exit(1);}
