<?php
declare(strict_types=1);
// Read-only comparison with the protected pre-migration dev snapshot. Never prints row values.
use HorseLane\Core\Config;
use HorseLane\Database\Credentials;
require dirname(__DIR__).'/vendor/autoload.php';
try{
    if(PHP_SAPI!=='cli'){exit(1);}$config=Config::load(dirname(__DIR__));if($config->environment!=='local'){throw new RuntimeException();}$paths=glob($config->privateRoot.'/backups/m4-before-*.json')?:[];sort($paths);$path=end($paths);if(!$path){throw new RuntimeException('Protected snapshot unavailable.');}
    $snapshot=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);$settings=json_decode(file_get_contents($config->identityConfig),true,16,JSON_THROW_ON_ERROR);$credential=Credentials::fromFile($settings['database_config']);if($credential->database!=='horselane_dev'||$credential->port!==3307){throw new RuntimeException();}$pdo=$credential->connect('runtime');$checked=0;$changed=[];
    foreach($snapshot['tables'] as $table=>$data){if(!preg_match('/\A[a-z0-9_]+\z/D',$table)){throw new RuntimeException();}foreach($data['rows'] as $row){$where=[];foreach(array_keys($row) as $column){if(!preg_match('/\A[a-z0-9_]+\z/D',$column)){throw new RuntimeException();}$where[]='`'.$column.'` <=> ?';}$q=$pdo->prepare('SELECT COUNT(*) FROM `'.$table.'` WHERE '.implode(' AND ',$where));$q->execute(array_values($row));++$checked;if((int)$q->fetchColumn()<1){$changed[$table]=($changed[$table]??0)+1;}}}
    echo json_encode(['snapshot_sha256'=>hash_file('sha256',$path),'original_rows_checked'=>$checked,'changed_or_missing_original_rows'=>$changed,'success'=>$changed===[]],JSON_THROW_ON_ERROR).PHP_EOL;exit($changed===[]?0:1);
}catch(Throwable){fwrite(STDERR,"Read-only M4 preservation verification unavailable.\n");exit(1);}
