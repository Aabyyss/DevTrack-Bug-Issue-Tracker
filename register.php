<?php
require_once 'config/db.php';
require_once 'config/auth.php';

if (is_logged_in()) { header('Location: dashboard.php'); exit; }

$error = '';
$colors = ['#7c8cff', '#ff9f43', '#5dd8ff', '#51cf66', '#ff5d5d', '#ffd166'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $email === '' || strlen($password) < 6) {
        $error = 'Please fill all fields. Password must be at least 6 characters.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'An account with that email already exists.';
        } else {
            $hash  = password_hash($password, PASSWORD_DEFAULT);
            $color = $colors[array_rand($colors)];
            $stmt  = $pdo->prepare("INSERT INTO users (name, email, password, avatar_color) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hash, $color]);

            $_SESSION['user_id']   = $pdo->lastInsertId();
            $_SESSION['user_name'] = $name;
            header('Location: dashboard.php');
            exit;
        }
    }
}

$pageTitle = 'Create Account';
include 'includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <div class="auth-logo"><span class="dot">&gt;_</span> DevTrack</div>
        <p class="auth-sub">Create your account</p>

        <?php if ($error): ?>
            <div class="auth-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <?= csrf_field() ?>
            <div class="field">
                <label>Full Name</label>
                <input type="text" name="name" placeholder="Jane Doe" required autofocus value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Email</label>
                <input type="email" name="email" placeholder="you@company.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Password</label>
                <input type="password" name="password" placeholder="Min 6 characters" required minlength="6">
            </div>
            <button class="btn btn-primary btn-block" type="submit">$ create-account</button>
        </form>

        <p class="auth-link">Already have an account? <a href="login.php">Sign in</a></p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
