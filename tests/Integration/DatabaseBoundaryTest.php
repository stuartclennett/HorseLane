<?php
declare(strict_types=1);

namespace HorseLane\Tests\Integration;

use HorseLane\Tests\Support\DatabaseTestCase;
use PDOException;

final class DatabaseBoundaryTest extends DatabaseTestCase
{
    public function testMariaDbTransactionsForeignKeysAndTenantBoundary(): void
    {
        $pdo = self::$pdo;
        self::assertStringContainsString('MariaDB', $pdo->query('SELECT VERSION()')->fetchColumn());
        self::assertSame('hl_test', explode('@', $pdo->query('SELECT CURRENT_USER()')->fetchColumn())[0]);
        $pdo->exec('CREATE TABLE m1_fixture_tenants (organisation_id BIGINT UNSIGNED NOT NULL,id BIGINT UNSIGNED NOT NULL,PRIMARY KEY(organisation_id,id)) ENGINE=InnoDB');
        $pdo->exec('CREATE TABLE m1_fixture_children (id BIGINT UNSIGNED PRIMARY KEY,organisation_id BIGINT UNSIGNED NOT NULL,parent_id BIGINT UNSIGNED NOT NULL,FOREIGN KEY(organisation_id,parent_id) REFERENCES m1_fixture_tenants(organisation_id,id)) ENGINE=InnoDB');
        try {
            $pdo->exec('INSERT INTO m1_fixture_tenants VALUES (1,10),(2,20)');
            $pdo->beginTransaction();
            $pdo->exec('INSERT INTO m1_fixture_children VALUES (1,1,10)');
            $pdo->rollBack();
            self::assertSame(0, (int) $pdo->query('SELECT COUNT(*) FROM m1_fixture_children')->fetchColumn());
            try {
                $pdo->exec('INSERT INTO m1_fixture_children VALUES (2,1,20)');
                self::fail('Cross-tenant association was accepted.');
            } catch (PDOException $e) {
                self::assertSame(1452, (int) $e->errorInfo[1]);
            }
            self::assertSame(0, (int) $pdo->query('SELECT COUNT(*) FROM m1_fixture_children')->fetchColumn());
        } finally {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $pdo->exec('DROP TABLE m1_fixture_children');
            $pdo->exec('DROP TABLE m1_fixture_tenants');
        }
    }

    public function testTestAccountCannotAccessOrCreateObjectsInDevOrDemo(): void
    {
        foreach (['horselane_dev', 'horselane_demo'] as $database) {
            foreach (["USE $database", "SELECT * FROM $database.schema_migrations", "CREATE TABLE $database.m1_forbidden(id INT) ENGINE=InnoDB"] as $sql) {
                try {
                    self::$pdo->exec($sql);
                    self::fail('Test credential crossed its schema boundary.');
                } catch (PDOException $e) {
                    self::assertContains((int) $e->errorInfo[1], [1044, 1142]);
                }
            }
        }
    }
}
