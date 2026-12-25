<?php
declare(strict_types=1);
// Owner-authorised synthetic display-label corrections only. No reset, new accounts or permissions.
use HorseLane\Core\Config;
use HorseLane\Database\Credentials;
require dirname(__DIR__).'/vendor/autoload.php';
require_once __DIR__.'/support/LegacyUatGuard.php';
LegacyUatGuard::check(\HorseLane\Core\Config::load(dirname(__DIR__))->privateRoot);
try{
    if(PHP_SAPI!=='cli'){throw new RuntimeException();}$config=Config::load(dirname(__DIR__));if($config->environment!=='local'){throw new RuntimeException();}
    $settings=json_decode(file_get_contents($config->identityConfig),true,16,JSON_THROW_ON_ERROR);$credentials=Credentials::fromFile($settings['database_config']);
    if($credentials->environment!=='dev'||$credentials->database!=='horselane_dev'||$credentials->host!=='127.0.0.1'||$credentials->port!==3307){throw new RuntimeException();}$pdo=$credentials->connect('runtime');
    $base=json_decode(file_get_contents($config->privateRoot.'/m3-uat-accounts.private.json'),true,32,JSON_THROW_ON_ERROR);$cases=json_decode(file_get_contents($config->privateRoot.'/m3-uat-scenarios.private.json'),true,32,JSON_THROW_ON_ERROR);if($base['state']!=='complete'||$cases['state']!=='complete'){throw new RuntimeException();}
    $plan=[];$skipped=0;
    $propose=static function(string $table,int $id,string $column,string $expected,string $replacement)use($pdo,&$plan,&$skipped):void{
        if($expected===$replacement){return;}$q=$pdo->prepare('SELECT * FROM '.$table.' WHERE id=?');$q->execute([$id]);$row=$q->fetch();if(!$row||$row[$column]!==$expected){$skipped++;return;}$plan[]=['table'=>$table,'id'=>$id,'column'=>$column,'before'=>$expected,'after'=>$replacement,'snapshot'=>$row];
    };
    foreach(['owner'=>'Alex Morgan','personal'=>'Emma Carter','borrower'=>'Sophie Bennett','manager'=>'Daniel Reed'] as $role=>$name){$q=$pdo->prepare('SELECT person_id FROM accounts WHERE login_email_key=?');$q->execute([$base['accounts'][$role]['email']]);$id=$q->fetchColumn();if(!$id){throw new RuntimeException();}$propose('persons',(int)$id,'display_name',$base['accounts'][$role]['name'],$name);}
    $oak=(int)$base['organisations']['oakbrook'];$river=(int)$base['organisations']['rivergate'];
    $propose('organisations',$oak,'name','Oakbrook Livery — fictional M3','Oakbrook Livery');$propose('organisations',$river,'name','Rivergate Yard — fictional M3','Rivergate Equestrian');
    foreach(['personal'=>['Bracken — independent UAT','Bracken'],'established_share'=>['Alder — established loan','Alder'],'pending_share'=>['Rowan — pending loan','Rowan'],'link_personal'=>['Hazel — association UAT','Hazel']] as $key=>[$old,$new]){$propose('personal_horses',(int)$cases[$key],'name',$old,$new);}
    foreach(['quota'=>['UAT £0 resident','Merlin','UAT £0 resident customer (no account)','Alex Morgan'],'quota_trial'=>['UAT Quota trial','Poppy','UAT Quota trial customer (no account)','Lucy Wilson'],'terms'=>['UAT Terms trial','Hugo','UAT Terms trial customer (no account)','Thomas Bennett'],'transfer'=>['UAT Transfer trial','Finn','UAT Transfer trial customer (no account)','Olivia Turner'],'link'=>['Hazel — association UAT','Hazel','UAT Hazel customer (no account)','Alex Morgan']] as $key=>[$old,$new,$oldCustomer,$newCustomer]){
        $id=(int)($key==='link'?$cases['link_local']:$cases['horses'][$key]);$q=$pdo->prepare('SELECT organisation_id,contact_id FROM organisation_horses WHERE id=?');$q->execute([$id]);$h=$q->fetch();if(!$h||(int)$h['organisation_id']!==$oak){throw new RuntimeException();}
        $propose('organisation_horses',$id,'name',$old,$new);$propose('contacts',(int)$h['contact_id'],'name',$oldCustomer,$newCustomer);
        if(isset($cases['stays'][$key])){$propose('horse_residencies',(int)$cases['stays'][$key],'horse_name',$old,$new);}
    }
    // Correct only the first seed version. Owner-created versions and agreed terms are untouched.
    foreach(['quota'=>'Retired and yard horses','terms'=>'Assisted DIY','transfer'=>'Part livery','destination'=>'Full livery'] as $key=>$name){$q=$pdo->prepare('SELECT id FROM livery_package_versions WHERE organisation_id=? AND package_id=? AND version=1');$q->execute([$oak,$cases['packages'][$key]]);$id=$q->fetchColumn();if($id){$propose('livery_package_versions',(int)$id,'name','UAT '.$key,$name);}}
    foreach([[$base['personal_horses']['willow'],'Home Paddock (private)','Home Paddock'],[$base['personal_horses']['juniper'],'Fern Hollow — non-HorseLane yard','Fern Hollow Livery'],[$cases['personal'],'UAT private paddock','Orchard Paddock']] as [$horse,$old,$new]){$q=$pdo->prepare('SELECT location_id FROM personal_horse_stays WHERE horse_id=? ORDER BY id LIMIT 1');$q->execute([$horse]);$id=$q->fetchColumn();if($id){$propose('personal_horse_locations',(int)$id,'name',$old,$new);}}
    // These are the first three records created in the initially empty seeded yard.
    $q=$pdo->prepare('SELECT contact_id FROM organisation_horses WHERE organisation_id=? ORDER BY id LIMIT 3');$q->execute([$oak]);$initial=$q->fetchAll(PDO::FETCH_COLUMN);
    foreach([0=>['Yard-owned horses (no account)','Alex Morgan'],1=>['Unregistered livery customer','Emma Carter'],2=>['Another unregistered customer','Laura James']] as $index=>[$old,$new]){if(isset($initial[$index])){$propose('contacts',(int)$initial[$index],'name',$old,$new);}}
    $q=$pdo->prepare('SELECT contact_id FROM organisation_horses WHERE organisation_id=? ORDER BY id LIMIT 1');$q->execute([$river]);$id=$q->fetchColumn();if($id){$propose('contacts',(int)$id,'name','Rivergate unregistered customer','Emma Carter');}
    $q=$pdo->prepare('SELECT id FROM contacts WHERE organisation_id=? AND email=? ORDER BY id LIMIT 1');$q->execute([$oak,$base['accounts']['manager']['email']]);$id=$q->fetchColumn();if($id){$propose('contacts',(int)$id,'name',$base['accounts']['manager']['name'],'Daniel Reed');}
    foreach([['co_owner','Unregistered co-owner','Helen Foster'],['loan',$base['accounts']['borrower']['name'],'Sophie Bennett']] as [$kind,$old,$new]){$q=$pdo->prepare('SELECT id FROM horse_shares WHERE horse_id=? AND kind=? ORDER BY id LIMIT 1');$q->execute([$base['personal_horses']['juniper'],$kind]);$id=$q->fetchColumn();if($id){$propose('horse_shares',(int)$id,'party_name',$old,$new);}}
    foreach([$cases['established_share']=>['Alex fictional','Alex Morgan'],$cases['pending_share']=>['Sam fictional','Sophie Bennett']] as $horse=>[$old,$new]){$q=$pdo->prepare('SELECT id FROM horse_shares WHERE horse_id=? AND party_name=?');$q->execute([$horse,$old]);foreach($q->fetchAll(PDO::FETCH_COLUMN) as $id){$propose('horse_shares',(int)$id,'party_name',$old,$new);}}
    // Explicit owner approval supersedes the earlier preservation hold for this one display label.
    if(in_array('--rename-current-terms',$argv,true)){$q=$pdo->prepare('SELECT v.id,v.name,v.version FROM livery_packages p JOIN livery_package_versions v ON v.id=p.current_version_id WHERE p.organisation_id=? AND p.id=?');$q->execute([$oak,$cases['packages']['terms']]);$v=$q->fetch();if($v&&$v['name']==='UAT terms'&&(int)$v['version']===2){$propose('livery_package_versions',(int)$v['id'],'name','UAT terms','Assisted DIY');}}
    echo 'Eligible exact-match synthetic label changes: '.count($plan).'; protected/already changed values skipped: '.$skipped.PHP_EOL;
    if(!in_array('--apply',$argv,true)){exit(0);}
    $backup=$config->privateRoot.'/m3-label-backup-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(3)).'.private.json';$f=fopen($backup,'xb');if(!$f){throw new RuntimeException();}fwrite($f,json_encode(['plan'=>$plan,'created_at'=>gmdate('c')],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));fclose($f);
    $pdo->beginTransaction();try{foreach($plan as $change){$lock=$pdo->prepare('SELECT * FROM '.$change['table'].' WHERE id=? FOR UPDATE');$lock->execute([$change['id']]);if($lock->fetch()!==$change['snapshot']){throw new RuntimeException();}$q=$pdo->prepare('UPDATE '.$change['table'].' SET '.$change['column'].'=?'.(in_array($change['table'],['personal_horses','organisation_horses'],true)?',version=version+1':'').' WHERE id=? AND BINARY '.$change['column'].'=BINARY ?');$q->execute([$change['after'],$change['id'],$change['before']]);if($q->rowCount()!==1){throw new RuntimeException();}}$pdo->commit();}catch(Throwable $e){$pdo->rollBack();throw $e;}
    echo 'Applied display labels only. Protected recovery metadata: '.$backup.PHP_EOL;
}catch(Throwable){fwrite(STDERR,"Synthetic label correction stopped without reset. Requires canonical local dev configuration and complete M3 seed manifests.\n");exit(1);}
