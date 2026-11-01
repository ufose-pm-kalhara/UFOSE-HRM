<?php
/**
 * Database — PDO wrapper with prepared statement helpers.
 * Singleton pattern ensures a single connection per request.
 */

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;

class Database
{
    private static ?Database $instance = null;
    private PDO $pdo;

    private function __construct()
    {
        $host = $_ENV['DB_HOST'] ?? '127.0.0.1';
        $port = $_ENV['DB_PORT'] ?? '3306';
        $name = $_ENV['DB_NAME'] ?? 'ufose_hrm';
        $user = $_ENV['DB_USER'] ?? 'root';
        $pass = $_ENV['DB_PASS'] ?? '';

        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

        try {
            $this->pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ]);
            $this->checkMigrations();
        } catch (PDOException $e) {
            if (($_ENV['APP_DEBUG'] ?? 'false') === 'true') {
                die("Database connection failed: " . $e->getMessage());
            }
            die("Database connection failed. Please check your configuration.");
        }
    }

    /**
     * Ensure database schema extensions exist
     */
    private function checkMigrations(): void
    {
        $lockFile = dirname(__DIR__, 2) . '/storage/migrations.lock';
        if (file_exists($lockFile)) {
            return;
        }

        try {
            $colsGroup = $this->pdo->query("SHOW COLUMNS FROM `groups` LIKE 'manager_id'")->fetchAll();
            if (empty($colsGroup)) {
                $this->pdo->exec("ALTER TABLE `groups` ADD COLUMN `manager_id` INT UNSIGNED NULL");
            }

            $colsProj = $this->pdo->query("SHOW COLUMNS FROM `projects` LIKE 'group_id'")->fetchAll();
            if (empty($colsProj)) {
                $this->pdo->exec("ALTER TABLE `projects` ADD COLUMN `group_id` INT UNSIGNED NULL");
            }

            $this->pdo->exec("CREATE TABLE IF NOT EXISTS `project_phases` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `project_id` INT UNSIGNED NOT NULL,
                `name` VARCHAR(191) NOT NULL,
                `description` TEXT NULL,
                `status` ENUM('planning','in_progress','completed','on_hold') NOT NULL DEFAULT 'planning',
                `start_date` DATE NULL,
                `end_date` DATE NULL,
                `order_index` INT DEFAULT 0,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_pp_project` (`project_id`)
            ) ENGINE=InnoDB");

            @touch($lockFile);
        } catch (\Throwable $e) {
            // Ignore if columns/tables exist
        }
    }

    /**
     * Get singleton instance
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Get the raw PDO instance
     */
    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    /**
     * Get the database connection (alias for getPdo)
     */
    public function getConnection(): PDO
    {
        return $this->pdo;
    }


    /**
     * Execute a query and return the PDOStatement
     */
    public function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Fetch all rows
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    /**
     * Fetch a single row
     */
    public function fetch(string $sql, array $params = []): ?array
    {
        $result = $this->query($sql, $params)->fetch();
        return $result ?: null;
    }

    /**
     * Fetch a single column value
     */
    public function fetchColumn(string $sql, array $params = []): mixed
    {
        return $this->query($sql, $params)->fetchColumn();
    }

    /**
     * Insert a row and return the last insert ID
     */
    public function insert(string $table, array $data): int
    {
        $columns = implode(', ', array_map(fn($col) => "`{$col}`", array_keys($data)));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));

        $sql = "INSERT INTO `{$table}` ({$columns}) VALUES ({$placeholders})";
        $this->query($sql, array_values($data));

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update rows matching conditions
     */
    public function update(string $table, array $data, array $where): int
    {
        $setClauses = implode(', ', array_map(fn($col) => "`{$col}` = ?", array_keys($data)));
        $whereClauses = implode(' AND ', array_map(fn($col) => "`{$col}` = ?", array_keys($where)));

        $sql = "UPDATE `{$table}` SET {$setClauses} WHERE {$whereClauses}";
        $params = array_merge(array_values($data), array_values($where));

        return $this->query($sql, $params)->rowCount();
    }

    /**
     * Delete rows matching conditions
     */
    public function delete(string $table, array $where): int
    {
        $whereClauses = implode(' AND ', array_map(fn($col) => "`{$col}` = ?", array_keys($where)));
        $sql = "DELETE FROM `{$table}` WHERE {$whereClauses}";

        return $this->query($sql, array_values($where))->rowCount();
    }

    /**
     * Count rows matching conditions
     */
    public function count(string $table, array $where = []): int
    {
        $sql = "SELECT COUNT(*) FROM `{$table}`";
        $params = [];

        if (!empty($where)) {
            $whereClauses = implode(' AND ', array_map(fn($col) => "`{$col}` = ?", array_keys($where)));
            $sql .= " WHERE {$whereClauses}";
            $params = array_values($where);
        }

        return (int) $this->fetchColumn($sql, $params);
    }

    /**
     * Begin a transaction
     */
    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }

    /**
     * Commit a transaction
     */
    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    /**
     * Roll back a transaction
     */
    public function rollBack(): bool
    {
        return $this->pdo->rollBack();
    }
}
