<?php

declare(strict_types=1);

namespace core;

use PDO;
use PDOStatement;
use Throwable;

/**
 * AvnoraPHP Framework Core - Database Engine
 * ---
 * WARNING: DO NOT MODIFY THIS FILE.
 * Provides SQLite, MySQL, and PostgreSQL support with Query Builder.
 * ---
 */
class Database
{
    public readonly PDO $pdo;
    private bool $logging = false;
    /** @var array<int, array{sql: string, params: array, time_ms: float}> */
    private array $queryLog = [];

    public function __construct(array $config)
    {
        $driver = $config['driver'] ?? 'sqlite';
        
        try {
            switch ($driver) {
                case 'mysql':
                    $dsn = sprintf("mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4", 
                        $config['host'] ?? 'localhost', 
                        $config['port'] ?? '3306', 
                        $config['dbname'] ?? ''
                    );
                    $this->pdo = new PDO($dsn, $config['user'] ?? 'root', $config['password'] ?? '', [
                        PDO::ATTR_EMULATE_PREPARES => false,
                        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
                    ]);
                    break;
                
                case 'pgsql':
                    $dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s", 
                        $config['host'] ?? 'localhost', 
                        $config['port'] ?? '5432', 
                        $config['dbname'] ?? ''
                    );
                    $this->pdo = new PDO($dsn, $config['user'] ?? 'postgres', $config['password'] ?? '');
                    break;

                case 'sqlite':
                default:
                    $dbPath = $config['db_path'] ?? Application::$ROOT_DIR . '/storage/db/database.sqlite';
                    $dir = dirname($dbPath);
                    if (!is_dir($dir)) {
                        @mkdir($dir, 0775, true);
                    }
                    $this->pdo = new PDO("sqlite:$dbPath");
                    break;
            }
            
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
        } catch (Throwable $e) {
            Logger::error("Database Connection Failed ($driver): " . $e->getMessage());
            die("Database Error ($driver). Check logs for details.");
        }
    }

    /**
     * Quote a SQL identifier (table or column name) for the active PDO driver.
     */
    public function quoteIdentifier(string $identifier): string
    {
        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $q = $driver === 'mysql' ? '`' : '"';
        return $q . str_replace($q, $q . $q, $identifier) . $q;
    }

    /**
     * Query Builder: Start an isolated query on a table
     */
    public function table(string $name): QueryBuilder
    {
        return new QueryBuilder($this, $name);
    }

    public function enableQueryLog(bool $enable = true): void
    {
        $this->logging = $enable;
    }

    public function getQueryLog(): array
    {
        return $this->queryLog;
    }

    public function resetQueryLog(): void
    {
        $this->queryLog = [];
    }

    public function slowQueries(float $thresholdMs = 50.0): array
    {
        return array_values(array_filter($this->queryLog, fn($q) => $q['time_ms'] >= $thresholdMs));
    }

    /**
     * Raw Query execution (with optional timing profiler)
     */
    public function query(string $sql, array $params = []): PDOStatement
    {
        $start = $this->logging ? microtime(true) : 0.0;
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            if ($this->logging) {
                $this->queryLog[] = [
                    'sql' => $sql,
                    'params' => $params,
                    'time_ms' => round((microtime(true) - $start) * 1000, 3),
                ];
            }
            return $stmt;
        } catch (Throwable $e) {
            Logger::error("SQL Query Failed: " . $e->getMessage() . " | SQL: $sql");
            throw $e;
        }
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    public function fetchOne(string $sql, array $params = []): array|bool
    {
        return $this->query($sql, $params)->fetch();
    }

    public function applyMigrations(): void
    {
        $this->createMigrationsTable();
        $appliedMigrations = $this->getAppliedMigrations();

        $migrationsDir = Application::$ROOT_DIR . '/migrations';
        $files = is_dir($migrationsDir) ? scandir($migrationsDir) : [];
        $files = array_filter($files ?: [], fn($f) => $f !== '.' && $f !== '..' && pathinfo($f, PATHINFO_EXTENSION) === 'php');
        $toApplyMigrations = array_diff($files, $appliedMigrations);

        if (empty($toApplyMigrations)) {
            $this->logCli("Nothing to migrate. All migrations are up to date.");
            return;
        }

        foreach ($toApplyMigrations as $migration) {
            require_once $migrationsDir . '/' . $migration;
            $className = pathinfo($migration, PATHINFO_FILENAME);
            $instance = new $className();
            
            $this->logCli("Applying migration: $migration");
            Logger::info("Applying migration: $migration");
            $instance->up();
            $this->saveMigrations([$migration]);
            $this->logCli("Applied migration: $migration");
            Logger::info("Applied migration: $migration");
        }

        $count = count($toApplyMigrations);
        $this->logCli("Successfully applied $count migration(s).");
    }

    public function rollbackMigrations(int $steps = 1): void
    {
        $this->createMigrationsTable();
        $steps = max(1, $steps);
        $applied = $this->query("SELECT migration FROM migrations ORDER BY id DESC LIMIT $steps")->fetchAll(\PDO::FETCH_COLUMN);

        if (empty($applied)) {
            $this->logCli("Nothing to rollback.");
            return;
        }

        $migrationsDir = Application::$ROOT_DIR . '/migrations';
        $rolledBack = 0;

        foreach ($applied as $migration) {
            $file = $migrationsDir . '/' . $migration;
            if (!file_exists($file)) {
                $this->logCli("Warning: Migration file '$migration' not found; removing record.");
                $this->query("DELETE FROM migrations WHERE migration = ?", [$migration]);
                continue;
            }

            require_once $file;
            $className = pathinfo($migration, PATHINFO_FILENAME);
            $instance = new $className();

            $this->logCli("Rolling back migration: $migration");
            Logger::info("Rolling back migration: $migration");
            if (method_exists($instance, 'down')) {
                $instance->down();
            }
            $this->query("DELETE FROM migrations WHERE migration = ?", [$migration]);
            $this->logCli("Rolled back migration: $migration");
            Logger::info("Rolled back migration: $migration");
            $rolledBack++;
        }

        $this->logCli("Successfully rolled back $rolledBack migration(s).");
    }

    public function freshMigrations(): void
    {
        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $this->logCli("Dropping all tables...");

        if ($driver === 'mysql') {
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            $tables = $this->pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $this->pdo->exec("DROP TABLE IF EXISTS `$table`");
            }
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        } elseif ($driver === 'pgsql') {
            $tables = $this->pdo->query("SELECT tablename FROM pg_tables WHERE schemaname = 'public'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $this->pdo->exec("DROP TABLE IF EXISTS \"$table\" CASCADE");
            }
        } else {
            $this->pdo->exec("PRAGMA foreign_keys = OFF");
            $tables = $this->pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $this->pdo->exec("DROP TABLE IF EXISTS \"$table\"");
            }
            $this->pdo->exec("PRAGMA foreign_keys = ON");
        }

        $this->logCli("All tables dropped.");
        $this->applyMigrations();
    }

    public function migrationStatus(): void
    {
        $this->createMigrationsTable();
        $applied = $this->getAppliedMigrations();
        $migrationsDir = Application::$ROOT_DIR . '/migrations';
        $files = is_dir($migrationsDir) ? scandir($migrationsDir) : [];
        $files = array_values(array_filter(
            $files ?: [],
            fn($f) => $f !== '.' && $f !== '..' && pathinfo($f, PATHINFO_EXTENSION) === 'php'
        ));

        if (empty($files)) {
            $this->logCli("No migration files found.");
            return;
        }

        if (PHP_SAPI === 'cli') {
            echo "\nMigration Status:\n";
            printf("  %-45s %s\n", "Migration", "Status");
            echo "  " . str_repeat('-', 58) . "\n";
            foreach ($files as $file) {
                $status = in_array($file, $applied, true) ? 'Applied' : 'Pending';
                printf("  %-45s %s\n", $file, $status);
            }
            echo "\n";
        }
    }

    public function runSeeders(?string $target = null): void
    {
        $seedersDir = Application::$ROOT_DIR . '/seeders';
        if (!is_dir($seedersDir)) {
            $this->logCli("Nothing to seed. No 'seeders' directory found.");
            return;
        }

        if ($target !== null && $target !== '') {
            $file = str_ends_with($target, '.php') ? $target : $target . '.php';
            if (!file_exists($seedersDir . '/' . $file) && !str_ends_with($target, 'Seeder') && !str_ends_with($target, 'Seeder.php')) {
                $altFile = $target . 'Seeder.php';
                if (file_exists($seedersDir . '/' . $altFile)) {
                    $file = $altFile;
                }
            }
            if (!file_exists($seedersDir . '/' . $file)) {
                $this->logCli("Error: Seeder '$target' not found in seeders/.");
                return;
            }
            $toRunSeeders = [$file];
        } else {
            $files = scandir($seedersDir) ?: [];
            $toRunSeeders = array_values(array_filter(
                $files,
                fn($f) => $f !== '.' && $f !== '..' && pathinfo($f, PATHINFO_EXTENSION) === 'php'
            ));
        }

        if (empty($toRunSeeders)) {
            $this->logCli("Nothing to seed. No seeder files found in seeders/.");
            return;
        }

        foreach ($toRunSeeders as $seeder) {
            require_once $seedersDir . '/' . $seeder;
            $className = pathinfo($seeder, PATHINFO_FILENAME);
            $instance = new $className();

            $this->logCli("Seeding: $seeder");
            Logger::info("Running seeder: $seeder");

            if (method_exists($instance, 'run')) {
                $instance->run();
            } elseif (method_exists($instance, 'up')) {
                $instance->up();
            } else {
                throw new \RuntimeException("Seeder '$className' must define a run() method.");
            }

            $this->logCli("Seeded: $seeder");
            Logger::info("Completed seeder: $seeder");
        }

        $count = count($toRunSeeders);
        $this->logCli("Successfully ran $count seeder(s).");
    }

    private function logCli(string $message): void
    {
        if (PHP_SAPI === 'cli') {
            echo "[" . date('Y-m-d H:i:s') . "] " . $message . PHP_EOL;
        }
    }

    public function pk(): string
    {
        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        return match ($driver) {
            'mysql' => "INT AUTO_INCREMENT PRIMARY KEY",
            'pgsql' => "SERIAL PRIMARY KEY",
            default => "INTEGER PRIMARY KEY AUTOINCREMENT"
        };
    }

    private function createMigrationsTable(): void
    {
        $pk = $this->pk();

        $this->pdo->exec("CREATE TABLE IF NOT EXISTS migrations (
            id $pk,
            migration VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    }

    private function getAppliedMigrations(): array
    {
        return $this->query("SELECT migration FROM migrations")->fetchAll(PDO::FETCH_COLUMN);
    }

    private function saveMigrations(array $migrations): void
    {
        foreach ($migrations as $migration) {
            $this->query("INSERT INTO migrations (migration) VALUES (?)", [$migration]);
        }
    }

    public function lastInsertId(): string|false
    {
        return $this->pdo->lastInsertId();
    }

    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    public function rollBack(): bool
    {
        return $this->pdo->rollBack();
    }

    /**
     * Execute a callback inside a database transaction with automatic rollback on failure.
     */
    public function transaction(callable $callback): mixed
    {
        $this->beginTransaction();
        try {
            $result = $callback($this);
            $this->commit();
            return $result;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->rollBack();
            }
            throw $e;
        }
    }
}
