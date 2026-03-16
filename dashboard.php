<?php
// dashboard.php
require_once 'config/db.php';
require_once 'config/layout.php';
requireLogin();

$uid   = $_SESSION['user_id'];
$month = (int)date('m');
$year  = (int)date('Y');

// Total income this month
$res = $conn->prepare("SELECT COALESCE(SUM(amount),0) as total FROM income WHERE user_id=? AND MONTH(date)=? AND YEAR(date)=?");
$res->bind_param("iii", $uid, $month, $year);
$res->execute();
$monthIncome = $res->get_result()->fetch_assoc()['total'];
$res->close();

// Total income all time
$res = $conn->prepare("SELECT COALESCE(SUM(amount),0) as total FROM income WHERE user_id=?");
$res->bind_param("i", $uid);
$res->execute();
$totalIncome = $res->get_result()->fetch_assoc()['total'];
$res->close();

// Total expenses this month
$res = $conn->prepare("SELECT COALESCE(SUM(amount),0) as total FROM expenses WHERE user_id=? AND MONTH(date)=? AND YEAR(date)=?");
$res->bind_param("iii", $uid, $month, $year);
$res->execute();
$monthExpenses = $res->get_result()->fetch_assoc()['total'];
$res->close();

// Total expenses all time
$res = $conn->prepare("SELECT COALESCE(SUM(amount),0) as total FROM expenses WHERE user_id=?");
$res->bind_param("i", $uid);
$res->execute();
$totalExpenses = $res->get_result()->fetch_assoc()['total'];
$res->close();

$balance = $totalIncome - $totalExpenses;

// Budget this month
$res = $conn->prepare("SELECT monthly_budget FROM budget WHERE user_id=? AND month=? AND year=?");
$res->bind_param("iii", $uid, $month, $year);
$res->execute();
$budgetRow = $res->get_result()->fetch_assoc();
$res->close();
$budget = $budgetRow ? $budgetRow['monthly_budget'] : 0;
$budgetPct = $budget > 0 ? ($monthExpenses / $budget) * 100 : 0;
$budgetClass = $budgetPct < 70 ? 'safe' : ($budgetPct < 90 ? 'warning' : 'danger');

// Recent income (5)
$res = $conn->prepare("SELECT * FROM income WHERE user_id=? ORDER BY date DESC, id DESC LIMIT 5");
$res->bind_param("i", $uid);
$res->execute();
$recentIncome = $res->get_result()->fetch_all(MYSQLI_ASSOC);
$res->close();

// Recent expenses (5)
$res = $conn->prepare("SELECT * FROM expenses WHERE user_id=? ORDER BY date DESC, id DESC LIMIT 5");
$res->bind_param("i", $uid);
$res->execute();
$recentExpenses = $res->get_result()->fetch_all(MYSQLI_ASSOC);
$res->close();

// Category breakdown this month
$res = $conn->prepare("SELECT category, SUM(amount) as total FROM expenses WHERE user_id=? AND MONTH(date)=? AND YEAR(date)=? GROUP BY category ORDER BY total DESC");
$res->bind_param("iii", $uid, $month, $year);
$res->execute();
$categories = $res->get_result()->fetch_all(MYSQLI_ASSOC);
$res->close();

$catColors = [
    'Food'          => '#F59E0B',
    'Travel'        => '#06B6D4',
    'Rent'          => '#EF4444',
    'Entertainment' => '#8B5CF6',
    'Other'         => '#64748B',
];
$catEmoji = ['Food'=>'🍔','Travel'=>'✈️','Rent'=>'🏠','Entertainment'=>'🎬','Other'=>'📦'];

renderHead('Dashboard');
?>
<body>
<div class="app-layout">
<?php renderSidebar('dashboard'); ?>
<div class="main-content">
<?php renderTopbar('Dashboard', date('F Y') . ' Overview'); ?>

