<?php
declare(strict_types=1);

use HorseLane\Core\Config;
use HorseLane\Database\Credentials;
require dirname(__DIR__).'/vendor/autoload.php';
require __DIR__.'/support/AvondaleStore.php';
require __DIR__.'/support/AvondaleSource.php';
require __DIR__.'/support/AvondaleBuild.php';
require __DIR__.'/support/AvondaleFiles.php';
require __DIR__.'/support/AvondaleCredentials.php';

try{
    $options=getopt('',['apply','rehearse','confirm:','source:']);$rehearse=isset($options['rehearse']);
    if(PHP_SAPI!=='cli'){throw new RuntimeException('CLI only.');}
    $config=Config::load(dirname(__DIR__));
    if($config->environment!=='local'||!$config->identityEnabled){throw new RuntimeException('Local identity runtime required.');}
    $settings=json_decode(file_get_contents($config->identityConfig),true,16,JSON_THROW_ON_ERROR);
    $credentials=Credentials::fromFile($settings['database_config']);AvondaleStore::guard($credentials);
    AvondaleCredentials::password($settings);
    $private=$config->privateRoot.'/avondale';$sourceRoot=$options['source']??$private.'/source';
    if(is_file($private.'/credential-update-pending.private.json')&&(json_decode(file_get_contents($private.'/credential-update-pending.private.json'),true,16,JSON_THROW_ON_ERROR)['state']??'')==='applying'){throw new RuntimeException('Inspect the incomplete credential update before a dataset reset.');}
    $realSource=realpath($sourceRoot);$privateBase=str_replace('\\','/',realpath($config->privateRoot));
    if($realSource===false||!str_starts_with(strtolower(str_replace('\\','/',$realSource)).'/',strtolower($privateBase).'/')){throw new RuntimeException('Extract the supplied source beneath the private runtime root.');}
    $source=AvondaleSource::load($realSource);
    if(!is_dir($private)&&!mkdir($private,0700)){throw new RuntimeException('Private fixture directory unavailable.');}
    $journal=$private.'/dataset.private.json';
    $state=is_file($journal)?json_decode(file_get_contents($journal),true,128,JSON_THROW_ON_ERROR):null;
    if($state===null){
        $state=['dataset'=>'avondale-v2','state'=>'prepared','created_at'=>gmdate('c'),'people'=>[],'row_ids'=>[],'tokens'=>[],'media'=>[],'source_hashes'=>[]];
        $support=['Ava Reed','Oliver Marsh','Emily Turner','Noah Lane','Isobel Green','Oscar Field','Grace Webb','Leo Harper','Amelia Brook','Arthur Wood','Freya Moss','George Dale','Evie Fox','Henry Birch','Alice Stone','Jack Meadow','Ruby West','Charlie Vale','Florence Ash','Harry North','Lily Shaw','Thomas Finch','Poppy Wells','William Hart'];
        $names=AvondaleSource::CAST;foreach($support as $n=>$name){$names['s'.str_pad((string)($n+1),2,'0',STR_PAD_LEFT)]=$name;}
        foreach($names as $key=>$name){$state['people'][$key]=['name'=>$name,'source_role'=>$source['cast'][$key][1]??(str_starts_with($key,'s')?'Fictional supporting member':array_search($key,$source['committee'],true))];}
    }
    if(($state['dataset']??'')!=='avondale-v2'||!in_array($state['state'],['prepared','complete'],true)){throw new RuntimeException('Inspect the private journal before recovery; incomplete reset is not automatically resumed.');}
    // Source files retain the author's exact text; application roles contain current arrangements only.
    $state['people']['c17']['source_role']='Helps Jade care for Chance';
    $hashes=[];$files=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($realSource,FilesystemIterator::SKIP_DOTS));foreach($files as $f){if($f->isLink()){throw new RuntimeException('Source links are forbidden.');}$relative=str_replace('\\','/',substr($f->getPathname(),strlen($realSource)+1));$hashes[$relative]=hash_file('sha256',$f->getPathname());}ksort($hashes);
    if($state['source_hashes']&&$state['source_hashes']!==$hashes){throw new RuntimeException('Supplied source changed; do not silently reinterpret the dataset.');}$state['source_hashes']=$hashes;
    $pdo=$credentials->connect('runtime');
    if((int)$pdo->query('SELECT @@port')->fetchColumn()!==3307||$pdo->query('SELECT DATABASE()')->fetchColumn()!=='horselane_dev'){throw new RuntimeException('Server identity mismatch.');}
    if((int)$pdo->query("SELECT GET_LOCK('horselane.avondale.reset',0)")->fetchColumn()!==1){throw new RuntimeException('Another Avondale operation holds the lock.');}
    $tables=AvondaleStore::snapshot($pdo);$foreign=AvondaleStore::foreignKeys($pdo);
    foreach($tables as $t=>$data){if(!str_contains($data['definition'],'ENGINE=InnoDB')){throw new RuntimeException('Only InnoDB tables are supported.');}}
    $accounts=[];$people=[];
    // Proven old milestone domains; unrelated .example or real accounts are NEVER a wildcard match.
    foreach($tables['accounts']['rows'] as $r){if(preg_match('/@m[23456]-uat\.example\z/D',$r['login_email_key'])||in_array($r['login_email_key'],array_column($state['people'],'email'),true)){$accounts[]=(int)$r['id'];$people[]=(int)$r['person_id'];}}
    if(isset($state['row_ids']['persons']['c08'])){$people[]=(int)$state['row_ids']['persons']['c08'];}
    $orgs=[];foreach($tables['organisations']['rows'] as $r){if(in_array((int)$r['created_by'],$accounts,true)){$orgs[]=(int)$r['id'];}}
    $plan=AvondaleStore::plan($tables,$foreign,$accounts,$people,$orgs);
    $summary=['target'=>'horselane_dev@127.0.0.1:3307','apply'=>isset($options['apply']),'synthetic_accounts'=>count($accounts),'synthetic_persons'=>count($people),'synthetic_organisations'=>count($orgs),'selected_rows'=>array_map('count',$plan),'preserved_rows'=>array_sum(array_map(fn($t)=>count($t['rows']),$tables))-array_sum(array_map('count',$plan))];
    AvondaleStore::write($private.'/reset-plan.private.json',$summary);AvondaleStore::write($journal,$state);
    if(!isset($options['apply'])&&!$rehearse){echo json_encode($summary,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;exit;}
    if(($options['confirm']??'')!=='horselane_dev'){throw new RuntimeException('Apply requires --confirm=horselane_dev.');}
    if(!is_file($private.'/investigation.private.json')||!is_file($private.'/reviewed-plan.private.json')){throw new RuntimeException('Pre-deletion investigation and reviewed plan required.');}
    $review=json_decode(file_get_contents($private.'/reviewed-plan.private.json'),true,16,JSON_THROW_ON_ERROR);
    if(($review['target']??'')!==$summary['target']||($review['source_hashes']??[])!==$hashes){throw new RuntimeException('Review target/source mismatch.');}
    $backup=$config->privateRoot.'/backups/avondale-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(3));
    if(!mkdir($backup,0700,true)){throw new RuntimeException('Backup directory unavailable.');}
    $state['obsolete_files']=array_replace($state['obsolete_files']??[],AvondaleFiles::candidates($config->privateRoot,$tables,$plan));
    foreach(glob($config->privateRoot.'/delivery/*.json') as $file){$data=json_decode(file_get_contents($file),true);if(preg_match('/@m[23456]-uat\.example\z/D',$data['recipient']??'')){$state['obsolete_files']['delivery/'.basename($file)]=['sha256'=>hash_file('sha256',$file),'kind'=>'delivery'];}}
    AvondaleFiles::backup($config->privateRoot,$backup,$state['obsolete_files']);
    AvondaleStore::write($backup.'/database.private.json',['database'=>$credentials->database,'port'=>3307,'created_at'=>gmdate('c'),'tables'=>$tables,'plan'=>$plan]);
    $restore=json_decode(file_get_contents($backup.'/database.private.json'),true,512,JSON_THROW_ON_ERROR);
    if($restore['tables']!==$tables||$restore['plan']!==$plan){throw new RuntimeException('Backup round-trip mismatch.');}
    $mediaRoot=$config->privateRoot.'/media/local';$mediaBackups=[];
    foreach(['media','care-documents','documents','diary-pdf'] as $dir){$base=$config->privateRoot.'/'.$dir;if(!is_dir($base)){continue;}$iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base,FilesystemIterator::SKIP_DOTS));foreach($iterator as $f){if($f->isLink()){throw new RuntimeException('Runtime link encountered; inspect privately.');}$relative=$dir.'/'.str_replace('\\','/',substr($f->getPathname(),strlen($base)+1));$dest=$backup.'/'.$relative;if(!is_dir(dirname($dest))){mkdir(dirname($dest),0700,true);}if(!copy($f->getPathname(),$dest)||hash_file('sha256',$dest)!==hash_file('sha256',$f->getPathname())){throw new RuntimeException('Media backup verification failed.');}$mediaBackups[$relative]=hash_file('sha256',$dest);}}
    // Back up original login guides/manifests before replacing their private launch references.
    foreach(glob($config->privateRoot.'/*uat*') as $path){if(is_file($path)){copy($path,$backup.'/'.basename($path));}}
    AvondaleStore::write($backup.'/dataset.private.json',$state);
    $manifest=['database_sha256'=>hash_file('sha256',$backup.'/database.private.json'),'media'=>$mediaBackups,'source_hashes'=>$hashes];AvondaleStore::write($backup.'/manifest.private.json',$manifest);
    // Restore rehearsal on the authorised synthetic rows only. No DDL, commit or other database.
    $pdo->beginTransaction();$pdo->exec('SET SESSION foreign_key_checks=0');
    try{
        AvondaleStore::delete($pdo,$tables,$plan);
        foreach($plan as $table=>$keys){$generated=array_column(array_filter($tables[$table]['columns'],fn($c)=>str_contains($c['Extra'],'GENERATED')),'Field');foreach($tables[$table]['rows'] as $row){if(!isset($keys[AvondaleStore::rowKey($row,$tables[$table]['keys'])])){continue;}$row=array_diff_key($row,array_flip($generated));$q=$pdo->prepare("INSERT INTO `$table` (`".implode('`,`',array_keys($row)).'`) VALUES ('.implode(',',array_fill(0,count($row),'?')).')');$q->execute(array_values($row));}}
        AvondaleStore::verifyForeignKeys($pdo,$foreign);AvondaleStore::preserve($pdo,$tables,[]);
    }finally{$pdo->rollBack();$pdo->exec('SET SESSION foreign_key_checks=1');}
    $manifest['restore_rehearsal']='passed; exact original rows restored in transaction and rolled back';AvondaleStore::write($backup.'/manifest.private.json',$manifest);
    $state=AvondaleCredentials::prepare($state,$settings);
    $state['state']='applying';$state['backup']=$backup;$state['reset_date']=(new DateTimeImmutable('now',new DateTimeZone('Europe/London')))->format('Y-m-d');if(!$rehearse){AvondaleStore::write($journal,$state);}
    $pdo->beginTransaction();
    try{
        // Lock all current rows/gaps before comparison; abort if anything changed since backup.
        foreach($tables as $t=>$data){$pdo->query("SELECT * FROM `$t` FOR UPDATE")->fetchAll();}
        if(AvondaleStore::snapshot($pdo)!==$tables){throw new RuntimeException('Concurrent change since backup.');}
        $pdo->exec('SET SESSION foreign_key_checks=0');AvondaleStore::delete($pdo,$tables,$plan);
        $build=new AvondaleBuild($pdo,$state,$source,$realSource,$mediaRoot);$ids=$build->run();
        $fkCount=AvondaleStore::verifyForeignKeys($pdo,$foreign);$protected=AvondaleStore::preserve($pdo,$tables,$plan);
        require __DIR__.'/support/AvondaleVerify.php';$checks=AvondaleVerify::database($pdo,$state,$ids,$mediaRoot);
        $pdo->exec('SET SESSION foreign_key_checks=1');
        if($rehearse){
            $password=AvondaleCredentials::password($settings);$emails=AvondaleCredentials::emails($state['people']);
            foreach($ids['accounts'] as $key=>$id){$q=$pdo->prepare('SELECT login_email,password_hash FROM accounts WHERE id=?');$q->execute([$id]);$row=$q->fetch();if($row['login_email']!==$emails[$key]||!\HorseLane\Identity\Passwords::verify($password,$row['password_hash'])){throw new RuntimeException('Rehearsed reset changed credential convention.');}}
            $pdo->rollBack();$restored=AvondaleStore::preserve($pdo,$tables,[]);
            AvondaleStore::write($private.'/credential-reset-rehearsal.private.json',['success'=>true,'checks'=>$checks,'foreign_keys'=>$fkCount,'original_rows_restored'=>$restored,'accounts'=>count($ids['accounts']),'backup'=>$backup,'verified_at'=>gmdate('c')]);
            echo json_encode(['success'=>true,'rehearsed'=>true,'accounts'=>count($ids['accounts']),'checks'=>$checks,'all_original_rows_restored'=>true,'credentials_printed'=>false]).PHP_EOL;exit;
        }
        // Journal exact pending IDs before committing. A process interruption must be inspected, never replayed.
        $state['ids']=$ids;AvondaleStore::write($journal,$state);$pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction()){$pdo->rollBack();}$pdo->exec('SET SESSION foreign_key_checks=1');if(!$rehearse){$state['state']='prepared';AvondaleStore::write($journal,$state);}throw $e;}
    $state['state']='complete';$state['completed_at']=gmdate('c');$state['verification']=['foreign_keys'=>$fkCount,'protected_rows'=>$protected,'checks'=>$checks];AvondaleStore::write($journal,$state);
    $state['obsolete_files_removed']=AvondaleFiles::clean($pdo,$config->privateRoot,$state['obsolete_files']);
    // Remove ONLY files represented by removed synthetic metadata and now unreferenced. Uncertain orphans stay.
    $removed=[];foreach($tables['record_media']['rows'] as $r){if(isset($plan['record_media'][AvondaleStore::rowKey($r,$tables['record_media']['keys'])])){$q=$pdo->prepare('SELECT COUNT(*) FROM record_media WHERE id=?');$q->execute([$r['id']]);if((int)$q->fetchColumn()===0){foreach(['primary','card'] as $size){$file=$mediaRoot.'/'.$r['id'].'-'.$size.'.jpg';if(is_file($file)){unlink($file);$removed[]=basename($file);}}}}}
    $state['removed_media']=$removed;AvondaleStore::write($journal,$state);
    require __DIR__.'/support/AvondaleGuide.php';AvondaleGuide::write($config->privateRoot,$state);
    echo json_encode(['success'=>true,'target'=>$summary['target'],'named_characters'=>25,'horses'=>22,'members'=>40,'principal_logins'=>8,'checks'=>$checks,'foreign_keys'=>$fkCount,'protected_rows'=>$protected,'backup'=>$backup,'login_reference'=>$private.'/logins.private.html','credentials_printed'=>false],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;
}catch(Throwable $e){
    if(isset($private)&&is_dir($private)){file_put_contents($private.'/last-error.private.log',get_class($e).': '.$e->getMessage().PHP_EOL.$e->getTraceAsString(),LOCK_EX);}
    fwrite(STDERR,'Avondale reset stopped ('.get_class($e).'). Inspect private avondale/last-error.private.log and journal; no blind retry or reset. No credentials printed.'.PHP_EOL);exit(1);
}finally{if(isset($pdo)){$pdo->query("SELECT RELEASE_LOCK('horselane.avondale.reset')");}}
