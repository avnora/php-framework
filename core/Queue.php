<?php

declare(strict_types=1);

namespace core;

use Throwable;

/**
 * AvnoraPHP Framework Core - Database-Backed Background Job Queue
 */
class Queue
{
    private static function ensureTable(): void
    {
        if (!Schema::hasTable('jobs')) {
            Schema::create('jobs', function (Blueprint $table) {
                $table->id();
                $table->string('job_class');
                $table->text('payload');
                $table->integer('attempts')->default(0);
                $table->integer('available_at');
                $table->text('last_error')->nullable();
                $table->timestamps();
            });
        }
    }

    public static function push(string $jobClass, array $payload = [], int $delaySeconds = 0): int
    {
        self::ensureTable();
        $now = time();
        $nowStr = date('Y-m-d H:i:s', $now);

        Application::$app->db->table('jobs')->insert([
            'job_class' => $jobClass,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'attempts' => 0,
            'available_at' => $now + max(0, $delaySeconds),
            'created_at' => $nowStr,
            'updated_at' => $nowStr,
        ]);

        return (int)Application::$app->db->lastInsertId();
    }

    public static function pendingCount(): int
    {
        if (!Schema::hasTable('jobs')) {
            return 0;
        }
        return Application::$app->db->table('jobs')->count();
    }

    /**
     * Process the next available job.
     *
     * @return array{id: int|string, job: string, status: string, error?: string}|null
     */
    public static function workOnce(): ?array
    {
        if (!Schema::hasTable('jobs')) {
            return null;
        }

        $now = time();
        $job = Application::$app->db->table('jobs')
            ->where('available_at', $now, '<=')
            ->orderBy('id', 'ASC')
            ->first();

        if (!$job) {
            return null;
        }

        $class = (string)$job['job_class'];
        $payload = json_decode((string)$job['payload'], true) ?? [];

        try {
            if (!class_exists($class)) {
                throw new \RuntimeException("Job class '$class' not found.");
            }
            $instance = Application::$app->make($class) ?? new $class();
            if (!method_exists($instance, 'handle')) {
                throw new \RuntimeException("Job '$class' must define a handle(array \$payload) method.");
            }
            $instance->handle($payload);
            Application::$app->db->table('jobs')->where('id', $job['id'])->delete();

            return ['id' => $job['id'], 'job' => $class, 'status' => 'processed'];
        } catch (Throwable $e) {
            $attempts = (int)$job['attempts'] + 1;
            Application::$app->db->table('jobs')->where('id', $job['id'])->update([
                'attempts' => $attempts,
                'available_at' => time() + min(60, $attempts * 5),
                'last_error' => $e->getMessage(),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            Logger::error("Queue job failed ($class #{$job['id']}): " . $e->getMessage());

            return ['id' => $job['id'], 'job' => $class, 'status' => 'failed', 'error' => $e->getMessage()];
        }
    }
}
