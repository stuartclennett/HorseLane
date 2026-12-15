<?php
declare(strict_types=1);

namespace HorseLane\Database;

use PDO;
use RuntimeException;
use Throwable;

final readonly class Migrator
{
    public function __construct(private PDO $pdo) {}

    public function run(array $migrations): array
    {
        if ($migrations === [] || $migrations[0]->version !== '0001_create_migration_history') {
            throw new RuntimeException('Migration history definition must be first.');
        }
        $database = (string) $this->pdo->query('SELECT DATABASE()')->fetchColumn();
        $lock = 'horselane:migrate:' . $database;
        $query = $this->pdo->prepare('SELECT GET_LOCK(?, 0)');
        $query->execute([$lock]);
        if ((int) $query->fetchColumn() !== 1) {
            throw new RuntimeException('Another migration runner holds the database lock.');
        }
        try {
            foreach ($migrations[0]->statements as $sql) {
                $this->pdo->exec($sql);
            }
            $engine = $this->pdo->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='schema_migrations'")->fetchColumn();
            if ($engine !== 'InnoDB') {
                throw new RuntimeException('Migration history must use InnoDB.');
            }
            $history = $this->status();
            $catalogue = [];
            foreach ($migrations as $migration) {
                if (isset($catalogue[$migration->version])) {
                    throw new RuntimeException('Duplicate migration version.');
                }
                $catalogue[$migration->version] = $migration;
            }
            foreach ($history as $version => $entry) {
                if (!isset($catalogue[$version]) || $entry['checksum'] !== $catalogue[$version]->checksum) {
                    throw new RuntimeException('Migration history differs from this checkout; review required.');
                }
                if ($entry['status'] !== 'applied') {
                    throw new RuntimeException('Incomplete/failed DDL requires reviewed recovery; automatic rerun refused.');
                }
            }
            $applied = [];
            foreach ($migrations as $migration) {
                if (isset($history[$migration->version])) {
                    continue;
                }
                $insert = $this->pdo->prepare("INSERT INTO schema_migrations (version,checksum,status,started_at) VALUES (?,?,'applying',UTC_TIMESTAMP(6))");
                $insert->execute([$migration->version, $migration->checksum]);
                try {
                    // MariaDB DDL may implicitly commit. Do not pretend this batch is atomic.
                    foreach ($migration->statements as $sql) {
                        $this->pdo->exec($sql);
                    }
                    $update = $this->pdo->prepare("UPDATE schema_migrations SET status='applied',applied_at=UTC_TIMESTAMP(6) WHERE version=?");
                    $update->execute([$migration->version]);
                } catch (Throwable $e) {
                    $update = $this->pdo->prepare("UPDATE schema_migrations SET status='failed' WHERE version=?");
                    $update->execute([$migration->version]);
                    throw new RuntimeException('Migration failed; inspect migration status and database logs, then use reviewed forward recovery.', 0, $e);
                }
                $applied[] = $migration->version;
            }
            return $applied;
        } finally {
            $release = $this->pdo->prepare('SELECT RELEASE_LOCK(?)');
            $release->execute([$lock]);
        }
    }

    public function status(): array
    {
        $exists = $this->pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='schema_migrations'")->fetchColumn();
        if ((int) $exists === 0) {
            return [];
        }
        $history = [];
        foreach ($this->pdo->query('SELECT version,checksum,status,started_at,applied_at FROM schema_migrations ORDER BY version')->fetchAll() as $entry) {
            $history[$entry['version']] = $entry;
        }
        return $history;
    }
}
