<?php
require_once 'config/db.php';
require_once 'config/auth.php';
require_login();

$user      = current_user($pdo);
$userId    = current_user_id();
$projectId = (int) ($_GET['id'] ?? 0);

require_project_member($pdo, $projectId);

$stmt = $pdo->prepare("SELECT p.*, u.name AS owner_name FROM projects p JOIN users u ON u.id = p.owner_id WHERE p.id = ?");
$stmt->execute([$projectId]);
$project = $stmt->fetch();
if (!$project) { http_response_code(404); die('Project not found.'); }

// Handle new issue creation
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_issue'])) {
    verify_csrf();
    $title    = trim($_POST['title'] ?? '');
    $desc     = trim($_POST['description'] ?? '');
    $severity = $_POST['severity'] ?? 'medium';
    $assignee = !empty($_POST['assignee_id']) ? (int) $_POST['assignee_id'] : null;

    if ($title === '') {
        $error = 'Issue title is required.';
    } else {
        $stmt = $pdo->prepare("SELECT COALESCE(MAX(issue_number), 0) + 1 FROM issues WHERE project_id = ?");
        $stmt->execute([$projectId]);
        $nextNum = $stmt->fetchColumn();

        $stmt = $pdo->prepare("
            INSERT INTO issues (project_id, issue_number, title, description, severity, reporter_id, assignee_id)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$projectId, $nextNum, $title, $desc, $severity, $userId, $assignee]);
        $issueId = $pdo->lastInsertId();
        log_activity($pdo, $issueId, $userId, 'created', 'Issue created');

        header("Location: project.php?id=$projectId");
        exit;
    }
}

