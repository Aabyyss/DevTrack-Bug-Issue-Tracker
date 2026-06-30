<?php
require_once 'config/db.php';
require_once 'config/auth.php';
require_login();

$user   = current_user($pdo);
$userId = current_user_id();

// Projects this user belongs to
$stmt = $pdo->prepare("SELECT project_id FROM project_members WHERE user_id = ?");
$stmt->execute([$userId]);
$projectIds = array_column($stmt->fetchAll(), 'project_id');

if (empty($projectIds)) {
    $stats = ['total' => 0, 'open' => 0, 'done' => 0, 'critical_open' => 0];
    $severityCounts = ['critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0];
    $recentIssues = [];
} else {
    $placeholders = implode(',', array_fill(0, count($projectIds), '?'));

    // Overall stats
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status != 'done' THEN 1 ELSE 0 END) AS open,
            SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) AS done,
            SUM(CASE WHEN status != 'done' AND severity = 'critical' THEN 1 ELSE 0 END) AS critical_open
        FROM issues WHERE project_id IN ($placeholders)
    ");
    $stmt->execute($projectIds);
    $stats = $stmt->fetch();

    // Severity breakdown (open issues only)
    $stmt = $pdo->prepare("
        SELECT severity, COUNT(*) AS cnt
        FROM issues
        WHERE project_id IN ($placeholders) AND status != 'done'
        GROUP BY severity
    ");
    $stmt->execute($projectIds);
    $severityCounts = ['critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0];
    foreach ($stmt->fetchAll() as $row) {
        $severityCounts[$row['severity']] = (int) $row['cnt'];
    }

    // Recent issues across all my projects
    $stmt = $pdo->prepare("
        SELECT i.*, p.key_prefix, p.name AS project_name, u.name AS assignee_name, u.avatar_color
        FROM issues i
        JOIN projects p ON p.id = i.project_id
        LEFT JOIN users u ON u.id = i.assignee_id
        WHERE i.project_id IN ($placeholders)
        ORDER BY i.updated_at DESC
        LIMIT 8
    ");
    $stmt->execute($projectIds);
    $recentIssues = $stmt->fetchAll();
}

$maxSeverity = max(1, max($severityCounts));

$pageTitle = 'Dashboard';
include 'includes/header.php';
?>

<div class="app-shell">
    <?php $activeNav = 'dashboard'; include 'includes/sidebar.php'; ?>

    <main class="main">
        <div class="page-header">
            <div class="page-eyebrow prompt">overview</div>
            <div class="page-title">Dashboard</div>
            <div class="page-subtitle">Everything happening across your projects, at a glance.</div>
        </div>

        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-value"><?= $stats['total'] ?? 0 ?></div>
                <div class="stat-label">Total issues</div>
            </div>
            <div class="stat-card stat-high">
                <div class="stat-value"><?= $stats['open'] ?? 0 ?></div>
                <div class="stat-label">Open</div>
            </div>
            <div class="stat-card stat-success">
                <div class="stat-value"><?= $stats['done'] ?? 0 ?></div>
                <div class="stat-label">Resolved</div>
            </div>
            <div class="stat-card stat-critical">
                <div class="stat-value"><?= $stats['critical_open'] ?? 0 ?></div>
                <div class="stat-label">Critical &amp; open</div>
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1.6fr; gap: 1.2rem; align-items:start;">

            <div class="card">
                <div class="card-label">Open issues by severity</div>
                <div class="severity-chart">
                    <?php foreach (['critical','high','medium','low'] as $sev): ?>
                        <div class="severity-row">
                            <div class="severity-row-label"><?= $sev ?></div>
                            <div class="severity-track">
                                <div class="severity-fill" style="width: <?= ($severityCounts[$sev] / $maxSeverity) * 100 ?>%; background: var(--<?= $sev ?>);"></div>
                            </div>
                            <div class="severity-row-count"><?= $severityCounts[$sev] ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-label">Recently updated</div>
                <?php if (empty($recentIssues)): ?>
                    <div class="empty-state">
                        <span class="prompt">no activity yet</span>
                        Create a project to start tracking issues.
                    </div>
                <?php else: ?>
                    <?php foreach ($recentIssues as $issue): ?>
                        <div class="meta-row">
                            <div>
                                <a href="issue.php?id=<?= $issue['id'] ?>" style="color:var(--text-dim); font-size:0.85rem; font-weight:500;">
                                    <?= htmlspecialchars($issue['title']) ?>
                                </a>
                                <div class="mono" style="font-size:0.7rem; color:var(--faint); margin-top:0.15rem;">
                                    <?= htmlspecialchars($issue['key_prefix']) ?>-<?= $issue['issue_number'] ?> · <?= htmlspecialchars($issue['project_name']) ?>
                                </div>
                            </div>
                            <span class="badge badge-<?= $issue['severity'] === 'critical' ? 'critical' : ($issue['severity'] === 'high' ? 'high' : ($issue['severity'] === 'medium' ? 'medium' : 'low')) ?>">
                                <?= $issue['severity'] ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

        </div>
    </main>
</div>

<?php include 'includes/footer.php'; ?>
