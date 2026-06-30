<?php
/**
 * config/auth.php — session + auth helper functions.
 */

session_start();

function current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function current_user(PDO $pdo) {
    if (!is_logged_in()) return null;
    $stmt = $pdo->prepare("SELECT id, name, email, avatar_color FROM users WHERE id = ?");
    $stmt->execute([current_user_id()]);
    return $stmt->fetch();
}

/** Simple CSRF token helpers */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf() {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }
}

/** Check if the current user belongs to a given project */
function is_project_member(PDO $pdo, $projectId, $userId) {
    $stmt = $pdo->prepare("SELECT 1 FROM project_members WHERE project_id = ? AND user_id = ?");
    $stmt->execute([$projectId, $userId]);
    return (bool) $stmt->fetch();
}

function require_project_member(PDO $pdo, $projectId) {
    if (!is_project_member($pdo, $projectId, current_user_id())) {
        http_response_code(403);
        die('You do not have access to this project.');
    }
}

function log_activity(PDO $pdo, $issueId, $userId, $action, $details = '') {
    $stmt = $pdo->prepare(
        "INSERT INTO activity_log (issue_id, user_id, action, details) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$issueId, $userId, $action, $details]);
}

function time_ago($datetime) {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    return date('M j, Y', strtotime($datetime));
}
