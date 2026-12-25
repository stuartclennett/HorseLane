<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/vendor/autoload.php';
require dirname(__DIR__,2).'/bin/support/AvondaleStore.php';
$config=HorseLane\Core\Config::load(dirname(__DIR__,2));if(PHP_SAPI!=='cli'||$config->environment!=='local'){throw new RuntimeException('Local read-only verification only.');}
$settings=json_decode(file_get_contents($config->identityConfig),true);$credentials=HorseLane\Database\Credentials::fromFile($settings['database_config']);AvondaleStore::guard($credentials);$pdo=$credentials->connect('runtime');$tables=AvondaleStore::snapshot($pdo);
// Normal sign-in/GET navigation updates only these operational records.
foreach(['authentication_sessions','authentication_rate_buckets','identity_audit_events','account_workspace_preferences'] as $table){unset($tables[$table]);}
$hashes=[];foreach($tables as $name=>$data){$hashes['table/'.$name]=hash('sha256',serialize($data['rows']));}
foreach(glob($config->privateRoot.'/media/local/*') as $file){if(is_file($file)){$hashes['media/'.basename($file)]=hash_file('sha256',$file);}}
$hashes['dataset-journal']=hash_file('sha256',$config->privateRoot.'/avondale/dataset.private.json');$path=$config->privateRoot.'/avondale/record-list-preservation.private.json';
if(in_array('--snapshot',$argv,true)){AvondaleStore::write($path,$hashes);echo 'Read-only preservation baseline recorded.'.PHP_EOL;}
else{$before=json_decode(file_get_contents($path),true);if($before!==$hashes){throw new RuntimeException('Business data or media changed.');}echo json_encode(['success'=>true,'unchanged_groups'=>count($hashes),'business_records_media_journal_preserved'=>true]).PHP_EOL;}
