<?php
// income/add_income.php
require_once '../config/db.php';
require_once '../config/layout.php';
requireLogin();

$uid = $_SESSION['user_id'];
$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = trim($_POST['amount'] ?? '');
    $source = trim($_POST['source'] ?? '');
    $date   = trim($_POST['date'] ?? '');

    if (empty($amount) || empty($source) || empty($date)) {
        $error = 'All fields are required.';
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $error = 'Amount must be a positive number.';
    } else {
        $stmt = $conn->prepare("INSERT INTO income (user_id, amount, source, date) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("idss", $uid, $amount, $source, $date);
        if ($stmt->execute()) {
            $success = 'Income of ' . formatCurrency($amount) . ' from "' . htmlspecialchars($source) . '" added successfully!';
        } else {
            $error = 'Failed to add income. Please try again.';
        }
        $stmt->close();
    }
}

renderHead('Add Income');
?>
<body>
<div class="app-layout">
<?php renderSidebar('add_income'); ?>
<div class="main-content">
<?php renderTopbar('Add Income', 'Income → Add New'); ?>
<div class="page-body">

    <?php if ($success): ?><div class="alert-custom alert-success fade-in">✅ <?= e($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-custom alert-danger fade-in">⚠️ <?= e($error) ?></div><?php endif; ?>

    <div class="form-section fade-in">
        <div class="form-section-title">📈 Add New Income</div>
        <p class="form-section-subtitle">Record a new income source to track your earnings.</p>

        <form method="POST" action="" data-validate>
            <div style="margin-bottom:18px;">
                <label class="form-label-custom">Amount (₹) *</label>
                <input type="number" name="amount" class="form-control-custom"
                    placeholder="e.g. 5000"
                    value="<?= e($_POST['amount'] ?? '') ?>"
                    step="0.01" min="0.01" required>
            </div>
            <div style="margin-bottom:18px;">
                <label class="form-label-custom">Income Source *</label>
                <input type="text" name="source" class="form-control-custom"
                    placeholder="e.g. Part-time job, Scholarship, Parents..."
                    value="<?= e($_POST['source'] ?? '') ?>"
                    required maxlength="150">
            </div>
            <div style="margin-bottom:24px;">
                <label class="form-label-custom">Date *</label>
                <input type="date" name="date" class="form-control-custom"
                    value="<?= e($_POST['date'] ?? date('Y-m-d')) ?>"
                    required>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <button type="submit" class="btn-primary-custom">💾 Save Income</button>
                <a href="/student-budget-system/income/view_income.php" class="btn-secondary-custom">📋 View History</a>
            </div>
        </form>
    </div>

</div>
</div>
</div>
<script src="/student-budget-system/assets/js/script.js"></script>
</body>
</html>
