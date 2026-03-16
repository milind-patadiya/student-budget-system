<?php
// income/delete_income.php
require_once '../config/db.php';
requireLogin();

$uid = $_SESSION['user_id'];
$id  = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    $stmt = $conn->prepare("DELETE FROM income WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $id, $uid);
    $stmt->execute();
    $stmt->close();
}

header('Location: /student-budget-system/income/view_income.php?deleted=1');
exit();
?>
