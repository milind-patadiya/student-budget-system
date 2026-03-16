<?php
// budget/set_budget.php
require_once '../config/db.php';
require_once '../config/layout.php';
requireLogin();

$uid   = $_SESSION['user_id'];
$error = $success = '';

// Current month/year
$month = (int)($_POST['month'] ?? date('m'));
$year  = (int)($_POST['year']  ?? date('Y'));

// Fetch existing budget for selected month
$stmt = $conn->prepare("SELECT * FROM budget WHERE user_id=? AND month=? AND year=?");
$stmt->bind_param("iii", $uid, $month, $year);
$stmt->execute();
$existing = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['monthly_budget'])) {
    $budgetAmount = trim($_POST['monthly_budget'] ?? '');

    if (empty($budgetAmount) || !is_numeric($budgetAmount) || $budgetAmount <= 0) {
        $error = 'Please enter a valid budget amount greater than zero.';
    } else {
        if ($existing) {
            $stmt = $conn->prepare("UPDATE budget SET monthly_budget=? WHERE user_id=? AND month=? AND year=?");
            $stmt->bind_param("diii", $budgetAmount, $uid, $month, $year);
        } else {
            $stmt = $conn->prepare("INSERT INTO budget (user_id, monthly_budget, month, year) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("idii", $uid, $budgetAmount, $month, $year);
        }
        if ($stmt->execute()) {
            $success = 'Budget of ' . formatCurrency($budgetAmount) . ' set for ' . date('F Y', mktime(0,0,0,$month,1,$year)) . '!';
            $existing = ['monthly_budget' => $budgetAmount];
        } else {
            $error = 'Failed to save budget. Please try again.';
        }
        $stmt->close();
    }
}

// Fetch all budgets for overview
$stmt = $conn->prepare("
    SELECT b.*,
        COALESCE((SELECT SUM(e.amount) FROM expenses e WHERE e.user_id=b.user_id AND MONTH(e.date)=b.month AND YEAR(e.date)=b.year),0) as spent
    FROM budget b
    WHERE b.user_id=?
    ORDER BY b.year DESC, b.month DESC
    LIMIT 12
");
$stmt->bind_param("i", $uid);
$stmt->execute();
$allBudgets = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

renderHead('Set Budget');
?>
<body>
<div class="app-layout">
<?php renderSidebar('budget'); ?>
<div class="main-content">
<?php renderTopbar('Budget Planner', 'Budget → Set Monthly Limit'); ?>
<div class="page-body">

    <?php if ($success): ?><div class="alert-custom alert-success fade-in">✅ <?= e($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-custom alert-danger fade-in">⚠️ <?= e($error) ?></div><?php endif; ?>

    <div class="grid-2" style="align-items:start;">

        <!-- Set Budget Form -->
        <div class="form-section fade-in">
            <div class="form-section-title">🎯 Set Monthly Budget</div>
            <p class="form-section-subtitle">Define a spending limit to stay on track financially.</p>

            <form method="POST" action="" data-validate>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:18px;">
                    <div>
                        <label class="form-label-custom">Month *</label>
                        <div class="form-select-wrapper">
                            <select name="month" class="form-select-custom" onchange="this.form.submit()">
                                <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?= $m ?>" <?= $month === $m ? 'selected' : '' ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="form-label-custom">Year *</label>
                        <div class="form-select-wrapper">
                            <select name="year" class="form-select-custom" onchange="this.form.submit()">
                                <?php for ($y = date('Y')+1; $y >= date('Y')-2; $y--): ?>
                                <option value="<?= $y ?>" <?= $year === $y ? 'selected' : '' ?>><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div style="margin-bottom:24px;">
                    <label class="form-label-custom">Budget Amount (₹) *</label>
                    <input type="number" name="monthly_budget" class="form-control-custom"
                        placeholder="e.g. 10000"
                        value="<?= e($existing['monthly_budget'] ?? '') ?>"
                        step="0.01" min="1" required>
                    <?php if ($existing): ?>
                    <p style="font-size:11px;color:var(--success);margin-top:5px;">✅ Budget already set for this month. Submitting will update it.</p>
                    <?php else: ?>
                    <p style="font-size:11px;color:var(--muted);margin-top:5px;">No budget set for <?= date('F Y', mktime(0,0,0,$month,1,$year)) ?> yet.</p>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn-primary-custom">
                    <?= $existing ? '💾 Update Budget' : '🎯 Set Budget' ?>
                </button>
            </form>
        </div>

        <!-- Budget History -->
        <div class="content-card fade-in">
            <div class="card-header-custom">
                <div class="card-title"><span class="icon">📅</span> Budget History</div>
            </div>
            <?php if (empty($allBudgets)): ?>
            <div class="empty-state" style="padding:32px 20px;">
                <div class="empty-icon">🎯</div>
                <p>No budgets set yet.</p>
            </div>
            <?php else: ?>
            <div style="overflow-x:auto;">
            <table class="table-custom">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Budget</th>
                        <th>Spent</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($allBudgets as $row):
                    $pct = $row['monthly_budget'] > 0 ? ($row['spent'] / $row['monthly_budget']) * 100 : 0;
                    $statusClass = $pct < 70 ? 'safe' : ($pct < 90 ? 'warning' : 'danger');
                    $statusLabel = $pct < 70 ? '✅ On Track' : ($pct < 90 ? '⚠️ Caution' : '🚨 Over');
                ?>
                <tr>
                    <td style="font-weight:600;"><?= date('M Y', mktime(0,0,0,$row['month'],1,$row['year'])) ?></td>
                    <td class="amount-neutral"><?= formatCurrency($row['monthly_budget']) ?></td>
                    <td class="amount-negative"><?= formatCurrency($row['spent']) ?></td>
                    <td>
                        <span style="font-size:11px;font-weight:600;color:var(--<?= $statusClass === 'safe' ? 'success' : ($statusClass === 'warning' ? 'warning' : 'danger') ?>)">
                            <?= $statusLabel ?>
                        </span>
                        <div class="budget-bar-track" style="width:80px;display:inline-block;vertical-align:middle;margin-left:6px;">
                            <div class="budget-bar-fill <?= $statusClass ?>" data-pct="<?= $pct ?>" style="width:0%"></div>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php endif; ?>
        </div>

    </div>

</div>
</div>
</div>
<script src="/student-budget-system/assets/js/script.js"></script>
</body>
</html>
