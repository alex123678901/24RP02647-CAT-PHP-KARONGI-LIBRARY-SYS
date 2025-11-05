<?php
// Database connection using MySQLi with prepared statements
// Update credentials if needed for your XAMPP setup

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'karongi_library');

function db_connect(): mysqli {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die('Database connection failed: ' . $conn->connect_error);
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

function clean_input(string $value): string {
    return trim($value);
}

function is_post(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }

function start_session_once(): void {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
}

function require_login(string $role = ''): void {
    start_session_once();
    if (!isset($_SESSION['user'])) {
        header('Location: /KARONGI%20LIBRARY%2024RP02647/login.php');
        exit;
    }
    if ($role && (!isset($_SESSION['user']['role']) || $_SESSION['user']['role'] !== $role)) {
        header('Location: /KARONGI%20LIBRARY%2024RP02647/index.php');
        exit;
    }
}

?>
