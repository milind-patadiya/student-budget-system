<?php
// reports.php
require_once 'config/db.php';
require_once 'config/layout.php';
requireLogin();

$uid = $_SESSION['user_id'];

// Selected month/year
$filterMonth = (int)($_GET['month'] ?? date('m'));
$filterYear  = (int)($_GET['year']  ?? date('Y'));

// Monthly income
$stmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) as total FROM income WHERE user_id=? AND MONTH(date)=? AND YEAR(date)=?");
$stmt->bind_param("iii", $uid, $filterMonth, $filterYear);
$stmt->execute();
$monthIncome = (float)$stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Monthly expenses
$stmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) as total FROM expenses WHERE user_id=? AND MONTH(date)=? AND YEAR(date)=?");
$stmt->bind_param("iii", $uid, $filterMonth, $filterYear);
$stmt->execute();
$monthExpenses = (float)$stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Budget for month
$stmt = $conn->prepare("SELECT monthly_budget FROM budget WHERE user_id=? AND month=? AND year=?");
$stmt->bind_param("iii", $uid, $filterMonth, $filterYear);
$stmt->execute();
$budRow = $stmt->get_result()->fetch_assoc();
$stmt->close();
$monthBudget = $budRow ? (float)$budRow['monthly_budget'] : 0;

$balance    = $monthIncome - $monthExpenses;
$budgetPct  = $monthBudget > 0 ? ($monthExpenses / $monthBudget) * 100 : 0;

// Category-wise spending this month
$stmt = $conn->prepare("SELECT category, SUM(amount) as total, COUNT(*) as count FROM expenses WHERE user_id=? AND MONTH(date)=? AND YEAR(date)=? GROUP BY category ORDER BY total DESC");
$stmt->bind_param("iii", $uid, $filterMonth, $filterYear);
$stmt->execute();
$catData = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Monthly trend – last 6 months
$trend = [];
for ($i = 5; $i >= 0; $i--) {
    $ts  = mktime(0, 0, 0, date('m') - $i, 1, date('Y'));
    $m   = (int)date('m', $ts);
    $y   = (int)date('Y', $ts);

    $s1 = $conn->prepare("SELECT COALESCE(SUM(amount),0) as t FROM income WHERE user_id=? AND MONTH(date)=? AND YEAR(date)=?");
    $s1->bind_param("iii", $uid, $m, $y);
    $s1->execute();
    $inc = (float)$s1->get_result()->fetch_assoc()['t'];
    $s1->close();

    $s2 = $conn->prepare("SELECT COALESCE(SUM(amount),0) as t FROM expenses WHERE user_id=? AND MONTH(date)=? AND YEAR(date)=?");
    $s2->bind_param("iii", $uid, $m, $y);
    $s2->execute();
    $exp = (float)$s2->get_result()->fetch_assoc()['t'];
    $s2->close();

    $trend[] = [
        'label'    => date('M', $ts),
        'income'   => $inc,
        'expenses' => $exp,
    ];
}

// Daily expense breakdown this month
$stmt = $conn->prepare("SELECT date, SUM(amount) as total FROM expenses WHERE user_id=? AND MONTH(date)=? AND YEAR(date)=? GROUP BY date ORDER BY date ASC");
$stmt->bind_param("iii", $uid, $filterMonth, $filterYear);
$stmt->execute();
$dailyData = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Income sources this month
$stmt = $conn->prepare("SELECT source, SUM(amount) as total FROM income WHERE user_id=? AND MONTH(date)=? AND YEAR(date)=? GROUP BY source ORDER BY total DESC");
$stmt->bind_param("iii", $uid, $filterMonth, $filterYear);
$stmt->execute();
$incomeSources = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$catColors = ['Food'=>'#F59E0B','Travel'=>'#06B6D4','Rent'=>'#EF4444','Entertainment'=>'#8B5CF6','Other'=>'#64748B'];
$catEmoji  = ['Food'=>'🍔','Travel'=>'✈️','Rent'=>'🏠','Entertainment'=>'🎬','Other'=>'📦'];

renderHead('Reports');
?>
<body>
<div class="app-layout">
<?php renderSidebar('reports'); ?>
<div class="main-content">
<?php renderTopbar('Financial Reports', 'Reports → Monthly Analysis'); ?>
<div class="page-body">

