<?php
require_once 'config/db.php';
require_once 'config/auth.php';
require_login();

$user   = current_user($pdo);
$userId = current_user_id();

$filterStatus = $_GET['status'] ?? '';

$sql = "
    SELECT i.*, p.key_prefix, p.name AS project_name
    FROM issues i
    JOIN projects p ON p.id = i.project_id
    WHERE i.assignee_id = ?
";
$params = [$userId];

if ($filterStatus !== '') {
    $sql .= " AND i.status = ?";
    $params[] = $filterStatus;
}
$sql .= " ORDER BY FIELD(i.severity,'critical','high','medium','low'), i.updated_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$issues = $stmt->fetchAll();

$statusLabels = ['todo' => 'Todo', 'in_progress' => 'In Progress', 'review' => 'Review', 'done' => 'Done'];

$pageTitle = 'My Issues';
include 'includes/header.php';
?>

<div class="app-shell">
    <?php $activeNav = 'my-issues'; include 'includes/sidebar.php'; ?>

    <main class="main">
        <div class="page-header">
            <div class="page-eyebrow prompt">assigned to me</div>
            <div class="page-title">My Issues</div>
            <div class="page-subtitle">Everything across all projects that's on your plate.</div>
        </div>

        <form method="GET" class="filter-bar">
            <select name="status" onchange="this.form.submit()">
                <option value="">All statuses</option>
                <?php foreach ($statusLabels as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $filterStatus === $k ? 'selected' : '' ?>><?= $v ?></option>
                <?php endforeach; ?>
            </select>
        </form>

        <div class="card">
            <?php if (empty($issues)): ?>
                <div class="empty-state">
                    <span class="prompt">queue is empty</span>
                    Nothing assigned to you right now. 🎉
                </div>
            <?php else: ?>
                <?php foreach ($issues as $issue): ?>
                    <div class="meta-row">
                        <div>
                            <a href="issue.php?id=<?= $issue['id'] ?>" style="color:var(--text-dim); font-size:0.88rem; font-weight:500;">
                                <?= htmlspecialchars($issue['title']) ?>
                            </a>
                            <div class="mono" style="font-size:0.72rem; color:var(--faint); margin-top:0.2rem;">
                                <?= htmlspecialchars($issue['key_prefix']) ?>-<?= $issue['issue_number'] ?> · <?= htmlspecialchars($issue['project_name']) ?> · updated <?= time_ago($issue['updated_at']) ?>
                            </div>
                        </div>
                        <div style="display:flex; gap:0.5rem; align-items:center;">
                            <span class="badge badge-neutral"><?= $statusLabels[$issue['status']] ?></span>
                            <span class="badge badge-<?= $issue['severity'] ?>"><?= $issue['severity'] ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php include 'includes/footer.php'; ?>
