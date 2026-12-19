<?php

declare(strict_types=1);

namespace core;

/**
 * AvnoraPHP Framework Core - Isolated Query Builder
 * Each Database::table() call returns a fresh QueryBuilder instance
 * so concurrent or nested queries never overwrite each other's state.
 */
class QueryBuilder
{
    private Database $db;
    private string $table;
    private string $columns = '*';
    private array $joins = [];
    private array $wheres = [];
    private array $params = [];
    private string $orderBy = '';
    private int $limit = 0;
    private int $offset = 0;

    public function __construct(Database $db, string $table)
    {
        $this->db = $db;
        $this->table = $table;
    }

    public function select(string|array $columns): self
    {
        $this->columns = is_array($columns) ? implode(', ', $columns) : $columns;
        return $this;
    }

    public function join(string $table, string $first, string $operator, string $second, string $type = 'INNER'): self
    {
        $type = strtoupper($type);
        $this->joins[] = "$type JOIN $table ON $first $operator $second";
        return $this;
    }

    public function leftJoin(string $table, string $first, string $operator, string $second): self
    {
        return $this->join($table, $first, $operator, $second, 'LEFT');
    }

    public function where(string $column, $value, string $operator = '='): self
    {
        $prefix = empty($this->wheres) ? '' : 'AND ';
        $this->wheres[] = "{$prefix}$column $operator ?";
        $this->params[] = $value;
        return $this;
    }

    public function orWhere(string $column, $value, string $operator = '='): self
    {
        $prefix = empty($this->wheres) ? '' : 'OR ';
        $this->wheres[] = "{$prefix}$column $operator ?";
        $this->params[] = $value;
        return $this;
    }

    public function whereIn(string $column, array $values): self
    {
        if (empty($values)) {
            $prefix = empty($this->wheres) ? '' : 'AND ';
            $this->wheres[] = "{$prefix}1 = 0";
            return $this;
        }
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $prefix = empty($this->wheres) ? '' : 'AND ';
        $this->wheres[] = "{$prefix}$column IN ($placeholders)";
        $this->params = array_merge($this->params, array_values($values));
        return $this;
    }

    public function whereNull(string $column): self
    {
        $prefix = empty($this->wheres) ? '' : 'AND ';
        $this->wheres[] = "{$prefix}$column IS NULL";
        return $this;
    }

    public function whereNotNull(string $column): self
    {
        $prefix = empty($this->wheres) ? '' : 'AND ';
        $this->wheres[] = "{$prefix}$column IS NOT NULL";
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        $this->orderBy = " ORDER BY $column $direction";
        return $this;
    }

    public function limit(int $count): self
    {
        $this->limit = $count;
        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = max(0, $offset);
        return $this;
    }

    private function buildWhereClause(): string
    {
        return empty($this->wheres) ? '' : ' WHERE ' . implode(' ', $this->wheres);
    }

    private function buildSelectSql(): string
    {
        $sql = "SELECT {$this->columns} FROM {$this->table}";
        if (!empty($this->joins)) {
            $sql .= ' ' . implode(' ', $this->joins);
        }
        $sql .= $this->buildWhereClause();
        $sql .= $this->orderBy;
        if ($this->limit > 0) {
            $sql .= " LIMIT {$this->limit}";
        }
        if ($this->offset > 0) {
            $sql .= " OFFSET {$this->offset}";
        }
        return $sql;
    }

    public function get(): array
    {
        return $this->db->fetchAll($this->buildSelectSql(), $this->params);
    }

    public function count(): int
    {
        $sql = "SELECT COUNT(*) as aggregate FROM {$this->table}";
        if (!empty($this->joins)) {
            $sql .= ' ' . implode(' ', $this->joins);
        }
        $sql .= $this->buildWhereClause();
        $row = $this->db->fetchOne($sql, $this->params);
        return (int)($row['aggregate'] ?? 0);
    }

    public function exists(): bool
    {
        return $this->count() > 0;
    }

    public function paginate(int $perPage = 15, int $page = 1): array
    {
        $perPage = max(1, $perPage);
        $page = max(1, $page);

        $total = (clone $this)->count();
        $data = (clone $this)->limit($perPage)->offset(($page - 1) * $perPage)->get();
        $lastPage = (int)max(1, ceil($total / $perPage));

        return [
            'data' => $data,
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => $lastPage,
        ];
    }

    public function first(): array|bool
    {
        $res = (clone $this)->limit(1)->get();
        return $res[0] ?? false;
    }

    public function find($id, string $primaryKey = 'id'): array|bool
    {
        return $this->where($primaryKey, $id)->first();
    }

    public function insert(array $data): bool
    {
        $columns = implode(', ', array_map(fn($col) => $this->db->quoteIdentifier((string)$col), array_keys($data)));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $sql = "INSERT INTO {$this->table} ($columns) VALUES ($placeholders)";

        $this->db->query($sql, array_values($data));
        return true;
    }

    public function update(array $data): bool
    {
        $set = implode(', ', array_map(fn($col) => $this->db->quoteIdentifier((string)$col) . ' = ?', array_keys($data)));
        $sql = "UPDATE {$this->table} SET $set" . $this->buildWhereClause();

        $params = array_merge(array_values($data), $this->params);
        $this->db->query($sql, $params);
        return true;
    }

    public function delete(): bool
    {
        $sql = "DELETE FROM {$this->table}" . $this->buildWhereClause();
        $this->db->query($sql, $this->params);
        return true;
    }
}
