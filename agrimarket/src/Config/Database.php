<?php

namespace App\Config;

class Database {
    private static ?self $instance = null;
    private ?\PDO $connection = null;

    // Database configuration
    private const CONFIG = [
        'host' => 'localhost',
        'dbname' => 'agrimarket',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4'
    ];

    private function __construct() {
        $this->connect();
    }

    private function connect(): void {
        try {
            $dsn = sprintf(
                "mysql:host=%s;dbname=%s;charset=%s",
                self::CONFIG['host'],
                self::CONFIG['dbname'],
                self::CONFIG['charset']
            );

            $options = [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES => false,
            ];

            $this->connection = new \PDO(
                $dsn,
                self::CONFIG['username'],
                self::CONFIG['password'],
                $options
            );
        } catch (\PDOException $e) {
            error_log("Database Connection Error: " . $e->getMessage());
            throw new \Exception("Database connection failed");
        }
    }

    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection(): \PDO {
        if ($this->connection === null) {
            $this->connect();
        }
        return $this->connection;
    }

    private function __clone() {}

    public function __wakeup() {
        throw new \Exception("Cannot unserialize singleton");
    }
}