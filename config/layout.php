<?php
// config/layout.php - Shared layout helpers

function renderHead($title = 'Student Budget') {
    $base = '/student-budget-system';
    echo '<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>' . e($title) . ' — Student Budget</title>
<link rel="stylesheet" href="' . $base . '/assets/css/style.css">
<link rel="icon" href="data:image/svg+xml,<svg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 100 100\'><text y=\'.9em\' font-size=\'90\'>💰</text></svg>">
</head>';
}

function renderSidebar($active = '') {
    $base = '/student-budget-system';
    $user = $_SESSION['user_name'] ?? 'Student';
    $initials = strtoupper(substr($user, 0, 2));
    echo '
    <div id="sidebarOverlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:99;" onclick="this.style.display=\'none\';document.getElementById(\'sidebar\').classList.remove(\'open\')"></div>
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon">💰</div>
            <div class="brand-name">BudgetTrack<small>Student Finance</small></div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section-label">Main</div>
            <a href="' . $base . '/dashboard.php" class="nav-item ' . ($active === 'dashboard' ? 'active' : '') . '">
                <span class="nav-icon">📊</span> Dashboard
            </a>

            <div class="nav-section-label">Finance</div>
            <a href="' . $base . '/income/add_income.php" class="nav-item ' . ($active === 'add_income' ? 'active' : '') . '">
                <span class="nav-icon">➕</span> Add Income
            </a>
            <a href="' . $base . '/income/view_income.php" class="nav-item ' . ($active === 'view_income' ? 'active' : '') . '">
                <span class="nav-icon">📈</span> Income History
            </a>
            <a href="' . $base . '/expenses/add_expense.php" class="nav-item ' . ($active === 'add_expense' ? 'active' : '') . '">
                <span class="nav-icon">➖</span> Add Expense
            </a>
            <a href="' . $base . '/expenses/view_expenses.php" class="nav-item ' . ($active === 'view_expenses' ? 'active' : '') . '">
                <span class="nav-icon">📉</span> Expense History
            </a>

            <div class="nav-section-label">Planning</div>
            <a href="' . $base . '/budget/set_budget.php" class="nav-item ' . ($active === 'budget' ? 'active' : '') . '">
                <span class="nav-icon">🎯</span> Set Budget
            </a>
            <a href="' . $base . '/reports.php" class="nav-item ' . ($active === 'reports' ? 'active' : '') . '">
                <span class="nav-icon">📋</span> Reports
            </a>
        </nav>
        <div class="sidebar-footer">
            <div class="user-info">
                <div class="user-avatar">' . $initials . '</div>
                <div>
                    <div class="user-name">' . e($user) . '</div>
                    <div class="user-role">Student</div>
                </div>
            </div>
            <a href="' . $base . '/logout.php" class="btn-logout">
                <span>🚪</span> Sign Out
            </a>
        </div>
    </aside>';
}

function renderTopbar($title, $breadcrumb = '') {
    echo '
    <header class="topbar">
        <div class="topbar-left">
            <button class="hamburger" id="hamburger" onclick="document.getElementById(\'sidebar\').classList.toggle(\'open\');document.getElementById(\'sidebarOverlay\').style.display=\'block\'">☰</button>
            <div>
                <div class="page-title">' . e($title) . '</div>
                ' . ($breadcrumb ? '<div class="page-breadcrumb">' . e($breadcrumb) . '</div>' : '') . '
            </div>
        </div>
        <div class="topbar-right">
            <div class="topbar-date" id="topbarDate"></div>
        </div>
    </header>';
}
?>
