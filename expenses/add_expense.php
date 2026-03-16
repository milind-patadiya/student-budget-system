<?php
// expenses/add_expense.php
require_once '../config/db.php';
require_once '../config/layout.php';
requireLogin();

$uid = $_SESSION['user_id'];
$error = $success = '';
$categories = ['Food', 'Travel', 'Rent', 'Entertainment', 'Other'];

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
        $error = 'Invalid category selected.';
    } else {
        $stmt = $conn->prepare("INSERT INTO expenses (user_id, amount, category, description, date) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("idsss", $uid, $amount, $category, $description, $date);
        if ($stmt->execute()) {
            $success = 'Expense of ' . formatCurrency($amount) . ' in "' . htmlspecialchars($category) . '" added!';

            // Check budget warning
            $month = (int)date('m'); $year = (int)date('Y');
            $res = $conn->prepare("SELECT monthly_budget FROM budget WHERE user_id=? AND month=? AND year=?");
            $res->bind_param("iii", $uid, $month, $year);
            $res->execute();
            $budRow = $res->get_result()->fetch_assoc();
            $res->close();

            if ($budRow) {
                $res2 = $conn->prepare("SELECT COALESCE(SUM(amount),0) as total FROM expenses WHERE user_id=? AND MONTH(date)=? AND YEAR(date)=?");
                $res2->bind_param("iii", $uid, $month, $year);
                $res2->execute();
                $spent = $res2->get_result()->fetch_assoc()['total'];
                $res2->close();
                if ($spent >= $budRow['monthly_budget']) {
                    $success .= ' ⚠️ Warning: You have exceeded your monthly budget of ' . formatCurrency($budRow['monthly_budget']) . '!';
                } elseif ($spent >= $budRow['monthly_budget'] * 0.9) {
                    $success .= ' ⚠️ You have used ' . number_format(($spent/$budRow['monthly_budget'])*100, 1) . '% of your monthly budget.';
                }
            }
        } else {
            $error = 'Failed to add expense. Please try again.';
        }
        $stmt->close();
    }
}

renderHead('Add Expense');
?>
<body>
<div class="app-layout">
<?php renderSidebar('add_expense'); ?>
<div class="main-content">
<?php renderTopbar('Add Expense', 'Expenses → Add New'); ?>
<div class="page-body">

    <?php if ($success): ?><div class="alert-custom alert-warning fade-in">✅ <?= e($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-custom alert-danger fade-in">⚠️ <?= e($error) ?></div><?php endif; ?>

    <div class="form-section fade-in">
        <div class="form-section-title">📉 Add New Expense</div>
        <p class="form-section-subtitle">Record a new expense to track your spending.</p>

        <form method="POST" action="" data-validate>
            <div style="margin-bottom:18px;">
                <label class="form-label-custom">Amount (₹) *</label>
                <input type="number" name="amount" class="form-control-custom"
                    placeholder="e.g. 150"
                    value="<?= e($_POST['amount'] ?? '') ?>"
                    step="0.01" min="0.01" required>
            </div>
            <div style="margin-bottom:18px;">
                <label class="form-label-custom">Category *</label>
                <div class="form-select-wrapper">
                    <select name="category" class="form-select-custom" required>
                        <option value="">— Select a category —</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat ?>" <?= (($_POST['category'] ?? '') === $cat) ? 'selected' : '' ?>>
                            <?php
                            $emoji = ['Food'=>'🍔','Travel'=>'✈️','Rent'=>'🏠','Entertainment'=>'🎬','Other'=>'📦'];
                            echo ($emoji[$cat] ?? '') . ' ' . $cat;
                            ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div style="margin-bottom:18px;">
                <label class="form-label-custom">Description <small style="font-size:10px;opacity:0.6;">(optional)</small></label>
                <input type="text" name="description" class="form-control-custom"
                    placeholder="e.g. Lunch at canteen, Uber ride..."
                    value="<?= e($_POST['description'] ?? '') ?>"
                    maxlength="255">
            </div>
            <div style="margin-bottom:24px;">
                <label class="form-label-custom">Date *</label>
                <input type="date" name="date" class="form-control-custom"
                    value="<?= e($_POST['date'] ?? date('Y-m-d')) ?>"
                    required>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <button type="submit" class="btn-primary-custom">💾 Save Expense</button>
                <a href="/student-budget-system/expenses/view_expenses.php" class="btn-secondary-custom">📋 View History</a>
            </div>
        </form>
    </div>

</div>
</div>
</div>
<script src="/student-budget-system/assets/js/script.js"></script>
</body>
</html>