// Members for assignee dropdown
$stmt = $pdo->prepare("
    SELECT u.id, u.name, u.avatar_color FROM users u
    JOIN project_members pm ON pm.user_id = u.id
    WHERE pm.project_id = ?
");
$stmt->execute([$projectId]);
$members = $stmt->fetchAll();

// Filters
$filterSeverity = $_GET['severity'] ?? '';
$filterAssignee = $_GET['assignee'] ?? '';
$filterSearch   = trim($_GET['q'] ?? '');

$sql = "SELECT i.*, u.name AS assignee_name, u.avatar_color FROM issues i
        LEFT JOIN users u ON u.id = i.assignee_id
        WHERE i.project_id = ?";
$params = [$projectId];

if ($filterSeverity !== '') { $sql .= " AND i.severity = ?"; $params[] = $filterSeverity; }
if ($filterAssignee !== '') { $sql .= " AND i.assignee_id = ?"; $params[] = $filterAssignee; }
if ($filterSearch !== '')   { $sql .= " AND i.title LIKE ?"; $params[] = "%$filterSearch%"; }

$sql .= " ORDER BY i.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$allIssues = $stmt->fetchAll();

$columns = [
    'todo'        => 'Todo',
    'in_progress' => 'In Progress',
    'review'      => 'Review',
    'done'        => 'Done',
];
$grouped = ['todo' => [], 'in_progress' => [], 'review' => [], 'done' => []];
foreach ($allIssues as $issue) {
    $grouped[$issue['status']][] = $issue;
}

$pageTitle = $project['name'];
include 'includes/header.php';
?>

<div class="app-shell">
    <?php $activeNav = 'projects'; include 'includes/sidebar.php'; ?>

    <main class="main">
        <div class="page-header" style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:0.8rem;">
            <div>
                <div class="page-eyebrow prompt"><?= htmlspecialchars($project['key_prefix']) ?> board</div>
                <div class="page-title"><?= htmlspecialchars($project['name']) ?></div>
                <div class="page-subtitle"><?= htmlspecialchars($project['description'] ?: 'No description.') ?></div>
            </div>
            <button class="btn btn-primary" onclick="document.getElementById('newIssueModal').style.display='flex'">+ New issue</button>
        </div>

        <form method="GET" class="filter-bar">
            <input type="hidden" name="id" value="<?= $projectId ?>">
            <input type="text" name="q" placeholder="Search issues…" value="<?= htmlspecialchars($filterSearch) ?>">
            <select name="severity">
                <option value="">All severities</option>
                <?php foreach (['critical','high','medium','low'] as $s): ?>
                    <option value="<?= $s ?>" <?= $filterSeverity === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="assignee">
                <option value="">All assignees</option>
                <?php foreach ($members as $m): ?>
                    <option value="<?= $m['id'] ?>" <?= (string)$filterAssignee === (string)$m['id'] ? 'selected' : '' ?>><?= htmlspecialchars($m['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-outline btn-sm" type="submit">Filter</button>
            <?php if ($filterSeverity || $filterAssignee || $filterSearch): ?>
                <a href="project.php?id=<?= $projectId ?>" class="btn btn-sm btn-outline">Clear</a>
            <?php endif; ?>
        </form>

        <div class="kanban-board" id="kanbanBoard" data-project-id="<?= $projectId ?>">
            <?php foreach ($columns as $statusKey => $label): ?>
                <div class="kanban-column" data-status="<?= $statusKey ?>">
                    <div class="kanban-col-header">
                        <span><span class="prompt-char">›</span><?= strtoupper($label) ?></span>
                        <span class="kanban-count"><?= count($grouped[$statusKey]) ?></span>
                    </div>
                    <div class="kanban-cards" data-status="<?= $statusKey ?>">
                        <?php foreach ($grouped[$statusKey] as $issue): ?>
                            <div class="issue-card sev-<?= $issue['severity'] ?>"
                                 draggable="true"
                                 data-issue-id="<?= $issue['id'] ?>"
                                 onclick="window.location='issue.php?id=<?= $issue['id'] ?>'">
                                <span class="issue-id mono"><?= htmlspecialchars($project['key_prefix']) ?>-<?= $issue['issue_number'] ?></span>
                                <div class="issue-title"><?= htmlspecialchars($issue['title']) ?></div>
                                <div class="issue-card-footer">
                                    <span class="badge badge-<?= $issue['severity'] ?>"><?= $issue['severity'] ?></span>
                                    <?php if ($issue['assignee_name']): ?>
                                        <div class="issue-assignee" style="background: <?= htmlspecialchars($issue['avatar_color']) ?>;" title="<?= htmlspecialchars($issue['assignee_name']) ?>">
                                            <?= strtoupper(substr($issue['assignee_name'], 0, 1)) ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="issue-unassigned" title="Unassigned"></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>
</div>

<!-- New Issue Modal -->
<div class="modal-overlay" id="newIssueModal" style="display:<?= $error ? 'flex' : 'none' ?>;">
    <div class="modal">
        <div class="modal-header">
            <h2>$ new-issue</h2>
            <button class="modal-close" onclick="document.getElementById('newIssueModal').style.display='none'">✕</button>
        </div>

        <?php if ($error): ?><div class="auth-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="create_issue" value="1">
            <div class="field">
                <label>Title</label>
                <input type="text" name="title" placeholder="Short, descriptive summary" required>
            </div>
            <div class="field">
                <label>Description</label>
                <textarea name="description" placeholder="Steps to reproduce, expected vs actual behavior…"></textarea>
            </div>
            <div class="field-row">
                <div class="field">
                    <label>Severity</label>
                    <select name="severity">
                        <option value="critical">Critical</option>
                        <option value="high">High</option>
                        <option value="medium" selected>Medium</option>
                        <option value="low">Low</option>
                    </select>
                </div>
                <div class="field">
                    <label>Assignee</label>
                    <select name="assignee_id">
                        <option value="">Unassigned</option>
                        <?php foreach ($members as $m): ?>
                            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">$ create-issue</button>
        </form>
    </div>
</div>

<script src="assets/js/kanban.js"></script>
<?php include 'includes/footer.php'; ?>
