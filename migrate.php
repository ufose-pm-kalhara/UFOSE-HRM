<?php
require __DIR__ . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad();

require __DIR__ . '/app/Core/Database.php';

$db = \App\Core\Database::getInstance();
$sql = file_get_contents('C:\Users\Kalhara\.gemini\antigravity-ide\brain\b357e862-fa75-4815-9878-2150cc5b4f71\scratch\create_group_messages.sql');

try {
    $db->getConnection()->exec($sql);
    echo "Migration successful.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
