<?php
declare(strict_types=1);
namespace HorseLane\Tests\Integration;
use HorseLane\Database\{Migration,Migrator};
use HorseLane\Identity\Maintenance;
use HorseLane\Tests\Support\DatabaseTestCase;

final class MaintenanceTest extends DatabaseTestCase
{
    public static function setUpBeforeClass():void{parent::setUpBeforeClass();(new Migrator(self::$pdo))->run(Migration::catalogue(dirname(__DIR__,2).'/database/migrations'));}
    public function testBoundedEphemeralSweepPreservesRecentAndUntypedFilesAndDomainRecords():void
    {
        $directory=sys_get_temp_dir().'/hl-maintenance-'.bin2hex(random_bytes(8));mkdir($directory,0700);$now=2000000000;$old=gmdate('Y-m-d H:i:s',$now-90000);$recent=gmdate('Y-m-d H:i:s',$now);
        $oldKey=hash('sha256',random_bytes(32));$newKey=hash('sha256',random_bytes(32));
        self::$pdo->beginTransaction();
        try{
            $q=self::$pdo->prepare('INSERT INTO authentication_rate_buckets(bucket_key,hits,expires_at) VALUES (?,1,?)');$q->execute([$oldKey,$old]);$q->execute([$newKey,$recent]);
            $accounts=(int)self::$pdo->query('SELECT COUNT(*) FROM accounts')->fetchColumn();$orgs=(int)self::$pdo->query('SELECT COUNT(*) FROM organisations')->fetchColumn();
            $aged=$directory.'/'.bin2hex(random_bytes(16)).'.json';$fresh=$directory.'/'.bin2hex(random_bytes(16)).'.json';$untyped=$directory.'/diagnostic.json';
            foreach([$aged,$fresh,$untyped] as $file){file_put_contents($file,'{}');}touch($aged,$now-90000);touch($fresh,$now);touch($untyped,$now-90000);
            // The shared test schema can contain more than one 100-row batch (for example
            // audit throttles). A particular random key need not occur in the first batch.
            $cutoff=gmdate('Y-m-d H:i:s',$now-86400);
            $count=self::$pdo->prepare('SELECT COUNT(*) FROM authentication_rate_buckets WHERE expires_at<?');$count->execute([$cutoff]);$remaining=(int)$count->fetchColumn();
            $batches=(int)ceil($remaining/100);
            for($batch=0;$batch<$batches;$batch++){
                Maintenance::sweep(self::$pdo,$directory,$now);
                $count->execute([$cutoff]);$after=(int)$count->fetchColumn();
                self::assertGreaterThan(0,$remaining-$after);self::assertLessThanOrEqual(100,$remaining-$after);$remaining=$after;
            }
            $q=self::$pdo->prepare('SELECT COUNT(*) FROM authentication_rate_buckets WHERE bucket_key=?');$q->execute([$oldKey]);self::assertSame(0,(int)$q->fetchColumn());$q->execute([$newKey]);self::assertSame(1,(int)$q->fetchColumn());
            self::assertFileDoesNotExist($aged);self::assertFileExists($fresh);self::assertFileExists($untyped);self::assertSame($accounts,(int)self::$pdo->query('SELECT COUNT(*) FROM accounts')->fetchColumn());self::assertSame($orgs,(int)self::$pdo->query('SELECT COUNT(*) FROM organisations')->fetchColumn());
        }finally{if(self::$pdo->inTransaction()){self::$pdo->rollBack();}foreach(glob($directory.'/*')?:[] as $file){unlink($file);}rmdir($directory);}
    }
}
