<?php
require_once '../config/db.php';
require_once '../config/auth.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated.']);
    exit;
}

$input    = json_decode(file_get_contents('php://input'), true);
$issueId  = (int) ($input['issue_id'] ?? 0);
$newStatus = $input['status'] ?? '';
$userId   = current_user_id();

$validStatuses = ['todo', 'in_progress', 'review', 'done'];
if (!$issueId || !in_array($newStatus, $validStatuses, true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request.']);
    exit;
}

// Verify the user has access to this issue's project
$stmt = $pdo->prepare("SELECT i.*, p.key_prefix FROM issues i JOIN projects p ON p.id = i.project_id WHERE i.id = ?");
$stmt->execute([$issueId]);
$issue = $stmt->fetch();

if (!$issue) {
    http_response_code(404);
    echo json_encode(['error' => 'Issue not found.']);
    exit;
}

if (!is_project_member($pdo, $issue['project_id'], $userId)) {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied.']);
    exit;
}

if ($issue['status'] === $newStatus) {
    echo json_encode(['success' => true, 'unchanged' => true]);
    exit;
}

$stmt = $pdo->prepare("UPDATE issues SET status = ? WHERE id = ?");
$stmt->execute([$newStatus, $issueId]);

$labels = ['todo' => 'Todo', 'in_progress' => 'In Progress', 'review' => 'Review', 'done' => 'Done'];
log_activity($pdo, $issueId, $userId, 'status_changed', $labels[$issue['status']] . ' → ' . $labels[$newStatus]);

echo json_encode(['success' => true]);
