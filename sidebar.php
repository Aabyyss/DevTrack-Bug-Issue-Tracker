<?php
/**
 * includes/sidebar.php
 * Expects: $user (array), $activeNav (string: 'dashboard'|'projects'|'my-issues')
 */
$initial = strtoupper(substr($user['name'], 0, 1));
?>
<aside class="sidebar">
    <div class="sidebar-logo"><span class="dot">&gt;_</span> DevTrack</div>
    <div class="sidebar-tagline">// issue tracker</div>

    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?= ($activeNav ?? '') === 'dashboard' ? 'active' : '' ?>">
            <span class="nav-icon">#</span> Dashboard
        </a>
        <a href="projects.php" class="nav-item <?= ($activeNav ?? '') === 'projects' ? 'active' : '' ?>">
            <span class="nav-icon">~</span> Projects
        </a>
        <a href="my_issues.php" class="nav-item <?= ($activeNav ?? '') === 'my-issues' ? 'active' : '' ?>">
            <span class="nav-icon">@</span> My Issues
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="user-chip">
            <div class="user-avatar" style="background: <?= htmlspecialchars($user['avatar_color']) ?>;"><?= $initial ?></div>
            <div>
                <div class="user-name"><?= htmlspecialchars($user['name']) ?></div>
                <div class="user-email"><?= htmlspecialchars($user['email']) ?></div>
            </div>
        </div>
        <a href="logout.php"><button class="btn-logout">$ logout</button></a>
    </div>
</aside>
