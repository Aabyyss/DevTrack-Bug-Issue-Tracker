<?php
require_once 'config/db.php';
require_once 'config/auth.php';
require_login();

$user   = current_user($pdo);
$userId = current_user_id();
$error  = '';

// Handle new project creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_project'])) {
    verify_csrf();
    $name   = trim($_POST['name'] ?? '');
    $key    = strtoupper(trim($_POST['key_prefix'] ?? ''));
    $desc   = trim($_POST['description'] ?? '');

    if ($name === '' || $key === '') {
        $error = 'Project name and key are required.';
    } elseif (!preg_match('/^[A-Z]{2,10}$/', $key)) {
        $error = 'Key must be 2-10 uppercase letters (e.g. BUG, API).';
    } else {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO projects (name, key_prefix, description, owner_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $key, $desc, $userId]);
        $projectId = $pdo->lastInsertId();

        $stmt = $pdo->prepare("INSERT INTO project_members (project_id, user_id, role) VALUES (?, ?, 'owner')");
        $stmt->execute([$projectId, $userId]);
        $pdo->commit();

        header("Location: project.php?id=$projectId");
        exit;
    }
}

// Fetch projects + issue counts
$stmt = $pdo->prepare("
    SELECT p.*, COUNT(DISTINCT i.id) AS issue_count,
           SUM(CASE WHEN i.status != 'done' THEN 1 ELSE 0 END) AS open_count
    FROM projects p
    JOIN project_members pm ON pm.project_id = p.id AND pm.user_id = ?
    LEFT JOIN issues i ON i.project_id = p.id
    GROUP BY p.id
    ORDER BY p.created_at DESC
");
$stmt->execute([$userId]);
$projects = $stmt->fetchAll();

$pageTitle = 'Projects';
include 'includes/header.php';
?>

<div class="app-shell">
    <?php $activeNav = 'projects'; include 'includes/sidebar.php'; ?>

    <main class="main">
        <div class="page-header" style="display:flex; justify-content:space-between; align-items:flex-end;">
            <div>
                <div class="page-eyebrow prompt">workspaces</div>
                <div class="page-title">Projects</div>
                <div class="page-subtitle">Each project tracks its own issue numbering and members.</div>
            </div>
            <button class="btn btn-primary" onclick="document.getElementById('newProjectModal').style.display='flex'">+ New project</button>
        </div>

        <?php if (empty($projects)): ?>
            <div class="card">
                <div class="empty-state">
                    <span class="prompt">no projects yet</span>
                    Create your first project to start tracking bugs.
                </div>
            </div>
        <?php else: ?>
            <div class="project-grid">
                <?php foreach ($projects as $p): ?>
                    <a href="project.php?id=<?= $p['id'] ?>" class="project-card">
                        <div class="project-key"><?= htmlspecialchars($p['key_prefix']) ?></div>
                        <div class="project-name"><?= htmlspecialchars($p['name']) ?></div>
                        <div class="project-desc"><?= htmlspecialchars($p['description'] ?: 'No description provided.') ?></div>
                        <div class="project-meta">
                            <span><?= (int)$p['open_count'] ?> open · <?= (int)$p['issue_count'] ?> total</span>
                            <span class="mono">#<?= $p['id'] ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<!-- New Project Modal -->
<div class="modal-overlay" id="newProjectModal" style="display:<?= $error ? 'flex' : 'none' ?>;">
    <div class="modal">
        <div class="modal-header">
            <h2>$ new-project</h2>
            <button class="modal-close" onclick="document.getElementById('newProjectModal').style.display='none'">✕</button>
        </div>

        <?php if ($error): ?>
            <div class="auth-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="create_project" value="1">
            <div class="field">
                <label>Project name</label>
                <input type="text" name="name" placeholder="Payments API" required>
            </div>
            <div class="field">
                <label>Key prefix</label>
                <input type="text" name="key_prefix" placeholder="PAY" maxlength="10" style="text-transform:uppercase;" required>
                <div class="field-hint">Used in issue IDs, e.g. PAY-1, PAY-2…</div>
            </div>
            <div class="field">
                <label>Description (optional)</label>
                <textarea name="description" placeholder="What does this project cover?"></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-block">$ create</button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