<!-- Month Filter -->
<div class="content-card fade-in" style="margin-bottom:20px;">
    <div class="card-body-custom" style="padding:14px 20px;">
        <form method="GET" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
            <span style="font-size:13px;font-weight:600;color:var(--dark);">📅 Report for:</span>
            <div class="form-select-wrapper" style="width:160px;">
                <select name="month" class="form-select-custom" style="padding:7px 28px 7px 10px;font-size:13px;">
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
            <button type="submit" class="btn-primary-custom" style="padding:7px 16px;font-size:12px;">📊 Generate Report</button>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="stat-cards fade-in" style="margin-bottom:20px;">
    <div class="stat-card income fade-in-1">
        <div class="stat-icon">💚</div>
        <div class="stat-label">Month Income</div>
        <div class="stat-value"><?= formatCurrency($monthIncome) ?></div>
        <span class="stat-badge up"><?= date('F Y', mktime(0,0,0,$filterMonth,1,$filterYear)) ?></span>
    </div>
    <div class="stat-card expenses fade-in-2">
        <div class="stat-icon">❤️</div>
        <div class="stat-label">Month Expenses</div>
        <div class="stat-value"><?= formatCurrency($monthExpenses) ?></div>
        <span class="stat-badge down"><?= count($catData) ?> categories</span>
    </div>
    <div class="stat-card balance fade-in-3">
        <div class="stat-icon">💎</div>
        <div class="stat-label">Net Savings</div>
        <div class="stat-value"><?= formatCurrency($balance) ?></div>
        <span class="stat-badge <?= $balance >= 0 ? 'up' : 'down' ?>"><?= $balance >= 0 ? '✅ Saved' : '⚠️ Deficit' ?></span>
    </div>
    <div class="stat-card budget fade-in-4">
        <div class="stat-icon">🎯</div>
        <div class="stat-label">Budget Used</div>
        <div class="stat-value"><?= $monthBudget > 0 ? number_format($budgetPct, 1) . '%' : 'N/A' ?></div>
        <?php if ($monthBudget > 0): ?>
        <span class="stat-badge <?= $budgetPct < 70 ? 'up' : ($budgetPct < 90 ? 'neutral' : 'down') ?>">of <?= formatCurrency($monthBudget) ?></span>
        <?php else: ?>
        <span class="stat-badge neutral">No budget set</span>
        <?php endif; ?>
    </div>
</div>

