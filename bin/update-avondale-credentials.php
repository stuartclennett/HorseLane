<?php
declare(strict_types=1);

use HorseLane\Core\Config;
use HorseLane\Database\Credentials;
use HorseLane\Identity\{IdentityRuntime,Passwords};
require dirname(__DIR__).'/vendor/autoload.php';
require __DIR__.'/support/AvondaleStore.php';
require __DIR__.'/support/AvondaleCredentials.php';
require __DIR__.'/support/AvondaleGuide.php';

try{
    if(PHP_SAPI!=='cli'){throw new RuntimeException('CLI only.');}
    $options=getopt('',['apply','verify','confirm:']);$config=Config::load(dirname(__DIR__));
    if($config->environment!=='local'||!$config->identityEnabled){throw new RuntimeException('Local identity runtime required.');}
    $settings=json_decode(file_get_contents($config->identityConfig),true,16,JSON_THROW_ON_ERROR);
    $credentials=Credentials::fromFile($settings['database_config']);AvondaleStore::guard($credentials);$pdo=$credentials->connect('runtime');
    if((int)$pdo->query('SELECT @@port')->fetchColumn()!==3307){throw new RuntimeException('Server target mismatch.');}
    $private=$config->privateRoot.'/avondale';$journal=$private.'/dataset.private.json';
    $state=json_decode(file_get_contents($journal),true,128,JSON_THROW_ON_ERROR);
    if(($state['dataset']??'')!=='avondale-v2'||($state['state']??'')!=='complete'||count($state['ids']['accounts']??[])!==48){throw new RuntimeException('Complete Avondale dataset required.');}
    $emails=AvondaleCredentials::emails($state['people']);
    $marks=implode(',',array_fill(0,count($state['ids']['accounts']),'?'));$accountIds=array_values($state['ids']['accounts']);
    $q=$pdo->prepare("SELECT a.*,p.public_id FROM accounts a JOIN persons p ON p.id=a.person_id WHERE a.id IN ($marks) ORDER BY a.id");$q->execute($accountIds);$rows=array_column($q->fetchAll(),null,'id');
    foreach($state['ids']['accounts'] as $key=>$id){$row=$rows[$id]??null;if(!$row||$row['status']!=='active'||(int)$row['person_id']!==(int)$state['ids']['persons'][$key]||!hash_equals($state['tokens']['person/'.$key],$row['public_id'])||$row['login_email_key']!==$state['people'][$key]['email']||!str_ends_with($row['login_email_key'],'@avondale.example')){throw new RuntimeException('Fixture identity changed; uncertain account retained.');}
        $q=$pdo->prepare('SELECT id FROM accounts WHERE login_email_key=? AND id<>?');$q->execute([$emails[$key],$id]);if($q->fetchColumn()!==false){throw new RuntimeException('Requested address is occupied; no account is reassigned.');}
    }
    if(isset($options['verify'])){
        $password=AvondaleCredentials::password($settings);$runtime=IdentityRuntime::load($config);$sessions=0;
        foreach($state['ids']['accounts'] as $key=>$id){if($rows[$id]['login_email']!==$emails[$key]||!Passwords::verify($password,$rows[$id]['password_hash'])||Passwords::needsRehash($rows[$id]['password_hash'])){throw new RuntimeException('Credential convention mismatch.');}
            foreach(['my','app'] as $surface){$ref=$runtime->identity->authenticate($emails[$key],$password,$surface,'127.0.0.1');if(!is_string($ref)){throw new RuntimeException('Demonstration authentication failed.');}try{$actor=$runtime->identity->accountForSession($ref,$surface);if((int)($actor['account_id']??0)!==(int)$id){throw new RuntimeException('Authentication identity mismatch.');}++$sessions;}finally{$runtime->identity->logout($ref,$surface);}}
        }
        AvondaleStore::write($private.'/credential-authentication.private.json',['success'=>true,'accounts'=>count($rows),'portal_authentications'=>$sessions,'verified_at'=>gmdate('c'),'policy'=>'existing validation and Argon2id']);
        echo json_encode(['success'=>true,'accounts_authenticated'=>count($rows),'portal_authentications'=>$sessions,'credentials_printed'=>false]).PHP_EOL;exit;
    }
    if(!isset($options['apply'])){echo json_encode(['target'=>'horselane_dev@127.0.0.1:3307','accounts'=>count($rows),'unique_first_names'=>count(array_unique(array_map(fn($e)=>strtok($e,'@'),$emails))),'no_database_changes'=>true,'private_password_configured'=>isset($settings[AvondaleCredentials::SETTING])]).PHP_EOL;exit;}
    if(($options['confirm']??'')!=='horselane_dev'){throw new RuntimeException('Apply requires --confirm=horselane_dev.');}
    if((int)$pdo->query("SELECT GET_LOCK('horselane.avondale.reset',0)")->fetchColumn()!==1){throw new RuntimeException('Another fixture operation is active.');}
    $pending=$private.'/credential-update-pending.private.json';if(is_file($pending)&&json_decode(file_get_contents($pending),true)['state']==='applying'){throw new RuntimeException('Inspect the incomplete credential update before recovery.');}
    $backup=$config->privateRoot.'/backups/avondale-credentials-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(3));if(!mkdir($backup,0700,true)){throw new RuntimeException('Private backup unavailable.');}
    $tables=AvondaleStore::snapshot($pdo);AvondaleStore::write($backup.'/database.private.json',$tables);
    if(json_decode(file_get_contents($backup.'/database.private.json'),true,512,JSON_THROW_ON_ERROR)!==$tables){throw new RuntimeException('Backup round-trip mismatch.');}
    $files=[$config->identityConfig,$journal,$config->privateRoot.'/uat-profiles.private.json',$private.'/logins.private.html',$config->privateRoot.'/m5-follow-up.html',...glob($config->privateRoot.'/*uat*.html')];
    $manifest=['database_sha256'=>hash_file('sha256',$backup.'/database.private.json'),'files'=>[]];
    foreach(array_unique($files) as $file){if(!is_file($file)){continue;}$dest=$backup.'/'.basename($file);if(!copy($file,$dest)||!hash_equals(hash_file('sha256',$file),hash_file('sha256',$dest))){throw new RuntimeException('Private reference backup failed.');}$manifest['files'][basename($file)]=hash_file('sha256',$dest);}
    AvondaleStore::write($backup.'/manifest.private.json',$manifest);
    if(!array_key_exists(AvondaleCredentials::SETTING,$settings)){$settings[AvondaleCredentials::SETTING]=AvondaleCredentials::generate();AvondaleStore::write($config->identityConfig,$settings);}
    $next=AvondaleCredentials::prepare($state,$settings);$password=AvondaleCredentials::password($settings);$expected=$tables;$changed=[];$stamp=gmdate('Y-m-d H:i:s').'.000000';
    AvondaleStore::write($pending,['state'=>'applying','backup'=>$backup,'prepared_at'=>gmdate('c')]);
    $pdo->beginTransaction();
    try{
        foreach($tables as $t=>$data){$pdo->query("SELECT * FROM `$t` FOR UPDATE")->fetchAll();}if(AvondaleStore::snapshot($pdo)!==$tables){throw new RuntimeException('Concurrent change after backup.');}
        foreach($next['ids']['accounts'] as $key=>$id){$old=$rows[$id];$target=$next['people'][$key];
            if(Passwords::verify($password,$old['password_hash'])&&!Passwords::needsRehash($old['password_hash'])){$target['password_hash']=$old['password_hash'];$next['people'][$key]['password_hash']=$old['password_hash'];}
            if($old['login_email']===$target['email']&&$old['password_hash']===$target['password_hash']){continue;}$changed[$id]=['person_id'=>(int)$old['person_id'],'old_email'=>$old['login_email'],'email'=>$target['email'],'hash'=>$target['password_hash']];
            $pdo->prepare('UPDATE accounts SET login_email=?,login_email_key=?,password_hash=?,auth_version=auth_version+1 WHERE id=?')->execute([$target['email'],$target['email'],$target['password_hash'],$id]);
            foreach($expected['accounts']['rows'] as &$r){if((int)$r['id']===(int)$id){$r['login_email']=$r['login_email_key']=$target['email'];$r['password_hash']=$target['password_hash'];++$r['auth_version'];}}unset($r);
        }
        foreach(['authentication_sessions','account_challenges'] as $table){foreach($expected[$table]['rows'] as &$r){if(!isset($changed[(int)$r['account_id']])){continue;}$column=$table==='authentication_sessions'?'revoked_at':'expires_at';if(($table==='authentication_sessions'&&$r[$column]===null)||($table==='account_challenges'&&$r[$column]>$stamp)){$r[$column]=$stamp;$pdo->prepare("UPDATE `$table` SET `$column`=? WHERE id=?")->execute([$stamp,$r['id']]);}}unset($r);}
        $byPerson=[];foreach($changed as $value){$byPerson[$value['person_id']]=$value;}
        foreach($expected['persons']['rows'] as &$r){$change=$byPerson[(int)$r['id']]??null;$profile=json_decode($r['profile_json']??'{}',true);if($change&&($profile['email']??null)===$change['old_email']){$profile['email']=$change['email'];$r['profile_json']=json_encode($profile,JSON_THROW_ON_ERROR);++$r['profile_revision'];$pdo->prepare('UPDATE persons SET profile_json=?,profile_revision=? WHERE id=?')->execute([$r['profile_json'],$r['profile_revision'],$r['id']]);}}unset($r);
        $links=array_column($tables['contact_links']['rows'],null,'id');$orgs=array_values($state['ids']['organisations']);
        foreach($expected['contacts']['rows'] as &$r){$link=$links[$r['active_link_id']??0]??null;$change=$link?($byPerson[(int)$link['person_id']]??null):null;if(!$change||$link['ends_at']!==null||(int)$link['contact_id']!==(int)$r['id']||!in_array((int)$r['organisation_id'],$orgs,true)||$r['email']!==$change['old_email']){continue;}$r['email']=$change['email'];++$r['profile_revision'];$profile=json_decode($r['profile_json']??'{}',true);if(($profile['email']??null)===$change['old_email']){$profile['email']=$change['email'];$r['profile_json']=json_encode($profile,JSON_THROW_ON_ERROR);}$pdo->prepare('UPDATE contacts SET email=?,profile_json=?,profile_revision=? WHERE id=?')->execute([$r['email'],$r['profile_json'],$r['profile_revision'],$r['id']]);}unset($r);
        $preserved=AvondaleStore::preserve($pdo,$expected,[]);$fk=AvondaleStore::verifyForeignKeys($pdo,AvondaleStore::foreignKeys($pdo));$pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction()){$pdo->rollBack();}AvondaleStore::write($pending,['state'=>'rolled-back','backup'=>$backup]);throw $e;}
    $next['credential_update']=['at'=>gmdate('c'),'backup'=>$backup,'changed_accounts'=>count($changed)];AvondaleStore::write($journal,$next);AvondaleGuide::write($config->privateRoot,$next);
    AvondaleStore::write($pending,['state'=>'complete','backup'=>$backup,'changed_accounts'=>count($changed),'all_rows_compared'=>$preserved,'foreign_keys'=>$fk]);
    echo json_encode(['success'=>true,'accounts_updated'=>count($changed),'all_rows_compared'=>$preserved,'foreign_keys'=>$fk,'backup'=>$backup,'private_login_reference'=>$private.'/logins.private.html','credentials_printed'=>false]).PHP_EOL;
}catch(Throwable $e){if(isset($private)&&is_dir($private)){file_put_contents($private.'/credential-error.private.log',get_class($e).': '.$e->getMessage().PHP_EOL.$e->getTraceAsString(),LOCK_EX);}fwrite(STDERR,'Avondale credential maintenance stopped; inspect private credential diagnostics. No credentials printed.'.PHP_EOL);exit(1);}
finally{if(isset($pdo)){$pdo->query("SELECT RELEASE_LOCK('horselane.avondale.reset')");}}
