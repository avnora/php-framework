<?php

use core\Application;

class m0001_initial
{
    public function up()
    {
        $db = Application::$app->db;

        // Users
        $db->pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id {$db->pk()},
            uuid VARCHAR(36) NOT NULL UNIQUE,
            email VARCHAR(255) NOT NULL UNIQUE,
            username VARCHAR(255) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            first_name VARCHAR(255),
            last_name VARCHAR(255),
            status INTEGER DEFAULT 1,
            role VARCHAR(50) DEFAULT 'user',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $db->pdo->exec("CREATE TABLE IF NOT EXISTS email_logs (
            id {$db->pk()},
            recipient VARCHAR(255) NOT NULL,
            subject VARCHAR(255) NOT NULL,
            body TEXT NOT NULL,
            status VARCHAR(255),
            error_message TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $db->pdo->exec("CREATE TABLE IF NOT EXISTS system_settings (
            id {$db->pk()},
            key_name VARCHAR(255) NOT NULL UNIQUE,
            key_value TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    }

    public function down()
    {
        $db = Application::$app->db;
        $db->pdo->exec("DROP TABLE IF EXISTS system_settings");
        $db->pdo->exec("DROP TABLE IF EXISTS email_logs");
        $db->pdo->exec("DROP TABLE IF EXISTS users");
    }
}