<!-- Charts Row -->
<div class="grid-2">

    <!-- Category Breakdown -->
    <div class="content-card fade-in">
        <div class="card-header-custom">
            <div class="card-title"><span class="icon">🗂️</span> Spending by Category</div>
            <span style="font-size:11px;color:var(--muted);"><?= date('F Y', mktime(0,0,0,$filterMonth,1,$filterYear)) ?></span>
        </div>
        <div class="card-body-custom">
            <?php if (empty($catData)): ?>
            <div class="empty-state" style="padding:20px;"><div class="empty-icon">📊</div><p>No expenses this month.</p></div>
            <?php else: ?>
            <div class="category-list">
                <?php foreach ($catData as $cat):
                    $pct = $monthExpenses > 0 ? ($cat['total'] / $monthExpenses) * 100 : 0;
                    $clr = $catColors[$cat['category']] ?? '#64748B';
                    $emoji = $catEmoji[$cat['category']] ?? '📦';
                ?>
                <div class="category-item">
                    <div class="category-item-header">
                        <div>
                            <span class="category-item-name"><?= $emoji ?> <?= e($cat['category']) ?></span>
                            <span style="font-size:11px;color:var(--muted);margin-left:6px;">(<?= $cat['count'] ?> transactions)</span>
                        </div>
                        <span class="category-item-amount"><?= formatCurrency($cat['total']) ?> · <?= number_format($pct, 1) ?>%</span>
                    </div>
                    <div class="category-mini-bar">
                        <div class="category-mini-fill" data-pct="<?= $pct ?>" style="width:0%;background:<?= $clr ?>"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="divider" style="margin:16px 0 12px;"></div>
            <div style="display:flex;justify-content:space-between;font-size:13px;font-weight:700;">
                <span style="color:var(--muted);">Total Spent</span>
                <span class="amount-negative"><?= formatCurrency($monthExpenses) ?></span>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Budget Summary -->
    <div class="content-card fade-in">
        <div class="card-header-custom">
            <div class="card-title"><span class="icon">🎯</span> Budget Summary</div>
            <a href="/student-budget-system/budget/set_budget.php" class="btn-edit-custom" style="font-size:11px;padding:4px 10px;">
                <?= $monthBudget > 0 ? 'Edit' : 'Set Budget' ?>
            </a>
        </div>
        <div class="card-body-custom">
            <?php if ($monthBudget > 0): ?>
            <div style="margin-bottom:20px;">
                <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                    <span style="font-size:13px;color:var(--muted);">Monthly Budget</span>
                    <span style="font-size:13px;font-weight:700;font-family:var(--font-mono);"><?= formatCurrency($monthBudget) ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                    <span style="font-size:13px;color:var(--muted);">Amount Spent</span>
                    <span style="font-size:13px;font-weight:700;font-family:var(--font-mono);color:var(--danger);"><?= formatCurrency($monthExpenses) ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:16px;">
                    <span style="font-size:13px;color:var(--muted);">Remaining</span>
                    <?php $rem = $monthBudget - $monthExpenses; ?>
                    <span style="font-size:13px;font-weight:700;font-family:var(--font-mono);color:<?= $rem >= 0 ? 'var(--success)' : 'var(--danger)' ?>;">
                        <?= $rem >= 0 ? formatCurrency($rem) : '-' . formatCurrency(abs($rem)) ?>
                    </span>
                </div>
                <?php
                    $bClass = $budgetPct < 70 ? 'safe' : ($budgetPct < 90 ? 'warning' : 'danger');
                    $bLabel = $budgetPct < 70 ? '✅ On Track' : ($budgetPct < 90 ? '⚠️ Caution' : '🚨 Over Budget');
                ?>
                <div class="budget-bar-track" style="height:12px;">
                    <div class="budget-bar-fill <?= $bClass ?>" data-pct="<?= min($budgetPct, 100) ?>" style="width:0%"></div>
                </div>
                <div style="display:flex;justify-content:space-between;margin-top:8px;font-size:11px;color:var(--muted);">
                    <span><?= $bLabel ?></span>
                    <span><?= number_format($budgetPct, 1) ?>% used</span>
                </div>
            </div>

            <?php if ($budgetPct >= 100): ?>
            <div class="alert-custom alert-danger" style="margin:0;">
                🚨 You've exceeded your budget by <?= formatCurrency($monthExpenses - $monthBudget) ?>!
            </div>
            <?php elseif ($budgetPct >= 90): ?>
            <div class="alert-custom alert-warning" style="margin:0;">
                ⚠️ Only <?= formatCurrency($monthBudget - $monthExpenses) ?> left in your budget. Spend carefully!
            </div>
            <?php else: ?>
            <div class="alert-custom alert-success" style="margin:0;">
                ✅ Great job! You have <?= formatCurrency($monthBudget - $monthExpenses) ?> remaining this month.
            </div>
            <?php endif; ?>

            <?php else: ?>
            <div class="empty-state" style="padding:24px 20px;">
                <div class="empty-icon">🎯</div>
                <p style="font-weight:600;margin-bottom:8px;">No budget set for <?= date('F Y', mktime(0,0,0,$filterMonth,1,$filterYear)) ?></p>
                <a href="/student-budget-system/budget/set_budget.php" class="btn-primary-custom" style="font-size:12px;padding:8px 16px;">Set Monthly Budget</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Monthly Trend Table -->
