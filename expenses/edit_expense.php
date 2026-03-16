<?php
// expenses/edit_expense.php
require_once '../config/db.php';
require_once '../config/layout.php';
requireLogin();

$uid = $_SESSION['user_id'];
$id  = (int)($_GET['id'] ?? 0);
$error = $success = '';
$categories = ['Food', 'Travel', 'Rent', 'Entertainment', 'Other'];

$stmt = $conn->prepare("SELECT * FROM expenses WHERE id=? AND user_id=?");
$stmt->bind_param("ii", $id, $uid);
$stmt->execute();
$record = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$record) {
    header('Location: /student-budget-system/expenses/view_expenses.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount      = trim($_POST['amount'] ?? '');
    $category    = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $date        = trim($_POST['date'] ?? '');

    if (empty($amount) || empty($category) || empty($date)) {
        $error = 'Amount, Category and Date are required.';
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $error = 'Amount must be a positive number.';
    } elseif (!in_array($category, $categories)) {
        $error = 'Invalid category.';
    } else {
        $stmt = $conn->prepare("UPDATE expenses SET amount=?, category=?, description=?, date=? WHERE id=? AND user_id=?");
        $stmt->bind_param("dsssii", $amount, $category, $description, $date, $id, $uid);
        if ($stmt->execute()) {
            $success = 'Expense updated successfully!';
            $record = array_merge($record, compact('amount', 'category', 'description', 'date'));
        } else {
            $error = 'Update failed. Please try again.';
        }
        $stmt->close();
    }
}

$catEmoji = ['Food'=>'🍔','Travel'=>'✈️','Rent'=>'🏠','Entertainment'=>'🎬','Other'=>'📦'];

renderHead('Edit Expense');
?>
<body>
<div class="app-layout">
<?php renderSidebar('view_expenses'); ?>
<div class="main-content">
<?php renderTopbar('Edit Expense', 'Expenses → Edit'); ?>
<div class="page-body">

    <?php if ($success): ?><div class="alert-custom alert-success fade-in">✅ <?= e($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-custom alert-danger fade-in">⚠️ <?= e($error) ?></div><?php endif; ?>

    <div class="form-section fade-in">
        <div class="form-section-title">✏️ Edit Expense</div>
        <p class="form-section-subtitle">Update this expense record.</p>

        <form method="POST" action="" data-validate>
            <div style="margin-bottom:18px;">
                <label class="form-label-custom">Amount (₹) *</label>
                <input type="number" name="amount" class="form-control-custom"
                    value="<?= e($_POST['amount'] ?? $record['amount']) ?>"
                    step="0.01" min="0.01" required>
            </div>
            <div style="margin-bottom:18px;">
                <label class="form-label-custom">Category *</label>
                <div class="form-select-wrapper">
                    <select name="category" class="form-select-custom" required>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat ?>" <?= (($_POST['category'] ?? $record['category']) === $cat) ? 'selected' : '' ?>>
                            <?= ($catEmoji[$cat] ?? '') . ' ' . $cat ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div style="margin-bottom:18px;">
                <label class="form-label-custom">Description</label>
                <input type="text" name="description" class="form-control-custom"
                    value="<?= e($_POST['description'] ?? $record['description']) ?>"
                    maxlength="255">
            </div>
            <div style="margin-bottom:24px;">
                <label class="form-label-custom">Date *</label>
                <input type="date" name="date" class="form-control-custom"
                    value="<?= e($_POST['date'] ?? $record['date']) ?>"
                    required>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <button type="submit" class="btn-primary-custom">💾 Update Expense</button>
                <a href="/student-budget-system/expenses/view_expenses.php" class="btn-secondary-custom">← Back</a>
            </div>
        </form>
    </div>

</div>
</div>
</div>
<script src="/student-budget-system/assets/js/script.js"></script>
</body>
</html>
