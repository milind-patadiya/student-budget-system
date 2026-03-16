<?php
// logout.php
require_once 'config/db.php';
$_SESSION = [];
session_destroy();
header('Location: /student-budget-system/login.php');
exit();
?>
