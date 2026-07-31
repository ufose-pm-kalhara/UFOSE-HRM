<?php
/**
 * Base Model — provides ORM-like helpers for database tables.
 */

namespace App\Core;

class Model
{
    protected string $table;
    protected string $primaryKey = 'id';
    protected Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Find a record by primary key
     */
    public function find(int $id): ?array
    {
        return $this->db->fetch(
            "SELECT * FROM `{$this->table}` WHERE `{$this->primaryKey}` = ?",
            [$id]
        );
    }

    /**
     * Get all records
     */
    public function all(string $orderBy = 'id', string $direction = 'DESC'): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM `{$this->table}` ORDER BY `{$orderBy}` {$direction}"
        );
    }

    /**
     * Find records matching conditions
     */
    public function where(array $conditions, string $orderBy = 'id', string $direction = 'DESC'): array
    {
        $clauses = implode(' AND ', array_map(fn($col) => "`{$col}` = ?", array_keys($conditions)));
        return $this->db->fetchAll(
            "SELECT * FROM `{$this->table}` WHERE {$clauses} ORDER BY `{$orderBy}` {$direction}",
            array_values($conditions)
        );
    }

    /**
     * Find a single record matching conditions
     */
    public function findWhere(array $conditions): ?array
    {
        $clauses = implode(' AND ', array_map(fn($col) => "`{$col}` = ?", array_keys($conditions)));
        return $this->db->fetch(
            "SELECT * FROM `{$this->table}` WHERE {$clauses} LIMIT 1",
            array_values($conditions)
        );
    }

    /**
     * Create a new record
     */
    public function create(array $data): int
    {
        return $this->db->insert($this->table, $data);
    }

    /**
     * Update a record by primary key
     */
    public function update(int $id, array $data): int
    {
        return $this->db->update($this->table, $data, [$this->primaryKey => $id]);
    }

    /**
     * Delete a record by primary key
     */
    public function delete(int $id): int
    {
        return $this->db->delete($this->table, [$this->primaryKey => $id]);
    }

    /**
     * Count records matching optional conditions
     */
    public function count(array $where = []): int
    {
        return $this->db->count($this->table, $where);
    }

    /**
     * Paginate results
     */
    public function paginate(int $page = 1, int $perPage = 15, array $conditions = [], string $orderBy = 'id', string $direction = 'DESC'): array
    {
        $offset = ($page - 1) * $perPage;
        $total = $this->count($conditions);
        $totalPages = (int) ceil($total / $perPage);

        $sql = "SELECT * FROM `{$this->table}`";
        $params = [];

        if (!empty($conditions)) {
            $clauses = implode(' AND ', array_map(fn($col) => "`{$col}` = ?", array_keys($conditions)));
            $sql .= " WHERE {$clauses}";
            $params = array_values($conditions);
        }

        $sql .= " ORDER BY `{$orderBy}` {$direction} LIMIT {$perPage} OFFSET {$offset}";

        $data = $this->db->fetchAll($sql, $params);

        return [
            'data' => $data,
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $totalPages,
            'has_prev' => $page > 1,
            'has_next' => $page < $totalPages,
        ];
    }

    /**
     * Execute a raw query
     */
    public function raw(string $sql, array $params = []): array
    {
        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Get the database instance
     */
    protected function getDb(): Database
    {
        return $this->db;
    }
}
