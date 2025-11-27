<?php
// Attempt to load Composer autoload and .env if available, but be resilient when missing
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
    if (class_exists('Dotenv\\Dotenv')) {
        try {
            $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
            // safeLoad will not throw if .env is absent
            if (method_exists($dotenv, 'safeLoad')) $dotenv->safeLoad();
            else $dotenv->load();
        } catch (Throwable $e) {
            // ignore and continue with environment vars or defaults
        }
    }
}

// Read configuration from environment or fallback to sensible defaults for local XAMPP
$DB_HOST = $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: '127.0.0.1';
$DB_PORT = (int)($_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: 3306);
$DB_NAME = $_ENV['DB_NAME'] ?? getenv('DB_NAME') ?: 'database_universitas';
$DB_USER = $_ENV['DB_USER'] ?? getenv('DB_USER') ?: 'root';
$DB_PASS = $_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?: '';

$connection = @mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, $DB_PORT);

if (!$connection) {
    die("Connection failed: " . mysqli_connect_error());
}
?>