<?php

declare(strict_types=1);

/**
 * Smart IT & Facility Helpdesk - Database Setup CLI
 * Uses SchemaManager as the Single Source of Truth for schema migration.
 */

require_once __DIR__ . '/src/Core/Config.php';
require_once __DIR__ . '/src/Core/SchemaManager.php';

use App\Core\Config;
use App\Core\SchemaManager;

Config::load(__DIR__ . '/.env');

$host = (string) Config::get('DB_HOST', '127.0.0.1');
$port = (int) Config::get('DB_PORT', '3306');
$database = SchemaManager::validateDatabaseName((string) Config::get('DB_DATABASE', 'it_helpdesk'));
$username = (string) Config::get('DB_USERNAME', 'root');
$password = (string) Config::get('DB_PASSWORD', '');

echo "=== SMART IT & FACILITY HELPDESK - DATABASE SETUP ===\n";
echo "Target: {$host}:{$port} / Database: {$database}\n\n";

try {
    $rootPdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    $version = $rootPdo->query('SELECT VERSION()')->fetchColumn();
    echo "[OK] Connected to MySQL/MariaDB ({$version})\n";

    $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
    echo "[OK] Database `{$database}` ready\n";

    $pdo = new PDO("mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
    ]);

    SchemaManager::migrateMysql($pdo);
    echo "[OK] Imported schema.sql cleanly\n\n";

    echo "Tables in `{$database}`:\n";
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $t) {
        $count = $pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
        printf("  - %-25s : %3d rows\n", $t, $count);
    }

    echo "\nDemo Accounts (password: password):\n";
    echo "  - Admin      : admin@helpdesk.local\n";
    echo "  - Technician : tech1@helpdesk.local\n";
    echo "  - User       : user@helpdesk.local\n";
} catch (Throwable $e) {
    echo "[ERROR] " . $e->getMessage() . "\n";
    exit(1);
}
