<?php

namespace App\Core;

use PDO;
use Exception;

abstract class Model {
    private static ?PDO $connection = null;
    protected static string $table;
    protected array $data = [];

    /**
     * Get database connection
     */
    protected static function getConnection(): PDO {
        if (self::$connection === null) {
            try {
                $dsn = sprintf(
                    "mysql:host=%s;dbname=%s;charset=utf8mb4",
                    DB_HOST,
                    DB_NAME
                );
                
                self::$connection = new PDO(
                    $dsn,
                    DB_USER,
                    DB_PASS,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false
                    ]
                );
            } catch (Exception $e) {
                error_log("Database connection failed: " . $e->getMessage());
                throw new Exception("Failed to connect to database. Please try again later.");
            }
        }
        
        return self::$connection;
    }

    /**
     * Find a record by its ID
     */
    public function find(int $id): ?array {
        $sql = sprintf("SELECT * FROM %s WHERE id = ? LIMIT 1", static::$table);
        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        if ($result) {
            $this->data = $result;
            return $result;
        }
        
        return null;
    }

    /**
     * Get all records
     */
    public function all(): array {
        $sql = sprintf("SELECT * FROM %s", static::$table);
        $stmt = self::getConnection()->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Find records by field value
     */
    public function findBy(string $field, $value): array {
        $sql = sprintf("SELECT * FROM %s WHERE %s = ?", static::$table, $field);
        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute([$value]);
        return $stmt->fetchAll();
    }

    /**
     * Find one record by field value
     */
    public function findOneBy(string $field, $value): ?array {
        $sql = sprintf("SELECT * FROM %s WHERE %s = ? LIMIT 1", static::$table, $field);
        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute([$value]);
        $result = $stmt->fetch();
        
        if ($result) {
            $this->data = $result;
            return $result;
        }
        
        return null;
    }

    /**
     * Count total records
     */
    public function count(): int {
        $sql = sprintf("SELECT COUNT(*) FROM %s", static::$table);
        return (int) self::getConnection()->query($sql)->fetchColumn();
    }

    /**
     * Get paginated results
     */
    public function paginate(int $page = 1, int $perPage = 10): array {
        $offset = ($page - 1) * $perPage;
        $sql = sprintf("SELECT * FROM %s LIMIT ? OFFSET ?", static::$table);
        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute([$perPage, $offset]);
        
        return [
            'data' => $stmt->fetchAll(),
            'total' => $this->count(),
            'page' => $page,
            'per_page' => $perPage
        ];
    }
} 