<?php
// database/install.php
require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

echo "Running Database Schema Installer...\n";

try {
    // Connect to MySQL (without selecting DB first, to create it if missing)
    $host = $_ENV['DB_HOST'] ?? '127.0.0.1';
    $port = $_ENV['DB_PORT'] ?? '3306';
    $user = $_ENV['DB_USER'] ?? 'root';
    $pass = $_ENV['DB_PASS'] ?? '';
    $dbName = $_ENV['DB_NAME'] ?? 'ufose_hrm';

    $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` DEFAULT CHARACTER SET utf8mb4 DEFAULT COLLATE utf8mb4_unicode_ci;");
    echo "Database `{$dbName}` verified or created.\n";

    // Switch to database and execute schema script
    $pdo->exec("USE `{$dbName}`;");

    $schemaPath = __DIR__ . '/schema.sql';
    if (!file_exists($schemaPath)) {
        throw new Exception("schema.sql file not found at " . $schemaPath);
    }

    $sql = file_get_contents($schemaPath);

    // Execute schema queries
    $pdo->exec($sql);
    echo "Database schema imported successfully!\n";

} catch (Exception $e) {
    die("Installation failed: " . $e->getMessage() . "\n");
}
