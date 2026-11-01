<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold">Task Management</h2>
        <p class="text-secondary mb-0 fs-sm">Assign, edit, and track employee and department workloads</p>
    </div>
    <a href="<?= url('admin/tasks/create') ?>" class="btn btn-success d-flex align-items-center gap-2">
        <i class="bi bi-plus-lg"></i>
        <span>Create Task</span>
    </a>
</div>

<!-- Status Count Cards -->
<div class="row fade-in stagger-item mb-4">
    <div class="col-md-3 col-sm-6 mb-3">
        <a href="<?= url('admin/tasks?status=todo') ?>" class="text-decoration-none">
            <div class="stat-card secondary border-color <?= $statusFilter === 'todo' ? 'border-primary' : '' ?>">
                <div class="stat-card-icon"><i class="bi bi-list-task"></i></div>
                <div class="stat-card-value text-white"><?= e($statusCounts['todo']) ?></div>
                <div class="stat-card-label">To Do</div>
            </div>
        </a>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <a href="<?= url('admin/tasks?status=in_progress') ?>" class="text-decoration-none">
            <div class="stat-card primary border-color <?= $statusFilter === 'in_progress' ? 'border-primary' : '' ?>">
                <div class="stat-card-icon text-accent"><i class="bi bi-play-circle"></i></div>
                <div class="stat-card-value text-white"><?= e($statusCounts['in_progress']) ?></div>
                <div class="stat-card-label">In Progress</div>
            </div>
        </a>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <a href="<?= url('admin/tasks?status=done') ?>" class="text-decoration-none">
            <div class="stat-card success border-color <?= $statusFilter === 'done' ? 'border-primary' : '' ?>">
                <div class="stat-card-icon"><i class="bi bi-check-circle"></i></div>
                <div class="stat-card-value text-white"><?= e($statusCounts['done']) ?></div>
                <div class="stat-card-label">Completed</div>
            </div>
        </a>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <a href="<?= url('admin/tasks?status=overdue') ?>" class="text-decoration-none">
            <div class="stat-card danger border-color <?= $statusFilter === 'overdue' ? 'border-primary' : '' ?>">
                <div class="stat-card-icon"><i class="bi bi-exclamation-octagon"></i></div>
                <div class="stat-card-value text-white"><?= e($statusCounts['overdue']) ?></div>
                <div class="stat-card-label">Overdue</div>
            </div>
        </a>
    </div>
</div>

<div class="card mb-4 fade-in" style="background: var(--bg-card); border: 1px solid var(--border-color);">
    <div class="card-header border-color d-flex justify-content-between align-items-center">
        <span class="fs-sm fw-bold uppercase"><i class="bi bi-kanban me-2"></i>Roster / Tasks</span>
        <?php if ($statusFilter): ?>
            <a href="<?= url('admin/tasks') ?>" class="btn btn-xs btn-outline-secondary">Clear Filter</a>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead>
                    <tr class="text-secondary border-color" style="border-bottom: 2px solid var(--border-color);">
                        <th class="ps-4">Task Details</th>
                        <th>Assignee</th>
                        <th>Target Department / Group</th>
                        <th>Due Date</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th class="pe-4 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tasks)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">No tasks matching the criteria.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tasks as $task): ?>
                            <tr class="border-color">
                                <td class="ps-4">
                                    <div class="fw-bold text-primary"><?= e($task['title']) ?></div>
                                    <div class="text-muted fs-xs mt-0.5"><?= e($task['description'] ?: 'No details provided.') ?></div>
                                    <div class="fs-xxs text-muted mt-1">Created by: <b><?= e($task['creator_name']) ?></b></div>
                                </td>
                                <td>
                                    <?php if ($task['assignee_name']): ?>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= avatar($task['assignee_avatar'] ?? null) ?>" alt="" class="rounded-circle" style="width: 28px; height: 28px; object-fit: cover;">
                                            <span class="fw-semibold text-secondary fs-sm"><?= e($task['assignee_name']) ?></span>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted fs-sm">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($task['group_name']): ?>
                                        <span class="badge bg-secondary"><?= e($task['group_name']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted fs-sm">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-semibold text-secondary fs-sm">
                                    <?= formatDate($task['due_date']) ?>
                                </td>
                                <td>
                                    <?php if ($task['priority'] === 'urgent'): ?>
                                        <span class="badge bg-danger">Urgent</span>
                                    <?php elseif ($task['priority'] === 'high'): ?>
                                        <span class="badge bg-warning text-dark">High</span>
                                    <?php elseif ($task['priority'] === 'medium'): ?>
                                        <span class="badge bg-info">Medium</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Low</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= statusBadge($task['status']) ?>
                                </td>
                                <td class="pe-4 text-end">
                                    <div class="d-inline-flex gap-2">
                                        <!-- Quick Status Change -->
                                        <form action="<?= url('admin/tasks/' . $task['id'] . '/status') ?>" method="POST" class="d-inline">
                                            <?= csrf_field() ?>
                                            <select name="status" class="form-select form-select-sm bg-input border-color text-primary" onchange="this.form.submit()" style="width: auto;">
                                                <option value="todo" <?= $task['status'] === 'todo' ? 'selected' : '' ?>>To Do</option>
                                                <option value="in_progress" <?= $task['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                                                <option value="done" <?= $task['status'] === 'done' ? 'selected' : '' ?>>Done</option>
                                                <option value="overdue" <?= $task['status'] === 'overdue' ? 'selected' : '' ?>>Overdue</option>
                                            </select>
                                        </form>

                                        <a href="<?= url("admin/tasks/{$task['id']}/edit") ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>

                                        <form action="<?= url("admin/tasks/{$task['id']}/delete") ?>" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this task?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
