<?php
// login.php
require_once 'config/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: /student-budget-system/dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $conn->prepare("SELECT id, name, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                header('Location: /student-budget-system/dashboard.php');
                exit();
            } else {
                $error = 'Incorrect password. Please try again.';
            }
        } else {
            $error = 'No account found with that email address.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — Student Budget</title>
<link rel="stylesheet" href="/student-budget-system/assets/css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card fade-in">
        <div class="auth-logo">
            <div class="logo-icon">💰</div>
            <div class="logo-text">BudgetTrack<span>Student Finance System</span></div>
        </div>
        <h1 class="auth-title">Welcome back</h1>
        <p class="auth-subtitle">Sign in to manage your finances</p>

        <?php if ($error): ?>
        <div class="alert-custom alert-danger">⚠️ <?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div style="margin-bottom:16px;">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control"
                    placeholder="you@example.com"
                    value="<?= e($_POST['email'] ?? '') ?>"
                    required autocomplete="email">
            </div>
            <div style="margin-bottom:22px;">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control"
                    placeholder="••••••••"
                    required autocomplete="current-password">
            </div>
            <button type="submit" class="btn-auth">Sign In →</button>
        </form>

        <div class="auth-link">
            Don't have an account? <a href="/student-budget-system/register.php">Create one free</a>
        </div>
    </div>
</div>
<script src="/student-budget-system/assets/js/script.js"></script>
</body>
</html>
