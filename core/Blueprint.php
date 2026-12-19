<?php

declare(strict_types=1);

namespace core;

/**
 * AvnoraPHP Framework Core - Schema Blueprint
 * Fluent column & constraint builder compiled to SQLite, MySQL, or PostgreSQL.
 */
class Blueprint
{
    private string $table;
    private string $driver;
    /** @var array<int, array<string, mixed>> */
    private array $columns = [];
    /** @var array<int, string> */
    private array $foreignKeys = [];

    public function __construct(string $table, string $driver)
    {
        $this->table = $table;
        $this->driver = $driver;
    }

    public function id(string $name = 'id'): self
    {
        return $this->addColumn($name, 'pk');
    }

    public function uuid(string $name = 'uuid'): self
    {
        return $this->addColumn($name, 'string', ['length' => 36]);
    }

    public function string(string $name, int $length = 255): self
    {
        return $this->addColumn($name, 'string', ['length' => $length]);
    }

    public function text(string $name): self
    {
        return $this->addColumn($name, 'text');
    }

    public function integer(string $name): self
    {
        return $this->addColumn($name, 'integer');
    }

    public function bigInteger(string $name): self
    {
        return $this->addColumn($name, 'bigint');
    }

    public function boolean(string $name): self
    {
        return $this->addColumn($name, 'boolean');
    }

    public function decimal(string $name, int $precision = 10, int $scale = 2): self
    {
        return $this->addColumn($name, 'decimal', ['precision' => $precision, 'scale' => $scale]);
    }

    public function timestamp(string $name): self
    {
        return $this->addColumn($name, 'timestamp');
    }

    public function timestamps(): void
    {
        $this->timestamp('created_at')->nullable();
        $this->timestamp('updated_at')->nullable();
    }

    public function foreignId(string $name): self
    {
        return $this->addColumn($name, 'bigint');
    }

    public function nullable(bool $value = true): self
    {
        if (!empty($this->columns)) {
            $idx = array_key_last($this->columns);
            $this->columns[$idx]['nullable'] = $value;
        }
        return $this;
    }

    public function unique(): self
    {
        if (!empty($this->columns)) {
            $idx = array_key_last($this->columns);
            $this->columns[$idx]['unique'] = true;
        }
        return $this;
    }

    public function default(mixed $value): self
    {
        if (!empty($this->columns)) {
            $idx = array_key_last($this->columns);
            $this->columns[$idx]['hasDefault'] = true;
            $this->columns[$idx]['default'] = $value;
        }
        return $this;
    }

    public function constrained(?string $table = null, string $column = 'id', string $onDelete = 'CASCADE'): self
    {
        if (!empty($this->columns)) {
            $idx = array_key_last($this->columns);
            $colName = $this->columns[$idx]['name'];
            $refTable = $table ?? (str_ends_with($colName, '_id') ? substr($colName, 0, -3) . 's' : $colName);
            $qCol = $this->quote($colName);
            $qRefTable = $this->quote($refTable);
            $qRefCol = $this->quote($column);
            $this->foreignKeys[] = "FOREIGN KEY ($qCol) REFERENCES $qRefTable($qRefCol) ON DELETE $onDelete";
        }
        return $this;
    }

    private function addColumn(string $name, string $type, array $extra = []): self
    {
        $this->columns[] = array_merge([
            'name' => $name,
            'type' => $type,
            'nullable' => false,
            'unique' => false,
            'hasDefault' => false,
            'default' => null,
        ], $extra);
        return $this;
    }

    private function quote(string $identifier): string
    {
        $q = $this->driver === 'mysql' ? '`' : '"';
        return $q . str_replace($q, $q . $q, $identifier) . $q;
    }

    public function toCreateSql(): string
    {
        $defs = [];
        foreach ($this->columns as $col) {
            $qName = $this->quote($col['name']);

            if ($col['type'] === 'pk') {
                $defs[] = $qName . ' ' . match ($this->driver) {
                    'mysql' => 'BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY',
                    'pgsql' => 'BIGSERIAL PRIMARY KEY',
                    default => 'INTEGER PRIMARY KEY AUTOINCREMENT',
                };
                continue;
            }

            $sqlType = match ($col['type']) {
                'string' => 'VARCHAR(' . ($col['length'] ?? 255) . ')',
                'text' => 'TEXT',
                'integer' => 'INTEGER',
                'bigint' => $this->driver === 'mysql' ? 'BIGINT UNSIGNED' : ($this->driver === 'pgsql' ? 'BIGINT' : 'INTEGER'),
                'boolean' => $this->driver === 'pgsql' ? 'BOOLEAN' : 'TINYINT(1)',
                'decimal' => 'DECIMAL(' . ($col['precision'] ?? 10) . ',' . ($col['scale'] ?? 2) . ')',
                'timestamp' => $this->driver === 'mysql' ? 'TIMESTAMP NULL' : 'TIMESTAMP',
                default => 'TEXT',
            };

            $line = "$qName $sqlType";

            if ($col['type'] !== 'timestamp' || $this->driver !== 'mysql') {
                $line .= $col['nullable'] ? ' NULL' : ' NOT NULL';
            }

            if ($col['unique']) {
                $line .= ' UNIQUE';
            }

            if ($col['hasDefault']) {
                $def = $col['default'];
                if ($def === null) {
                    $line .= ' DEFAULT NULL';
                } elseif (is_bool($def)) {
                    $line .= ' DEFAULT ' . ($this->driver === 'pgsql' ? ($def ? 'TRUE' : 'FALSE') : ($def ? '1' : '0'));
                } elseif (is_int($def) || is_float($def)) {
                    $line .= " DEFAULT $def";
                } else {
                    $escaped = str_replace("'", "''", (string)$def);
                    $line .= " DEFAULT '$escaped'";
                }
            }

            $defs[] = $line;
        }

        $allDefs = array_merge($defs, $this->foreignKeys);
        $qTable = $this->quote($this->table);
        return "CREATE TABLE IF NOT EXISTS $qTable (\n    " . implode(",\n    ", $allDefs) . "\n)";
    }
}
