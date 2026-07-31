<div class="row justify-content-center fade-in">
    <div class="col-lg-8">
        <div class="card" style="background: var(--bg-card); border: 1px solid var(--border-color);">
            <div class="card-header border-color">
                <h3 class="card-title h5 mb-0 text-accent"><i class="bi bi-pencil-square me-2"></i>Edit Task</h3>
            </div>
            <div class="card-body">
                <form action="<?= url("admin/tasks/{$task['id']}/edit") ?>" method="POST">
                    <?= csrf_field() ?>

                    <!-- Task Title -->
                    <div class="mb-3">
                        <label for="title" class="form-label text-primary">Task Title</label>
                        <input type="text" class="form-control bg-input border-color text-primary" id="title" name="title" value="<?= e(old('title', $task['title'])) ?>" required>
                        <?php if (isset($errors['title'])): ?>
                            <div class="text-danger fs-sm mt-1"><?= e($errors['title']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label for="description" class="form-label text-primary">Description / Details</label>
                        <textarea class="form-control bg-input border-color text-primary" id="description" name="description" rows="4"><?= e(old('description', $task['description'])) ?></textarea>
                    </div>

                    <div class="row">
                        <!-- Assign to Individual -->
                        <div class="col-md-6 mb-3">
                            <label for="assigned_to_user_id" class="form-label text-primary">Assign to Employee</label>
                            <select name="assigned_to_user_id" id="assigned_to_user_id" class="form-select bg-input border-color text-primary">
                                <option value="">Select Employee (Optional)</option>
                                <?php foreach ($employees as $emp): ?>
                                    <option value="<?= $emp['id'] ?>" <?= old('assigned_to_user_id', $task['assigned_to_user_id']) == $emp['id'] ? 'selected' : '' ?>><?= e($emp['name']) ?> (<?= e($emp['position'] ?: 'Employee') ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Assign to Group -->
                        <div class="col-md-6 mb-3">
                            <label for="assigned_to_group_id" class="form-label text-primary">Assign to Group / Department</label>
                            <select name="assigned_to_group_id" id="assigned_to_group_id" class="form-select bg-input border-color text-primary">
                                <option value="">Select Group (Optional)</option>
                                <?php foreach ($groups as $g): ?>
                                    <option value="<?= $g['id'] ?>" <?= old('assigned_to_group_id', $task['assigned_to_group_id']) == $g['id'] ? 'selected' : '' ?>><?= e($g['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Priority -->
                        <div class="col-md-4 mb-3">
                            <label for="priority" class="form-label text-primary">Priority Level</label>
                            <select name="priority" id="priority" class="form-select bg-input border-color text-primary" required>
                                <option value="low" <?= old('priority', $task['priority']) === 'low' ? 'selected' : '' ?>>Low</option>
                                <option value="medium" <?= old('priority', $task['priority']) === 'medium' ? 'selected' : '' ?>>Medium</option>
                                <option value="high" <?= old('priority', $task['priority']) === 'high' ? 'selected' : '' ?>>High</option>
                                <option value="urgent" <?= old('priority', $task['priority']) === 'urgent' ? 'selected' : '' ?>>Urgent</option>
                            </select>
                        </div>

                        <!-- Status -->
                        <div class="col-md-4 mb-3">
                            <label for="status" class="form-label text-primary">Status</label>
                            <select name="status" id="status" class="form-select bg-input border-color text-primary" required>
                                <option value="todo" <?= old('status', $task['status']) === 'todo' ? 'selected' : '' ?>>To Do</option>
                                <option value="in_progress" <?= old('status', $task['status']) === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                                <option value="done" <?= old('status', $task['status']) === 'done' ? 'selected' : '' ?>>Completed</option>
                                <option value="overdue" <?= old('status', $task['status']) === 'overdue' ? 'selected' : '' ?>>Overdue</option>
                            </select>
                        </div>

                        <!-- Due Date -->
                        <div class="col-md-4 mb-3">
                            <label for="due_date" class="form-label text-primary">Due Date</label>
                            <input type="date" class="form-control bg-input border-color text-primary" id="due_date" name="due_date" value="<?= e(old('due_date', $task['due_date'])) ?>">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a href="<?= url('admin/tasks') ?>" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-success"><i class="bi bi-check2-circle me-2"></i>Update Task</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
