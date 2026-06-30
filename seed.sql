-- Optional demo data — run after schema.sql
USE devtrack;

-- Password for both demo users is: password123
-- Hash generated with PHP password_hash() — bcrypt
INSERT INTO users (name, email, password, avatar_color) VALUES
('Sara Khan',   'sara@devtrack.test',   '$2b$10$txN/dqe7iYp4jDLW8a0oautJPsZVlrfLnQ5IANOpHk7Ve8yf7Yzzm', '#7c8cff'),
('Imran Ali',   'imran@devtrack.test',  '$2b$10$txN/dqe7iYp4jDLW8a0oautJPsZVlrfLnQ5IANOpHk7Ve8yf7Yzzm', '#ff9f43');

INSERT INTO projects (name, key_prefix, description, owner_id) VALUES
('DevTrack Core', 'CORE', 'The main application — auth, dashboard, kanban board.', 1),
('Payments API',  'PAY',  'Third-party payment gateway integration.', 1);

INSERT INTO project_members (project_id, user_id, role) VALUES
(1, 1, 'owner'), (1, 2, 'member'),
(2, 1, 'owner'), (2, 2, 'member');

INSERT INTO issues (project_id, issue_number, title, description, status, severity, reporter_id, assignee_id) VALUES
(1, 1, 'Login fails silently with wrong password', 'When a user enters the wrong password, the form just reloads with no error message. Needs a visible error state.', 'todo', 'high', 1, 2),
(1, 2, 'Kanban drag-and-drop breaks on Firefox', 'Dragging a card in Firefox 124 drops it in the wrong column about 30% of the time. Chrome works fine.', 'in_progress', 'critical', 2, 1),
(1, 3, 'Dashboard chart overflows on mobile', 'The severity breakdown chart overflows its container below 400px width.', 'todo', 'low', 1, NULL),
(1, 4, 'Add dark/light theme toggle', 'Some users requested a light theme option. Low priority, nice to have.', 'review', 'low', 2, 1),
(2, 1, 'Webhook signature verification failing', 'Stripe webhook signatures are being rejected as invalid even though the secret is correct. Likely a raw body parsing issue.', 'in_progress', 'critical', 1, 2),
(2, 2, 'Refund endpoint missing idempotency key', 'Duplicate refund requests can be processed twice if the client retries. Needs idempotency key support.', 'todo', 'high', 2, NULL),
(2, 3, 'Currency rounding off by one cent', 'JPY to USD conversion rounds incorrectly in ~2% of transactions.', 'done', 'medium', 1, 1);

INSERT INTO activity_log (issue_id, user_id, action, details) VALUES
(1, 1, 'created', 'Issue created'),
(2, 2, 'created', 'Issue created'),
(2, 2, 'status_changed', 'todo → in_progress'),
(5, 1, 'created', 'Issue created'),
(5, 1, 'status_changed', 'todo → in_progress'),
(7, 2, 'created', 'Issue created'),
(7, 1, 'status_changed', 'todo → in_progress'),
(7, 1, 'status_changed', 'in_progress → done');

INSERT INTO comments (issue_id, user_id, body) VALUES
(2, 1, 'Can reproduce on FF 124 and 125. Looks like the dragend event fires before the drop target updates.'),
(2, 2, 'Pushed a fix attempt using pointer events instead of native HTML5 DnD — testing now.'),
(5, 2, 'Confirmed — we are parsing req.body as JSON before passing to the verifier, which mutates it. Need raw buffer.');
