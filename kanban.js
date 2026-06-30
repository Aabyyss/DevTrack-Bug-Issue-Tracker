/**
 * assets/js/kanban.js
 * Native HTML5 drag-and-drop for the kanban board + AJAX status updates.
 */

document.addEventListener('DOMContentLoaded', () => {
    const board = document.getElementById('kanbanBoard');
    if (!board) return;

    let draggedCard = null;

    // ── Drag handlers on cards ───────────────────────────────────────────────
    board.addEventListener('dragstart', (e) => {
        const card = e.target.closest('.issue-card');
        if (!card) return;
        draggedCard = card;
        card.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', card.dataset.issueId);
    });

    board.addEventListener('dragend', (e) => {
        const card = e.target.closest('.issue-card');
        if (card) card.classList.remove('dragging');
        document.querySelectorAll('.kanban-column').forEach(col => col.classList.remove('drag-over'));
        draggedCard = null;
    });

    // ── Drop handlers on columns ──────────────────────────────────────────────
    document.querySelectorAll('.kanban-column').forEach((column) => {
        column.addEventListener('dragover', (e) => {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            column.classList.add('drag-over');
        });

        column.addEventListener('dragleave', () => {
            column.classList.remove('drag-over');
        });

        column.addEventListener('drop', async (e) => {
            e.preventDefault();
            column.classList.remove('drag-over');

            if (!draggedCard) return;

            const newStatus  = column.dataset.status;
            const oldStatus  = draggedCard.closest('.kanban-cards').dataset.status;
            const issueId    = draggedCard.dataset.issueId;
            const targetList = column.querySelector('.kanban-cards');

            if (newStatus === oldStatus) return;

            // Optimistic UI update
            targetList.appendChild(draggedCard);
            updateColumnCounts();

            try {
                const res = await fetch('api/update_status.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ issue_id: issueId, status: newStatus }),
                });
                const data = await res.json();

                if (!res.ok || data.error) {
                    throw new Error(data.error || 'Failed to update status');
                }
                showToast(`Moved to ${formatStatus(newStatus)}`);
            } catch (err) {
                // Revert on failure
                const originalList = document.querySelector(`.kanban-cards[data-status="${oldStatus}"]`);
                originalList.appendChild(draggedCard);
                updateColumnCounts();
                showToast(err.message || 'Could not update issue', true);
            }
        });
    });

    function updateColumnCounts() {
        document.querySelectorAll('.kanban-column').forEach((col) => {
            const count = col.querySelectorAll('.issue-card').length;
            col.querySelector('.kanban-count').textContent = count;
        });
    }

    function formatStatus(status) {
        return { todo: 'Todo', in_progress: 'In Progress', review: 'Review', done: 'Done' }[status] || status;
    }
});

function showToast(message, isError = false) {
    const existing = document.querySelector('.toast');
    if (existing) existing.remove();

    const toast = document.createElement('div');
    toast.className = 'toast' + (isError ? ' toast-error' : '');
    toast.textContent = message;
    document.body.appendChild(toast);

    setTimeout(() => toast.remove(), 3000);
}
