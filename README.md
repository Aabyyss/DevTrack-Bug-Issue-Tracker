# `>_` DevTrack — Bug & Issue Tracker

> The problem developers actually have at work: bugs scattered across Slack threads, sticky notes, and memory, with no shared source of truth for status, severity, or ownership.

DevTrack is a Jira-lite issue tracker built with **PHP, MySQL, vanilla JavaScript, and CSS** — a kanban board per project, severity-coded issues, drag-and-drop status changes, comment threads, and a full activity audit trail.

This codebase has been **fully tested end-to-end** against a live MariaDB instance and PHP server: login/registration, dashboard stats, kanban rendering, drag-and-drop AJAX status updates (verified in the database), comments, and activity logging all pass.

---

## Features

| Feature | Details |
|---|---|
| 🔐 Auth | Session-based login/register, bcrypt password hashing, CSRF protection |
| 📋 Projects | Each project has its own key prefix (e.g. `BUG-1`, `PAY-2`) and member list |
| 🗂️ Kanban Board | Todo → In Progress → Review → Done, with native HTML5 drag-and-drop |
| 🚦 Severity | Critical / High / Medium / Low, color-coded everywhere |
| 💬 Comments | Threaded discussion per issue |
| 📜 Activity Log | Full audit trail — who changed what, and when |
| 📊 Dashboard | Open/resolved counts, severity breakdown chart, recent activity feed |
| 🔍 Filters | Search + filter issues by severity and assignee |
| 👤 My Issues | Cross-project view of everything assigned to you |

---

## Project Structure

```
devtrack-bug-tracker/
├── config/
│   ├── db.php          ← PDO connection (edit credentials here)
│   └── auth.php         ← session, CSRF, and permission helpers
├── includes/
│   ├── header.php / footer.php
│   └── sidebar.php
├── api/
│   └── update_status.php   ← AJAX endpoint for kanban drag-and-drop
├── assets/
│   ├── css/style.css       ← full design system (terminal/dev-tool theme)
│   └── js/kanban.js        ← drag-and-drop + toast notifications
├── sql/
│   ├── schema.sql           ← run this first
│   └── seed.sql              ← optional demo data
├── index.php
├── login.php / register.php / logout.php
├── dashboard.php
├── projects.php
├── project.php          ← kanban board for one project
├── issue.php            ← issue detail, comments, activity timeline
└── my_issues.php
```

---

## Setup (XAMPP / LAMP / MAMP)

### 1. Place the project in your web root
```bash
# e.g. for XAMPP
cp -r devtrack-bug-tracker /Applications/XAMPP/htdocs/
```

### 2. Create the database
```bash
mysql -u root -p < sql/schema.sql
mysql -u root -p < sql/seed.sql      # optional demo data
```

### 3. Configure the connection
Edit `config/db.php`:
```php
$DB_HOST = 'localhost';
$DB_NAME = 'devtrack';
$DB_USER = 'root';
$DB_PASS = '';            // your MySQL password
```

### 4. Run it
- **XAMPP/MAMP**: visit `http://localhost/devtrack-bug-tracker/`
- **PHP built-in server**: `php -S localhost:8000` from the project root, then visit `http://localhost:8000/`

---

## Demo Credentials (after running `seed.sql`)

| Email | Password |
|---|---|
| sara@devtrack.test | password123 |
| imran@devtrack.test | password123 |

---

## How the kanban board works

Dragging a card fires `dragstart` → on drop, `assets/js/kanban.js` optimistically moves the card in the UI, then POSTs the new status to `api/update_status.php` as JSON. The endpoint verifies the session, checks the user is a member of the issue's project, updates the row, and writes an entry to `activity_log`. If the request fails, the card snaps back to its original column and a toast explains why.

## Security notes

- All SQL goes through PDO prepared statements (no string concatenation of user input).
- Passwords are hashed with `password_hash()` (bcrypt) and verified with `password_verify()`.
- Every state-changing form includes a CSRF token, checked with `hash_equals()`.
- Project membership is checked server-side on every project/issue/API access — not just hidden in the UI.
- Output is escaped with `htmlspecialchars()` throughout to prevent stored XSS from issue titles, descriptions, and comments.

---

## Tech Stack

- **Backend:** PHP 8 (vanilla, PDO for MySQL)
- **Database:** MySQL / MariaDB
- **Frontend:** HTML, CSS (custom design system, no framework), vanilla JavaScript (Fetch API, native Drag-and-Drop API)
