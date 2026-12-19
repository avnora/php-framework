<?php

declare(strict_types=1);

namespace core\Traits;

use core\Application;

/**
 * AvnoraPHP Framework Core - Soft Deletes Trait for DbModel
 */
trait SoftDeletes
{
    public ?string $deleted_at = null;

    public function softDelete(): bool
    {
        $now = date('Y-m-d H:i:s');
        $this->deleted_at = $now;
        $pk = static::primaryKey();
        return Application::$app->db->table(static::tableName())
            ->where($pk, $this->{$pk})
            ->update(['deleted_at' => $now]);
    }

    public function restore(): bool
    {
        $this->deleted_at = null;
        $pk = static::primaryKey();
        return Application::$app->db->table(static::tableName())
            ->where($pk, $this->{$pk})
            ->update(['deleted_at' => null]);
    }

    public function trashed(): bool
    {
        return !empty($this->deleted_at);
    }
}
