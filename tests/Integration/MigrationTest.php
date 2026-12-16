<?php
declare(strict_types=1);

namespace HorseLane\Tests\Integration;

use HorseLane\Database\{Migration, Migrator};
use HorseLane\Tests\Support\DatabaseTestCase;
use RuntimeException;

final class MigrationTest extends DatabaseTestCase
{
    private function catalogue(): array
    {
        return Migration::catalogue(dirname(__DIR__, 2) . '/database/migrations');
    }
    public function testRegisteredNameMigrationPreservesExistingStableNames():void
    {
        $tables=['personal_horses'=>'name_probe_personal','organisation_horses'=>'name_probe_organisation'];
        try{
            foreach($tables as $table){self::$pdo->exec('CREATE TABLE '.$table.' (id INT PRIMARY KEY,name VARCHAR(120) NOT NULL) ENGINE=InnoDB');self::$pdo->prepare('INSERT INTO '.$table.' VALUES (?,?)')->execute([42,'Willow']);}
            foreach(require dirname(__DIR__,2).'/database/migrations/0006_horse_registered_names.php' as $sql){self::$pdo->exec(str_replace(array_keys($tables),array_values($tables),$sql));}
            foreach($tables as $table){$row=self::$pdo->query('SELECT * FROM '.$table)->fetch();self::assertSame(42,$row['id']);self::assertSame('Willow',$row['name']);self::assertNull($row['registered_name']);}
        }finally{foreach($tables as $table){self::$pdo->exec('DROP TABLE IF EXISTS '.$table);}}
    }

    public function testMigrationHistoryIsInnoDbAndRerunIsIdempotent(): void
    {
        $runner = new Migrator(self::$pdo);
        $runner->run($this->catalogue());
        self::assertSame([], $runner->run($this->catalogue()));
        self::assertSame('InnoDB', self::$pdo->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='schema_migrations'")->fetchColumn());
        self::assertSame('applied', $runner->status()['0001_create_migration_history']['status']);
    }

    public function testModifiedAppliedMigrationIsRefused(): void
    {
        $catalogue = $this->catalogue();
        (new Migrator(self::$pdo))->run($catalogue);
        $catalogue[0] = new Migration($catalogue[0]->version, str_repeat('f', 64), $catalogue[0]->statements);
        $this->expectException(RuntimeException::class);
        (new Migrator(self::$pdo))->run($catalogue);
    }

    public function testIndependentConnectionCannotRunWhileLockIsHeld(): void
    {
        $other = self::$credentials->connect('test');
        $other->query("SELECT GET_LOCK('horselane:migrate:horselane_test',0)");
        try {
            try {
                (new Migrator(self::$pdo))->run($this->catalogue());
                self::fail('Concurrent runner acquired the held lock.');
            } catch (RuntimeException $e) {
                self::assertStringContainsString('holds the database lock', $e->getMessage());
            }
        } finally {
            $other->query("SELECT RELEASE_LOCK('horselane:migrate:horselane_test')");
        }
    }

    public function testFailedNonTransactionalDdlIsRecordedAndNotSilentlyRetried(): void
    {
        $runner = new Migrator(self::$pdo);
        $catalogue = $this->catalogue();
        $runner->run($catalogue);
        $catalogue[] = new Migration('0002_m1_failure_fixture', str_repeat('b', 64), ['CREATE TABLE m1_fixture_partial(id INT PRIMARY KEY) ENGINE=InnoDB', 'INVALID M1 READINESS SQL']);
        try {
            try {
                $runner->run($catalogue);
                self::fail('Invalid DDL unexpectedly succeeded.');
            } catch (RuntimeException) {
                self::assertSame('failed', $runner->status()['0002_m1_failure_fixture']['status']);
                self::assertSame(1, (int) self::$pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='m1_fixture_partial'")->fetchColumn());
            }
            try {
                $runner->run($catalogue);
                self::fail('Failed DDL was silently retried.');
            } catch (RuntimeException $e) {
                self::assertStringContainsString('reviewed recovery', $e->getMessage());
            }
        } finally {
            self::$pdo->exec('DROP TABLE IF EXISTS m1_fixture_partial');
            self::$pdo->exec("DELETE FROM schema_migrations WHERE version='0002_m1_failure_fixture'");
        }
    }
}
