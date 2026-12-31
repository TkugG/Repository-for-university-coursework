<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use Exception;

class Database
{
    private static ?Database $instance = null;
    private ?PDO $pdo = null;
    private string $driver = 'mysql';

    private function __construct()
    {
        $connection = Config::get('DB_CONNECTION', 'mysql');

        if ($connection === 'sqlite') {
            $this->connectSqlite();
            return;
        }

        $host = Config::get('DB_HOST', '127.0.0.1');
        $port = Config::get('DB_PORT', '3306');
        $database = SchemaManager::validateDatabaseName((string) Config::get('DB_DATABASE', 'it_helpdesk'));
        $username = Config::get('DB_USERNAME', 'root');
        $password = Config::get('DB_PASSWORD', '');

        try {
            $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
            $this->pdo = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ]);
            $this->driver = 'mysql';
        } catch (PDOException $e) {
            if (str_contains($e->getMessage(), 'Unknown database')) {
                try {
                    $rootDsn = "mysql:host={$host};port={$port};charset=utf8mb4";
                    $rootPdo = new PDO($rootDsn, $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                    $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
                    $this->pdo = new PDO("mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4", $username, $password, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]);
                    $this->driver = 'mysql';
                    SchemaManager::migrateMysql($this->pdo);
                    return;
                } catch (Exception) {
                    // Fall back to SQLite below
                }
            }

            error_log('MySQL connection failed: ' . $e->getMessage() . '. Falling back to local SQLite database.');
            $this->connectSqlite();
        }
    }

    private function connectSqlite(): void
    {
        $sqliteRelPath = (string) Config::get('DB_SQLITE_PATH', 'storage/database.sqlite');
        $sqlitePath = dirname(__DIR__, 2) . '/' . ltrim($sqliteRelPath, '/');

        $dir = dirname($sqlitePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $isNew = !file_exists($sqlitePath) || filesize($sqlitePath) === 0;

        $this->pdo = new PDO('sqlite:' . $sqlitePath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->pdo->exec('PRAGMA foreign_keys = ON;');
        $this->pdo->sqliteCreateFunction('NOW', fn() => date('Y-m-d H:i:s'));
        $this->pdo->sqliteCreateFunction('GREATEST', fn(...$args) => max($args));
        $this->pdo->sqliteCreateFunction('LEAST', fn(...$args) => min($args));
        $this->driver = 'sqlite';

        $hasSpareParts = false;
        try {
            $stmt = $this->pdo->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='spare_parts'");
            $hasSpareParts = (bool) $stmt->fetchColumn();
        } catch (PDOException) {
            $hasSpareParts = false;
        }

        if ($isNew || !$hasSpareParts) {
            SchemaManager::migrateSqlite($this->pdo);
        }
    }

    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    public function getDriver(): string
    {
        return $this->driver;
    }

    public function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function lastInsertId(): string|int
    {
        return $this->pdo->lastInsertId();
    }

    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    public function rollBack(): bool
    {
        return $this->pdo->rollBack();
    }
}
