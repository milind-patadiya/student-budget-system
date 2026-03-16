<?php
// expenses/delete_expense.php
require_once '../config/db.php';
requireLogin();

$uid = $_SESSION['user_id'];
$id  = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    $stmt = $conn->prepare("DELETE FROM expenses WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $id, $uid);
    $stmt->execute();
    $stmt->close();
}

header('Location: /student-budget-system/expenses/view_expenses.php?deleted=1');
exit();
?>
