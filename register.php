<?php
// register.php
require_once 'config/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: /student-budget-system/dashboard.php');
    exit();
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (empty($name) || empty($email) || empty($password) || empty($confirm)) {
        $error = 'Please fill in all fields.';
    } elseif (strlen($name) < 2) {
        $error = 'Name must be at least 2 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Check if email already exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = 'An account with this email already exists.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $name, $email, $hashed);
            if ($stmt->execute()) {
                $success = 'Account created! You can now sign in.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
            $stmt->close();
        }
        $check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register — Student Budget</title>
<link rel="stylesheet" href="/student-budget-system/assets/css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card fade-in">
        <div class="auth-logo">
            <div class="logo-icon">💰</div>
            <div class="logo-text">BudgetTrack<span>Student Finance System</span></div>
        </div>
        <h1 class="auth-title">Create account</h1>
        <p class="auth-subtitle">Start tracking your finances today</p>

        <?php if ($error): ?>
        <div class="alert-custom alert-danger">⚠️ <?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="alert-custom alert-success">✅ <?= e($success) ?> <a href="/student-budget-system/login.php" style="color:inherit;font-weight:700;">Sign in →</a></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div style="margin-bottom:14px;">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control"
                    placeholder="Your full name"
                    value="<?= e($_POST['name'] ?? '') ?>"
                    required minlength="2">
            </div>
            <div style="margin-bottom:14px;">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control"
                    placeholder="you@example.com"
                    value="<?= e($_POST['email'] ?? '') ?>"
                    required>
            </div>
            <div style="margin-bottom:14px;">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control"
                    placeholder="Min. 6 characters"
                    required minlength="6">
            </div>
            <div style="margin-bottom:22px;">
                <label class="form-label">Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control"
                    placeholder="Repeat password"
                    required minlength="6">
            </div>
            <button type="submit" class="btn-auth">Create Account →</button>
        </form>

        <div class="auth-link">
            Already have an account? <a href="/student-budget-system/login.php">Sign in</a>
        </div>
    </div>
</div>
<script src="/student-budget-system/assets/js/script.js"></script>
</body>
</html>
