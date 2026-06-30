<?php
require_once 'config/db.php';
require_once 'config/auth.php';
require_login();

$user    = current_user($pdo);
$userId  = current_user_id();
$issueId = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT i.*, p.key_prefix, p.name AS project_name, p.id AS project_id,
           a.name AS assignee_name, a.avatar_color AS assignee_color,
           r.name AS reporter_name, r.avatar_color AS reporter_color
    FROM issues i
    JOIN projects p ON p.id = i.project_id
    LEFT JOIN users a ON a.id = i.assignee_id
    JOIN users r ON r.id = i.reporter_id
    WHERE i.id = ?
");
$stmt->execute([$issueId]);
$issue = $stmt->fetch();

if (!$issue) { http_response_code(404); die('Issue not found.'); }
require_project_member($pdo, $issue['project_id']);

// Handle actions: comment, status change, severity change, assignee change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (isset($_POST['add_comment'])) {
        $body = trim($_POST['body'] ?? '');
        if ($body !== '') {
            $stmt = $pdo->prepare("INSERT INTO comments (issue_id, user_id, body) VALUES (?, ?, ?)");
            $stmt->execute([$issueId, $userId, $body]);
            log_activity($pdo, $issueId, $userId, 'commented', 'Added a comment');
        }
    }

    if (isset($_POST['update_status'])) {
        $newStatus = $_POST['status'];
        $labels = ['todo' => 'Todo', 'in_progress' => 'In Progress', 'review' => 'Review', 'done' => 'Done'];
        if ($newStatus !== $issue['status']) {
            $stmt = $pdo->prepare("UPDATE issues SET status = ? WHERE id = ?");
            $stmt->execute([$newStatus, $issueId]);
            log_activity($pdo, $issueId, $userId, 'status_changed', $labels[$issue['status']] . ' → ' . $labels[$newStatus]);
        }
    }

    if (isset($_POST['update_severity'])) {
        $newSev = $_POST['severity'];
        if ($newSev !== $issue['severity']) {
            $stmt = $pdo->prepare("UPDATE issues SET severity = ? WHERE id = ?");
            $stmt->execute([$newSev, $issueId]);
            log_activity($pdo, $issueId, $userId, 'severity_changed', ucfirst($issue['severity']) . ' → ' . ucfirst($newSev));
        }
    }

    if (isset($_POST['update_assignee'])) {
        $newAssignee = !empty($_POST['assignee_id']) ? (int) $_POST['assignee_id'] : null;
        if ($newAssignee !== $issue['assignee_id']) {
            $stmt = $pdo->prepare("UPDATE issues SET assignee_id = ? WHERE id = ?");
            $stmt->execute([$newAssignee, $issueId]);

            $detail = 'Unassigned';
            if ($newAssignee) {
                $s = $pdo->prepare("SELECT name FROM users WHERE id = ?");
                $s->execute([$newAssignee]);
                $detail = 'Assigned to ' . $s->fetchColumn();
            }
            log_activity($pdo, $issueId, $userId, 'assigned', $detail);
        }
    }

    header("Location: issue.php?id=$issueId");
    exit;
}

// Members for assignee dropdown
$stmt = $pdo->prepare("SELECT u.id, u.name, u.avatar_color FROM users u JOIN project_members pm ON pm.user_id = u.id WHERE pm.project_id = ?");
$stmt->execute([$issue['project_id']]);
$members = $stmt->fetchAll();

