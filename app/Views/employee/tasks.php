<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <h2 class="h4 mb-0 fw-bold">My Tasks</h2>
</div>

<div class="card fade-in" style="background: var(--bg-card); border: 1px solid var(--border-color);">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead>
                    <tr class="text-secondary border-color">
                        <th class="ps-4">Task Description</th>
                        <th>Due Date</th>
                        <th>Priority</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tasks)): ?>
                        <tr>
                            <td colspan="4" class="text-center py-5 text-muted">No tasks assigned to you.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tasks as $task): ?>
                            <tr class="border-color">
                                <td class="ps-4">
                                    <div class="fw-bold text-primary"><?= e($task['title']) ?></div>
                                    <div class="text-muted fs-xs mt-0.5"><?= e($task['description'] ?: 'No details provided.') ?></div>
                                </td>
                                <td class="fw-semibold text-secondary"><?= formatDate($task['due_date']) ?></td>
                                <td>
                                    <?php if ($task['priority'] === 'high'): ?>
                                        <span class="badge bg-danger">High</span>
                                    <?php elseif ($task['priority'] === 'medium'): ?>
                                        <span class="badge bg-warning">Medium</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary">Low</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?= e(str_replace('_', ' ', ucfirst($task['status']))) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
