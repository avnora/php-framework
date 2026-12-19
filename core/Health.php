<?php

declare(strict_types=1);

namespace core;

use Throwable;

/**
 * AvnoraPHP Framework Core - Health & Metrics Actuator
 */
class Health
{
    public static function check(): array
    {
        $dbOk = false;
        $dbError = null;
        try {
            Application::$app->db->query('SELECT 1');
            $dbOk = true;
        } catch (Throwable $e) {
            $dbError = $e->getMessage();
        }

        $storageWritable = is_writable(Application::$ROOT_DIR . '/storage');
        $maintenance = is_file(Application::$ROOT_DIR . '/storage/framework/down');
        $healthy = $dbOk && $storageWritable && !$maintenance;

        return [
            'status' => $healthy ? 'ok' : 'degraded',
            'timestamp' => gmdate('c'),
            'checks' => [
                'database' => ['ok' => $dbOk, 'driver' => (string)env('DB_CONNECTION', 'sqlite'), 'error' => $dbError],
                'storage' => ['ok' => $storageWritable],
                'maintenance' => ['active' => $maintenance],
            ],
            'metrics' => [
                'php_version' => PHP_VERSION,
                'memory_mb' => round(memory_get_usage(true) / 1048576, 2),
                'peak_memory_mb' => round(memory_get_peak_usage(true) / 1048576, 2),
                'pending_jobs' => Queue::pendingCount(),
            ],
        ];
    }
}
