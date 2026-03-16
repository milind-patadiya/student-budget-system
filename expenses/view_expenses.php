<?php
// expenses/view_expenses.php
require_once '../config/db.php';
require_once '../config/layout.php';
requireLogin();

$uid = $_SESSION['user_id'];

// Filter by month/year (optional)
$filterMonth = (int)($_GET['month'] ?? 0);
$filterYear  = (int)($_GET['year'] ?? date('Y'));

$catEmoji = ['Food'=>'🍔','Travel'=>'✈️','Rent'=>'🏠','Entertainment'=>'🎬','Other'=>'📦'];

if ($filterMonth > 0) {
    $stmt = $conn->prepare("SELECT * FROM expenses WHERE user_id=? AND MONTH(date)=? AND YEAR(date)=? ORDER BY date DESC, id DESC");
    $stmt->bind_param("iii", $uid, $filterMonth, $filterYear);
} else {
    $stmt = $conn->prepare("SELECT * FROM expenses WHERE user_id=? ORDER BY date DESC, id DESC");
    $stmt->bind_param("i", $uid);
}
$stmt->execute();
$expenses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$total = array_sum(array_column($expenses, 'amount'));

renderHead('Expense History');
?>
<body>
<div class="app-layout">
<?php renderSidebar('view_expenses'); ?>
<div class="main-content">
<?php renderTopbar('Expense History', 'Expenses → All Records'); ?>
<div class="page-body">

<?php if (isset($_GET['deleted'])): ?>
<div class="alert-custom alert-success fade-in">✅ Expense deleted successfully.</div>
<?php endif; ?>

<!-- Filter -->
<div class="content-card fade-in" style="margin-bottom:16px;">
    <div class="card-body-custom" style="padding:14px 20px;">
        <form method="GET" action="" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
            <label style="font-size:12px;font-weight:600;color:var(--muted);">Filter by Month:</label>
            <div class="form-select-wrapper" style="width:160px;">
                <select name="month" class="form-select-custom" style="padding:7px 28px 7px 10px;font-size:13px;">
                    <option value="0">All Months</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= $filterMonth === $m ? 'selected' : '' ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="form-select-wrapper" style="width:110px;">
                <select name="year" class="form-select-custom" style="padding:7px 28px 7px 10px;font-size:13px;">
                    <?php for ($y = date('Y'); $y >= date('Y')-3; $y--): ?>
                    <option value="<?= $y ?>" <?= $filterYear === $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <button type="submit" class="btn-primary-custom" style="padding:7px 16px;font-size:12px;">🔍 Filter</button>
            <?php if ($filterMonth > 0): ?>
            <a href="?" class="btn-secondary-custom" style="padding:7px 14px;font-size:12px;">✕ Clear</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="content-card fade-in">
    <div class="card-header-custom">
        <div class="card-title"><span class="icon">📉</span>
            <?= $filterMonth > 0 ? date('F Y', mktime(0,0,0,$filterMonth,1,$filterYear)) : 'All' ?> Expenses
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
            <span style="font-size:13px;color:var(--danger);font-weight:700;font-family:var(--font-mono);">Total: <?= formatCurrency($total) ?></span>
            <a href="/student-budget-system/expenses/add_expense.php" class="btn-primary-custom" style="font-size:12px;padding:7px 14px;">+ Add Expense</a>
        </div>
    </div>

    <?php if (empty($expenses)): ?>
    <div class="empty-state">
        <div class="empty-icon">🛒</div>
        <p style="font-weight:600;margin-bottom:8px;">No expenses found</p>
        <p style="margin-bottom:16px;">Start recording your spending to track expenses.</p>
        <a href="/student-budget-system/expenses/add_expense.php" class="btn-primary-custom">+ Add Expense</a>
    </div>
    <?php else: ?>
    <div style="overflow-x:auto;">
    <table class="table-custom">
        <thead>
            <tr>
                <th>#</th>
                <th>Category</th>
                <th>Description</th>
                <th>Date</th>
                <th>Amount</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($expenses as $i => $row):
            $catClass = 'badge-' . strtolower($row['category']);
        ?>
        <tr>
            <td style="color:var(--muted);font-size:12px;"><?= $i + 1 ?></td>
            <td><span class="badge-category <?= $catClass ?>"><?= ($catEmoji[$row['category']] ?? '📦') . ' ' . e($row['category']) ?></span></td>
            <td style="color:var(--muted);font-size:12px;"><?= e($row['description'] ?: '—') ?></td>
            <td style="color:var(--muted);font-size:12px;"><?= date('d M Y', strtotime($row['date'])) ?></td>
            <td class="amount-negative">-<?= formatCurrency($row['amount']) ?></td>
            <td>
                <a href="/student-budget-system/expenses/edit_expense.php?id=<?= $row['id'] ?>" class="btn-edit-custom">✏️ Edit</a>
                <a href="/student-budget-system/expenses/delete_expense.php?id=<?= $row['id'] ?>" class="btn-danger-custom confirm-delete" style="margin-left:5px;">🗑️ Delete</a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr style="background:var(--light);">
                <td colspan="4" style="padding:12px 14px;font-weight:700;font-size:13px;">Total Expenses</td>
                <td class="amount-negative" style="padding:12px 14px;"><?= formatCurrency($total) ?></td>
                <td></td>
            </tr>
        </tfoot>
    </table>
    </div>
    <?php endif; ?>
</div>

</div>
</div>
</div>
<script src="/student-budget-system/assets/js/script.js"></script>
</body>
</html>
