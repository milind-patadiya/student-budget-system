<?php
// config/db.php - Database Connection

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'student_budget');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die('<div style="font-family:sans-serif;padding:40px;text-align:center;">
        <h2 style="color:#e74c3c;">&#9888; Database Connection Failed</h2>
        <p>Error: ' . $conn->connect_error . '</p>
        <p>Please ensure MySQL is running and the <strong>student_budget</strong> database has been imported.</p>
    </div>');
}

$conn->set_charset('utf8mb4');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auth check helper
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: /student-budget-system/login.php');
        exit();
    }
}

// Escape helper
function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// Format currency
function formatCurrency($amount) {
    return '₹' . number_format((float)$amount, 2);
}
?>
