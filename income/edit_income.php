<?php
// income/edit_income.php
require_once '../config/db.php';
require_once '../config/layout.php';
requireLogin();

$uid = $_SESSION['user_id'];
$id  = (int)($_GET['id'] ?? 0);
$error = $success = '';

// Fetch record (ensure it belongs to this user)
$stmt = $conn->prepare("SELECT * FROM income WHERE id=? AND user_id=?");
$stmt->bind_param("ii", $id, $uid);
$stmt->execute();
$record = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$record) {
    header('Location: /student-budget-system/income/view_income.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = trim($_POST['amount'] ?? '');
    $source = trim($_POST['source'] ?? '');
    $date   = trim($_POST['date'] ?? '');

    if (empty($amount) || empty($source) || empty($date)) {
        $error = 'All fields are required.';
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $error = 'Amount must be a positive number.';
    } else {
        $stmt = $conn->prepare("UPDATE income SET amount=?, source=?, date=? WHERE id=? AND user_id=?");
        $stmt->bind_param("dssii", $amount, $source, $date, $id, $uid);
        if ($stmt->execute()) {
            $success = 'Income updated successfully!';
            $record['amount'] = $amount;
            $record['source'] = $source;
            $record['date']   = $date;
        } else {
            $error = 'Update failed. Please try again.';
        }
        $stmt->close();
    }
}

renderHead('Edit Income');
?>
<body>
<div class="app-layout">
<?php renderSidebar('view_income'); ?>
<div class="main-content">
<?php renderTopbar('Edit Income', 'Income → Edit'); ?>
<div class="page-body">

    <?php if ($success): ?><div class="alert-custom alert-success fade-in">✅ <?= e($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-custom alert-danger fade-in">⚠️ <?= e($error) ?></div><?php endif; ?>

    <div class="form-section fade-in">
        <div class="form-section-title">✏️ Edit Income Record</div>
        <p class="form-section-subtitle">Update the details of this income entry.</p>

        <form method="POST" action="" data-validate>
            <div style="margin-bottom:18px;">
                <label class="form-label-custom">Amount (₹) *</label>
                <input type="number" name="amount" class="form-control-custom"
                    value="<?= e($_POST['amount'] ?? $record['amount']) ?>"
                    step="0.01" min="0.01" required>
            </div>
            <div style="margin-bottom:18px;">
                <label class="form-label-custom">Income Source *</label>
                <input type="text" name="source" class="form-control-custom"
                    value="<?= e($_POST['source'] ?? $record['source']) ?>"
                    required maxlength="150">
            </div>
            <div style="margin-bottom:24px;">
                <label class="form-label-custom">Date *</label>
                <input type="date" name="date" class="form-control-custom"
                    value="<?= e($_POST['date'] ?? $record['date']) ?>"
                    required>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <button type="submit" class="btn-primary-custom">💾 Update Income</button>
                <a href="/student-budget-system/income/view_income.php" class="btn-secondary-custom">← Back</a>
            </div>
        </form>
    </div>

</div>
</div>
</div>
<script src="/student-budget-system/assets/js/script.js"></script>
</body>
</html>
