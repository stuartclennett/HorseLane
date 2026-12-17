<?php
declare(strict_types=1);
// Protected, read-only recovery evidence before additive local development migrations.
use HorseLane\Core\Config;
use HorseLane\Database\Credentials;
require dirname(__DIR__).'/vendor/autoload.php';
try{
    if(PHP_SAPI!=='cli'||!in_array('--dev',$argv,true)){throw new RuntimeException('Use --dev for an authorised local snapshot.');}
    $config=Config::load(dirname(__DIR__));if($config->environment!=='local'){throw new RuntimeException('Local development only.');}
    $settings=json_decode((string)file_get_contents($config->identityConfig),true,16,JSON_THROW_ON_ERROR);
    $credentials=Credentials::fromFile($settings['database_config']);
    if($credentials->database!=='horselane_dev'||$credentials->host!=='127.0.0.1'||$credentials->port!==3307){throw new RuntimeException('Development target rejected.');}
    $pdo=$credentials->connect('runtime');$snapshot=['schema'=>$credentials->database,'created'=>gmdate('c'),'tables'=>[]];
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');$pdo->beginTransaction();
    foreach($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table){if(!preg_match('/\A[a-z0-9_]+\z/D',$table)){throw new RuntimeException('Invalid table identifier.');}$snapshot['tables'][$table]=['definition'=>$pdo->query('SHOW CREATE TABLE `'.$table.'`')->fetch(PDO::FETCH_NUM)[1],'rows'=>$pdo->query('SELECT * FROM `'.$table.'`')->fetchAll()];}$pdo->commit();
    $directory=$config->privateRoot.'/backups';if(!is_dir($directory)&&!mkdir($directory,0700,true)){throw new RuntimeException('Backup directory unavailable.');}
    $path=$directory.'/m4-before-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)).'.json';if(file_put_contents($path,json_encode($snapshot,JSON_THROW_ON_ERROR),LOCK_EX)===false){throw new RuntimeException('Snapshot failed.');}
    echo 'Protected dev snapshot created; tables: '.count($snapshot['tables']).'; SHA256: '.hash_file('sha256',$path).PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,'Protected snapshot failed ('.get_class($e).'); no migration should follow.'.PHP_EOL);exit(1);}
