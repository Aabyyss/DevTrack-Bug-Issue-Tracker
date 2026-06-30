-- DevTrack — Bug & Issue Tracker
-- Run this first to create the database structure.

CREATE DATABASE IF NOT EXISTS devtrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE devtrack;

-- ── Users ─────────────────────────────────────────────────────────────────────
CREATE TABLE users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    avatar_color VARCHAR(7) DEFAULT '#7c8cff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ── Projects ──────────────────────────────────────────────────────────────────
CREATE TABLE projects (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150) NOT NULL,
    key_prefix  VARCHAR(10)  NOT NULL,         -- e.g. "BUG", "API" — used in issue IDs
    description TEXT,
    owner_id    INT NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── Project Members (who can be assigned issues on a project) ──────────────────
CREATE TABLE project_members (
    project_id INT NOT NULL,
    user_id    INT NOT NULL,
    role       ENUM('owner', 'member') DEFAULT 'member',
    joined_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (project_id, user_id),
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE
);

-- ── Issues ───────────────────────────────────────────────────────────────────
CREATE TABLE issues (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    project_id   INT NOT NULL,
    issue_number INT NOT NULL,                  -- sequential per-project (BUG-1, BUG-2…)
    title        VARCHAR(200) NOT NULL,
    description  TEXT,
    status       ENUM('todo','in_progress','review','done') DEFAULT 'todo',
    severity     ENUM('critical','high','medium','low') DEFAULT 'medium',
    reporter_id  INT NOT NULL,
    assignee_id  INT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id)  REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (reporter_id) REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (assignee_id) REFERENCES users(id)    ON DELETE SET NULL,
    UNIQUE KEY uniq_project_issue (project_id, issue_number)
);

-- ── Comments ─────────────────────────────────────────────────────────────────
CREATE TABLE comments (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    issue_id   INT NOT NULL,
    user_id    INT NOT NULL,
    body       TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (issue_id) REFERENCES issues(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
);

-- ── Activity Log (audit trail per issue) ────────────────────────────────────────
CREATE TABLE activity_log (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    issue_id   INT NOT NULL,
    user_id    INT NOT NULL,
    action     VARCHAR(50)  NOT NULL,   -- 'created','status_changed','assigned','commented','severity_changed'
    details    VARCHAR(255) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (issue_id) REFERENCES issues(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
);

CREATE INDEX idx_issues_project_status ON issues(project_id, status);
CREATE INDEX idx_activity_issue ON activity_log(issue_id);
CREATE INDEX idx_comments_issue ON comments(issue_id);
