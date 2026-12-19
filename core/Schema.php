<?php

declare(strict_types=1);

namespace core;

use PDO;

/**
 * AvnoraPHP Framework Core - Cross-Database Schema Builder
 */
class Schema
{
    public static function create(string $table, callable $callback): void
    {
        $db = Application::$app->db;
        $driver = (string)$db->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $blueprint = new Blueprint($table, $driver);
        $callback($blueprint);
        $db->pdo->exec($blueprint->toCreateSql());
    }

    public static function dropIfExists(string $table): void
    {
        $db = Application::$app->db;
        $qTable = $db->quoteIdentifier($table);
        $db->pdo->exec("DROP TABLE IF EXISTS $qTable");
    }

    public static function hasTable(string $table): bool
    {
        $db = Application::$app->db;
        $driver = (string)$db->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        return match ($driver) {
            'mysql' => (bool)$db->fetchOne("SHOW TABLES LIKE ?", [$table]),
            'pgsql' => (bool)$db->fetchOne("SELECT tablename FROM pg_tables WHERE schemaname = 'public' AND tablename = ?", [$table]),
            default => (bool)$db->fetchOne("SELECT name FROM sqlite_master WHERE type = 'table' AND name = ?", [$table]),
        };
    }
}
