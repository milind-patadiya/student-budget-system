<?php
// index.php - Redirect to dashboard or login
require_once 'config/db.php';
if (isset($_SESSION['user_id'])) {
    header('Location: /student-budget-system/dashboard.php');
} else {
    header('Location: /student-budget-system/login.php');
}
exit();
?>