<div class="page-body">

    <!-- Budget warning -->
    <?php if ($budget > 0 && $budgetPct >= 90): ?>
    <div class="alert-custom alert-danger fade-in">
        🚨 <strong>Budget Alert!</strong> You've used <?= number_format($budgetPct, 1) ?>% of your <?= formatCurrency($budget) ?> monthly budget. Spending: <?= formatCurrency($monthExpenses) ?>
    </div>
    <?php elseif ($budget > 0 && $budgetPct >= 70): ?>
    <div class="alert-custom alert-warning fade-in">
        ⚠️ <strong>Heads Up!</strong> You've used <?= number_format($budgetPct, 1) ?>% of your <?= formatCurrency($budget) ?> monthly budget. <?= formatCurrency($budget - $monthExpenses) ?> remaining.
    </div>
    <?php endif; ?>

    <!-- Stat Cards -->
    <div class="stat-cards">
        <div class="stat-card income fade-in fade-in-1">
            <div class="stat-icon">💚</div>
            <div class="stat-label">Total Income</div>
            <div class="stat-value"><?= formatCurrency($totalIncome) ?></div>
            <span class="stat-badge up">↑ This month: <?= formatCurrency($monthIncome) ?></span>
        </div>
        <div class="stat-card expenses fade-in fade-in-2">
            <div class="stat-icon">❤️</div>
            <div class="stat-label">Total Expenses</div>
            <div class="stat-value"><?= formatCurrency($totalExpenses) ?></div>
            <span class="stat-badge down">↓ This month: <?= formatCurrency($monthExpenses) ?></span>
        </div>
        <div class="stat-card balance fade-in fade-in-3">
            <div class="stat-icon">💎</div>
            <div class="stat-label">Balance</div>
            <div class="stat-value"><?= formatCurrency($balance) ?></div>
            <span class="stat-badge <?= $balance >= 0 ? 'up' : 'down' ?>"><?= $balance >= 0 ? '✅ Positive' : '⚠️ Negative' ?></span>
        </div>
        <div class="stat-card budget fade-in fade-in-4">
            <div class="stat-icon">🎯</div>
            <div class="stat-label">Monthly Budget</div>
            <div class="stat-value"><?= $budget > 0 ? formatCurrency($budget) : 'Not Set' ?></div>
            <?php if ($budget > 0): ?>
            <span class="stat-badge <?= $budgetPct < 70 ? 'up' : ($budgetPct < 90 ? 'neutral' : 'down') ?>">
                <?= number_format($budgetPct, 1) ?>% used
            </span>
            <?php else: ?>
            <a href="/student-budget-system/budget/set_budget.php" style="font-size:11px;color:var(--warning);font-weight:600;">+ Set Budget</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Budget Progress + Categories -->
    <div class="grid-2">
        <!-- Budget Bar -->
        <?php if ($budget > 0): ?>
        <div class="content-card fade-in">
            <div class="card-header-custom">
                <div class="card-title"><span class="icon">🎯</span> Budget Progress — <?= date('F') ?></div>
                <a href="/student-budget-system/budget/set_budget.php" class="btn-edit-custom" style="font-size:11px;padding:4px 10px;">Edit</a>
            </div>
            <div class="card-body-custom">
                <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                    <span style="font-size:13px;color:var(--muted);">Spent</span>
                    <span style="font-size:13px;font-weight:700;font-family:var(--font-mono)"><?= formatCurrency($monthExpenses) ?> / <?= formatCurrency($budget) ?></span>
                </div>
                <div class="budget-bar-wrap">
                    <div class="budget-bar-track">
                        <div class="budget-bar-fill <?= $budgetClass ?>" data-pct="<?= $budgetPct ?>" style="width:0%"></div>
                    </div>
                    <div class="budget-bar-labels">
                        <span>₹0</span>
                        <span><?= formatCurrency($budget) ?></span>
                    </div>
                </div>
                <p style="font-size:12px;color:var(--muted);margin-top:8px;">
                    <?php if ($budget > $monthExpenses): ?>
                    <?= formatCurrency($budget - $monthExpenses) ?> remaining this month
                    <?php else: ?>
                    Over budget by <?= formatCurrency($monthExpenses - $budget) ?>
                    <?php endif; ?>
                </p>
            </div>
        </div>
        <?php else: ?>
        <div class="content-card fade-in" style="display:flex;align-items:center;justify-content:center;">
            <div class="empty-state" style="padding:30px 20px;">
                <div class="empty-icon">🎯</div>
                <p style="font-weight:600;margin-bottom:8px;">No budget set for <?= date('F') ?></p>
                <a href="/student-budget-system/budget/set_budget.php" class="btn-primary-custom" style="font-size:12px;padding:8px 16px;">Set Monthly Budget</a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Category Breakdown -->
        <div class="content-card fade-in">
            <div class="card-header-custom">
                <div class="card-title"><span class="icon">🗂️</span> Spending by Category</div>
                <span style="font-size:11px;color:var(--muted);"><?= date('F Y') ?></span>
            </div>
            <div class="card-body-custom">
                <?php if (empty($categories)): ?>
                <div class="empty-state" style="padding:20px;">
                    <div class="empty-icon">📊</div>
                    <p>No expenses this month</p>
                </div>
                <?php else: ?>
                <div class="category-list">
                    <?php foreach ($categories as $cat):
                        $pct = $monthExpenses > 0 ? ($cat['total'] / $monthExpenses) * 100 : 0;
                        $clr = $catColors[$cat['category']] ?? '#64748B';
                        $emoji = $catEmoji[$cat['category']] ?? '📦';
                    ?>
                    <div class="category-item">
                        <div class="category-item-header">
                            <span class="category-item-name"><?= $emoji ?> <?= e($cat['category']) ?></span>
                            <span class="category-item-amount"><?= formatCurrency($cat['total']) ?> (<?= number_format($pct, 0) ?>%)</span>
                        </div>
                        <div class="category-mini-bar">
                            <div class="category-mini-fill" data-pct="<?= $pct ?>" style="width:0%;background:<?= $clr ?>"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Transactions -->
    <div class="grid-2">
        <!-- Recent Income -->
        <div class="content-card fade-in">
            <div class="card-header-custom">
                <div class="card-title"><span class="icon">📈</span> Recent Income</div>
                <a href="/student-budget-system/income/view_income.php" class="btn-secondary-custom" style="font-size:11px;padding:5px 12px;">View All</a>
            </div>
            <?php if (empty($recentIncome)): ?>
            <div class="empty-state"><div class="empty-icon">💸</div><p>No income recorded yet.<br><a href="/student-budget-system/income/add_income.php">Add income →</a></p></div>
            <?php else: ?>
            <table class="table-custom">
                <thead><tr><th>Source</th><th>Date</th><th>Amount</th></tr></thead>
                <tbody>
                <?php foreach ($recentIncome as $row): ?>
                <tr>
                    <td><?= e($row['source']) ?></td>
                    <td style="color:var(--muted);font-size:12px;"><?= date('d M', strtotime($row['date'])) ?></td>
                    <td class="amount-positive">+<?= formatCurrency($row['amount']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <!-- Recent Expenses -->
        <div class="content-card fade-in">
            <div class="card-header-custom">
                <div class="card-title"><span class="icon">📉</span> Recent Expenses</div>
                <a href="/student-budget-system/expenses/view_expenses.php" class="btn-secondary-custom" style="font-size:11px;padding:5px 12px;">View All</a>
            </div>
            <?php if (empty($recentExpenses)): ?>
            <div class="empty-state"><div class="empty-icon">🛒</div><p>No expenses recorded yet.<br><a href="/student-budget-system/expenses/add_expense.php">Add expense →</a></p></div>
            <?php else: ?>
            <table class="table-custom">
                <thead><tr><th>Category</th><th>Description</th><th>Amount</th></tr></thead>
                <tbody>
                <?php foreach ($recentExpenses as $row):
                    $catClass = 'badge-' . strtolower($row['category']);
                ?>
                <tr>
                    <td><span class="badge-category <?= $catClass ?>"><?= $catEmoji[$row['category']] ?? '📦' ?> <?= e($row['category']) ?></span></td>
                    <td style="color:var(--muted);font-size:12px;"><?= e(substr($row['description'] ?? '', 0, 20)) ?></td>
                    <td class="amount-negative">-<?= formatCurrency($row['amount']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

</div><!-- /page-body -->
</div><!-- /main-content -->
</div><!-- /app-layout -->
<script src="/student-budget-system/assets/js/script.js"></script>
</body>
</html>
