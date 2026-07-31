<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Task Assignment & Management</h2>
        <p class="text-secondary mb-0 fs-sm">Assign tasks to members of your managed group(s)</p>
    </div>
    <button class="btn btn-success d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#createTaskModal">
        <i class="bi bi-plus-lg"></i>
        <span>Create Task</span>
    </button>
</div>

<!-- Tasks List Card -->
<div class="audit-logs-card fade-in">
    <div class="audit-card-header d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <div class="header-icon-box">
                <i class="bi bi-list-check"></i>
            </div>
            <h5 class="header-title">Group Tasks</h5>
        </div>
        <span class="badge bg-secondary"><?= count($tasks) ?> Tasks</span>
    </div>
    <div class="audit-card-body">
        <div class="table-responsive">
            <table class="table custom-audit-table align-middle">
                <thead>
                    <tr>
                        <th>TASK</th>
                        <th>ASSIGNED TO</th>
                        <th>GROUP</th>
                        <th>PRIORITY</th>
                        <th>DUE DATE</th>
                        <th>STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tasks)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">No tasks assigned yet. Click "Create Task" to assign work to group members.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tasks as $t): ?>
                            <tr>
                                <td>
                                    <div class="col-user fw-bold"><?= e($t['title']) ?></div>
                                    <div class="fs-xs text-muted"><?= e($t['description'] ?: 'No description') ?></div>
                                </td>
                                <td><span class="badge bg-secondary"><?= e($t['assignee_name'] ?: 'Entire Group') ?></span></td>
                                <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1.5 rounded-pill fw-bold"><?= e($t['group_name']) ?></span></td>
                                <td>
                                    <span class="badge bg-<?= $t['priority'] === 'urgent' ? 'danger' : ($t['priority'] === 'high' ? 'warning' : 'info') ?> text-capitalize">
                                        <?= e($t['priority']) ?>
                                    </span>
                                </td>
                                <td class="col-timestamp"><?= date('M d, Y', strtotime($t['due_date'])) ?></td>
                                <td>
                                    <span class="badge bg-<?= $t['status'] === 'done' ? 'success' : ($t['status'] === 'in_progress' ? 'primary' : ($t['status'] === 'overdue' ? 'danger' : 'secondary')) ?> text-capitalize">
                                        <?= e(str_replace('_', ' ', $t['status'])) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Create Task -->
<div class="modal fade" id="createTaskModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom border-light-subtle">
                <h5 class="modal-title fw-bold text-dark-title"><i class="bi bi-journal-plus text-success me-2"></i>Assign Task to Group Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= url('project-manager/tasks/store') ?>" method="POST">
                <div class="modal-body p-4">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="t_title" class="form-label fs-xs fw-bold text-uppercase text-secondary">Task Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="t_title" name="title" placeholder="e.g. Implement API Endpoint for Auth" required>
                    </div>

                    <div class="mb-3">
                        <label for="t_desc" class="form-label fs-xs fw-bold text-uppercase text-secondary">Description</label>
                        <textarea class="form-control" id="t_desc" name="description" rows="2" placeholder="Task requirements & instructions..."></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="t_group" class="form-label fs-xs fw-bold text-uppercase text-secondary">Group <span class="text-danger">*</span></label>
                            <select name="group_id" id="t_group" class="form-select" required>
                                <?php foreach ($managedGroups as $g): ?>
                                    <option value="<?= $g['id'] ?>"><?= e($g['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="t_assignee" class="form-label fs-xs fw-bold text-uppercase text-secondary">Assignee (Member)</label>
                            <select name="assigned_to_user_id" id="t_assignee" class="form-select">
                                <option value="">Entire Group</option>
                                <?php foreach ($members as $m): ?>
                                    <option value="<?= $m['id'] ?>"><?= e($m['name']) ?> (<?= e($m['position'] ?: 'Member') ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="t_priority" class="form-label fs-xs fw-bold text-uppercase text-secondary">Priority</label>
                            <select name="priority" id="t_priority" class="form-select">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="t_due" class="form-label fs-xs fw-bold text-uppercase text-secondary">Due Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="t_due" name="due_date" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top border-light-subtle">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4"><i class="bi bi-check-circle me-1"></i> Assign Task</button>
                </div>
            </form>
        </div>
    </div>
</div>
