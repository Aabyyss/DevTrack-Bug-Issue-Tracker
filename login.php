<?php
require_once 'config/db.php';
require_once 'config/auth.php';

if (is_logged_in()) { header('Location: dashboard.php'); exit; }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } else {
        $stmt = $pdo->prepare("SELECT id, name, password FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$pageTitle = 'Sign In';
include 'includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <div class="auth-logo"><span class="dot">&gt;_</span> DevTrack</div>
        <p class="auth-sub">Sign in to triage your team's issues</p>

        <?php if ($error): ?>
            <div class="auth-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <?= csrf_field() ?>
            <div class="field">
                <label>Email</label>
                <input type="email" name="email" placeholder="you@company.com" required autofocus>
            </div>
            <div class="field">
                <label>Password</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
            <button class="btn btn-primary btn-block" type="submit">$ sign-in</button>
        </form>

        <div class="auth-demo">
            // demo credentials (after running sql/seed.sql)<br>
            sara@devtrack.test / password123<br>
            imran@devtrack.test / password123
        </div>

        <p class="auth-link">No account? <a href="register.php">Create one</a></p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
