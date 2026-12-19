<?php

declare(strict_types=1);

namespace core;

/**
 * AvnoraPHP Framework Core - Compliance Audit Trail
 */
class Audit
{
    private static function ensureTable(): void
    {
        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->bigInteger('user_id')->nullable();
                $table->string('action');
                $table->string('entity');
                $table->string('entity_id');
                $table->text('changes')->nullable();
                $table->string('ip', 45)->nullable();
                $table->timestamps();
            });
        }
    }

    public static function record(string $action, string $entity, int|string $entityId, array $changes = []): void
    {
        self::ensureTable();
        $now = date('Y-m-d H:i:s');
        Application::$app->db->table('audit_logs')->insert([
            'user_id' => Auth::id(),
            'action' => $action,
            'entity' => $entity,
            'entity_id' => (string)$entityId,
            'changes' => json_encode($changes),
            'ip' => Application::$app->request->ip(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public static function forEntity(string $entity, int|string $entityId): array
    {
        if (!Schema::hasTable('audit_logs')) {
            return [];
        }
        return Application::$app->db->table('audit_logs')
            ->where('entity', $entity)
            ->where('entity_id', (string)$entityId)
            ->orderBy('id', 'DESC')
            ->get();
    }
}