<div class="content-card fade-in">
    <div class="card-header-custom">
        <div class="card-title"><span class="icon">📈</span> 6-Month Financial Trend</div>
    </div>
    <div style="overflow-x:auto;">
    <table class="table-custom">
        <thead>
            <tr>
                <th>Month</th>
                <th>Income</th>
                <th>Expenses</th>
                <th>Net</th>
                <th>Savings Rate</th>
                <th>Visual</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($trend as $t):
            $net     = $t['income'] - $t['expenses'];
            $savRate = $t['income'] > 0 ? ($net / $t['income']) * 100 : 0;
            $maxVal  = max(array_map(fn($r) => max($r['income'], $r['expenses']), $trend)) ?: 1;
            $expPct  = ($t['expenses'] / $maxVal) * 100;
            $incPct  = ($t['income'] / $maxVal) * 100;
        ?>
        <tr>
            <td style="font-weight:600;"><?= $t['label'] ?></td>
            <td class="amount-positive">+<?= formatCurrency($t['income']) ?></td>
            <td class="amount-negative">-<?= formatCurrency($t['expenses']) ?></td>
            <td class="<?= $net >= 0 ? 'amount-positive' : 'amount-negative' ?>"><?= ($net >= 0 ? '+' : '') . formatCurrency($net) ?></td>
            <td style="font-family:var(--font-mono);font-size:12px;color:<?= $savRate >= 0 ? 'var(--success)' : 'var(--danger)' ?>">
                <?= number_format($savRate, 1) ?>%
            </td>
            <td style="width:140px;padding-right:16px;">
                <div style="display:flex;flex-direction:column;gap:3px;">
                    <div style="height:4px;background:rgba(16,185,129,0.15);border-radius:4px;overflow:hidden;">
                        <div style="height:100%;width:<?= $incPct ?>%;background:var(--success);border-radius:4px;transition:width 0.6s;"></div>
                    </div>
                    <div style="height:4px;background:rgba(239,68,68,0.15);border-radius:4px;overflow:hidden;">
                        <div style="height:100%;width:<?= $expPct ?>%;background:var(--danger);border-radius:4px;transition:width 0.6s;"></div>
                    </div>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<!-- Income Sources + Daily Expenses -->
<div class="grid-2">

    <!-- Income sources -->
    <div class="content-card fade-in">
        <div class="card-header-custom">
            <div class="card-title"><span class="icon">💰</span> Income Sources</div>
            <span style="font-size:11px;color:var(--muted);"><?= date('F Y', mktime(0,0,0,$filterMonth,1,$filterYear)) ?></span>
        </div>
        <div class="card-body-custom">
            <?php if (empty($incomeSources)): ?>
            <div class="empty-state" style="padding:20px;"><div class="empty-icon">💸</div><p>No income this month.</p></div>
            <?php else: ?>
            <table class="table-custom">
                <thead><tr><th>Source</th><th>Amount</th><th>Share</th></tr></thead>
                <tbody>
                <?php foreach ($incomeSources as $src):
                    $pct = $monthIncome > 0 ? ($src['total'] / $monthIncome) * 100 : 0;
                ?>
                <tr>
                    <td style="font-weight:500;"><?= e($src['source']) ?></td>
                    <td class="amount-positive">+<?= formatCurrency($src['total']) ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span style="font-size:11px;color:var(--muted);"><?= number_format($pct, 1) ?>%</span>
                            <div style="width:50px;height:4px;background:var(--light);border-radius:4px;overflow:hidden;">
                                <div style="width:<?= $pct ?>%;height:100%;background:var(--success);border-radius:4px;"></div>
                            </div>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Daily Expenses -->
    <div class="content-card fade-in">
        <div class="card-header-custom">
            <div class="card-title"><span class="icon">📅</span> Daily Expenses</div>
            <span style="font-size:11px;color:var(--muted);"><?= date('F Y', mktime(0,0,0,$filterMonth,1,$filterYear)) ?></span>
        </div>
        <div class="card-body-custom">
            <?php if (empty($dailyData)): ?>
            <div class="empty-state" style="padding:20px;"><div class="empty-icon">📅</div><p>No daily data.</p></div>
            <?php else:
                $maxDaily = max(array_column($dailyData, 'total')) ?: 1;
            ?>
            <div style="display:flex;flex-direction:column;gap:8px;max-height:300px;overflow-y:auto;">
            <?php foreach ($dailyData as $d):
                $pct = ($d['total'] / $maxDaily) * 100;
            ?>
            <div>
                <div style="display:flex;justify-content:space-between;margin-bottom:3px;font-size:12px;">
                    <span style="color:var(--dark-3);"><?= date('d M (D)', strtotime($d['date'])) ?></span>
                    <span style="font-weight:700;font-family:var(--font-mono);color:var(--danger);"><?= formatCurrency($d['total']) ?></span>
                </div>
                <div style="height:5px;background:var(--light);border-radius:4px;overflow:hidden;">
                    <div style="height:100%;width:<?= $pct ?>%;background:linear-gradient(90deg,var(--danger),#F87171);border-radius:4px;transition:width 0.6s;"></div>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</div><!-- /page-body -->
</div>
</div>
<script src="/student-budget-system/assets/js/script.js"></script>
</body>
</html>
