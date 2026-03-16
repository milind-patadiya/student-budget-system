<?php
// income/view_income.php
require_once '../config/db.php';
require_once '../config/layout.php';
requireLogin();

$uid = $_SESSION['user_id'];

// Fetch all income for this user
$stmt = $conn->prepare("SELECT * FROM income WHERE user_id = ? ORDER BY date DESC, id DESC");
$stmt->bind_param("i", $uid);
$stmt->execute();
$incomes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Total
$total = array_sum(array_column($incomes, 'amount'));

renderHead('Income History');
?>
<body>
<div class="app-layout">
<?php renderSidebar('view_income'); ?>
<div class="main-content">
<?php renderTopbar('Income History', 'Income → All Records'); ?>
<div class="page-body">

<?php if (isset($_GET['deleted'])): ?>
<div class="alert-custom alert-success fade-in">✅ Income record deleted successfully.</div>
<?php endif; ?>

<div class="content-card fade-in">
    <div class="card-header-custom">
        <div class="card-title"><span class="icon">📈</span> All Income Records</div>
        <div style="display:flex;align-items:center;gap:10px;">
            <span style="font-size:13px;color:var(--success);font-weight:700;font-family:var(--font-mono);">Total: <?= formatCurrency($total) ?></span>
            <a href="/student-budget-system/income/add_income.php" class="btn-primary-custom" style="font-size:12px;padding:7px 14px;">+ Add Income</a>
        </div>
    </div>

    <?php if (empty($incomes)): ?>
    <div class="empty-state">
        <div class="empty-icon">💸</div>
        <p style="font-weight:600;margin-bottom:8px;">No income records yet</p>
        <p style="margin-bottom:16px;">Start by adding your first income source.</p>
        <a href="/student-budget-system/income/add_income.php" class="btn-primary-custom">+ Add Income</a>
    </div>
    <?php else: ?>
    <div style="overflow-x:auto;">
    <table class="table-custom">
        <thead>
            <tr>
                <th>#</th>
                <th>Source</th>
                <th>Date</th>
                <th>Amount</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($incomes as $i => $row): ?>
        <tr>
            <td style="color:var(--muted);font-size:12px;"><?= $i + 1 ?></td>
            <td style="font-weight:500;"><?= e($row['source']) ?></td>
            <td style="color:var(--muted);font-size:12px;"><?= date('d M Y', strtotime($row['date'])) ?></td>
            <td class="amount-positive">+<?= formatCurrency($row['amount']) ?></td>
            <td>
                <a href="/student-budget-system/income/edit_income.php?id=<?= $row['id'] ?>" class="btn-edit-custom">✏️ Edit</a>
                <a href="/student-budget-system/income/delete_income.php?id=<?= $row['id'] ?>" class="btn-danger-custom confirm-delete" style="margin-left:5px;">🗑️ Delete</a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr style="background:var(--light);">
                <td colspan="3" style="padding:12px 14px;font-weight:700;font-size:13px;">Total Income</td>
                <td class="amount-positive" style="padding:12px 14px;"><?= formatCurrency($total) ?></td>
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