// Comments
$stmt = $pdo->prepare("
    SELECT c.*, u.name AS author_name, u.avatar_color
    FROM comments c JOIN users u ON u.id = c.user_id
    WHERE c.issue_id = ? ORDER BY c.created_at ASC
");
$stmt->execute([$issueId]);
$comments = $stmt->fetchAll();

// Activity log
$stmt = $pdo->prepare("
    SELECT al.*, u.name AS user_name
    FROM activity_log al JOIN users u ON u.id = al.user_id
    WHERE al.issue_id = ? ORDER BY al.created_at DESC
");
$stmt->execute([$issueId]);
$activity = $stmt->fetchAll();

$severityClass = ['critical' => 'critical', 'high' => 'high', 'medium' => 'medium', 'low' => 'low'];
$pageTitle = $issue['key_prefix'] . '-' . $issue['issue_number'];
include 'includes/header.php';
?>

<div class="app-shell">
    <?php $activeNav = 'projects'; include 'includes/sidebar.php'; ?>

    <main class="main">
        <a href="project.php?id=<?= $issue['project_id'] ?>" style="color:var(--muted); font-size:0.82rem; font-family:var(--font-mono);">&larr; back to <?= htmlspecialchars($issue['project_name']) ?></a>

        <div class="page-header" style="margin-top:0.8rem;">
            <div class="page-eyebrow mono"><?= htmlspecialchars($issue['key_prefix']) ?>-<?= $issue['issue_number'] ?></div>
            <div class="page-title"><?= htmlspecialchars($issue['title']) ?></div>
            <div class="page-subtitle">
                Reported by <?= htmlspecialchars($issue['reporter_name']) ?> · <?= time_ago($issue['created_at']) ?>
            </div>
        </div>

        <div class="issue-layout">
            <!-- Left: description + comments -->
            <div>
                <div class="card" style="margin-bottom:1rem;">
                    <div class="card-label">Description</div>
                    <div class="issue-description"><?= $issue['description'] ? nl2br(htmlspecialchars($issue['description'])) : '<span style="color:var(--faint);">No description provided.</span>' ?></div>
                </div>

                <div class="card">
                    <div class="card-label">Comments (<?= count($comments) ?>)</div>

                    <?php if (empty($comments)): ?>
                        <p style="color:var(--faint); font-size:0.85rem;">No comments yet. Be the first to weigh in.</p>
                    <?php endif; ?>

                    <?php foreach ($comments as $c): ?>
                        <div class="comment">
                            <div class="user-avatar" style="background: <?= htmlspecialchars($c['avatar_color']) ?>; width:30px; height:30px;">
                                <?= strtoupper(substr($c['author_name'], 0, 1)) ?>
                            </div>
                            <div>
                                <span class="comment-author"><?= htmlspecialchars($c['author_name']) ?></span>
                                <span class="comment-time"><?= time_ago($c['created_at']) ?></span>
                                <div class="comment-body"><?= nl2br(htmlspecialchars($c['body'])) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <form method="POST" style="margin-top:1.2rem;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="add_comment" value="1">
                        <div class="field">
                            <textarea name="body" placeholder="Add a comment… (steps to reproduce, fix notes, etc.)" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">$ post-comment</button>
                    </form>
                </div>
            </div>

            <!-- Right: metadata + activity -->
            <div>
                <div class="card" style="margin-bottom:1rem;">
                    <div class="card-label">Details</div>

                    <form method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="update_status" value="1">
                        <div class="meta-row">
                            <span class="meta-row-label">Status</span>
                            <select name="status" onchange="this.form.submit()" style="background:var(--bg); border:1px solid var(--border-light); color:var(--text-dim); padding:0.3rem 0.5rem; border-radius:6px; font-size:0.8rem;">
                                <?php foreach (['todo'=>'Todo','in_progress'=>'In Progress','review'=>'Review','done'=>'Done'] as $k=>$v): ?>
                                    <option value="<?= $k ?>" <?= $issue['status']===$k?'selected':'' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>

                    <form method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="update_severity" value="1">
                        <div class="meta-row">
                            <span class="meta-row-label">Severity</span>
                            <select name="severity" onchange="this.form.submit()" style="background:var(--bg); border:1px solid var(--border-light); color:var(--text-dim); padding:0.3rem 0.5rem; border-radius:6px; font-size:0.8rem;">
                                <?php foreach (['critical','high','medium','low'] as $s): ?>
                                    <option value="<?= $s ?>" <?= $issue['severity']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>

                    <form method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="update_assignee" value="1">
                        <div class="meta-row">
                            <span class="meta-row-label">Assignee</span>
                            <select name="assignee_id" onchange="this.form.submit()" style="background:var(--bg); border:1px solid var(--border-light); color:var(--text-dim); padding:0.3rem 0.5rem; border-radius:6px; font-size:0.8rem;">
                                <option value="">Unassigned</option>
                                <?php foreach ($members as $m): ?>
                                    <option value="<?= $m['id'] ?>" <?= $issue['assignee_id']==$m['id']?'selected':'' ?>><?= htmlspecialchars($m['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>

                    <div class="meta-row">
                        <span class="meta-row-label">Reporter</span>
                        <span style="font-size:0.82rem; color:var(--text-dim);"><?= htmlspecialchars($issue['reporter_name']) ?></span>
                    </div>
                    <div class="meta-row">
                        <span class="meta-row-label">Created</span>
                        <span style="font-size:0.82rem; color:var(--text-dim);"><?= date('M j, Y', strtotime($issue['created_at'])) ?></span>
                    </div>
                </div>

                <div class="card">
                    <div class="card-label">Activity</div>
                    <div class="timeline">
                        <?php foreach ($activity as $a): ?>
                            <div class="timeline-item">
                                <div>
                                    <div class="timeline-text">
                                        <strong><?= htmlspecialchars($a['user_name']) ?></strong>
                                        <?= activity_verb($a['action']) ?>
                                        <?php if ($a['details']): ?> — <?= htmlspecialchars($a['details']) ?><?php endif; ?>
                                    </div>
                                    <div class="timeline-time"><?= time_ago($a['created_at']) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php
function activity_verb($action) {
    return [
        'created'          => 'created this issue',
        'status_changed'   => 'changed status',
        'severity_changed' => 'changed severity',
        'assigned'         => 'updated assignee',
        'commented'        => 'commented',
    ][$action] ?? $action;
}
include 'includes/footer.php';
?>
