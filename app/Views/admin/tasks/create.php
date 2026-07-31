<div class="row justify-content-center fade-in">
    <div class="col-lg-8">
        <div class="card" style="background: var(--bg-card); border: 1px solid var(--border-color);">
            <div class="card-header border-color">
                <h3 class="card-title h5 mb-0 text-accent"><i class="bi bi-list-task me-2"></i>Create New Task</h3>
            </div>
            <div class="card-body">
                <form action="<?= url('admin/tasks/create') ?>" method="POST">
                    <?= csrf_field() ?>

                    <!-- Task Title -->
                    <div class="mb-3">
                        <label for="title" class="form-label text-primary">Task Title</label>
                        <input type="text" class="form-control bg-input border-color text-primary" id="title" name="title" value="<?= old('title') ?>" required placeholder="e.g. Update employee handbook">
                        <?php if (isset($errors['title'])): ?>
                            <div class="text-danger fs-sm mt-1"><?= e($errors['title']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label for="description" class="form-label text-primary">Description / Details</label>
                        <textarea class="form-control bg-input border-color text-primary" id="description" name="description" rows="4" placeholder="Describe the task instructions..."><?= old('description') ?></textarea>
                    </div>

                    <div class="row">
                        <!-- Assign to Individual -->
                        <div class="col-md-6 mb-3">
                            <label for="assigned_to_user_id" class="form-label text-primary">Assign to Employee</label>
                            <select name="assigned_to_user_id" id="assigned_to_user_id" class="form-select bg-input border-color text-primary">
                                <option value="">Select Employee (Optional)</option>
                                <?php foreach ($employees as $emp): ?>
                                    <option value="<?= $emp['id'] ?>" <?= old('assigned_to_user_id') == $emp['id'] ? 'selected' : '' ?>><?= e($emp['name']) ?> (<?= e($emp['position'] ?: 'Employee') ?>)</option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text text-muted">Leave blank if assigning to a whole group/department.</div>
                        </div>

                        <!-- Assign to Group -->
                        <div class="col-md-6 mb-3">
                            <label for="assigned_to_group_id" class="form-label text-primary">Assign to Group / Department</label>
                            <select name="assigned_to_group_id" id="assigned_to_group_id" class="form-select bg-input border-color text-primary">
                                <option value="">Select Group (Optional)</option>
                                <?php foreach ($groups as $g): ?>
                                    <option value="<?= $g['id'] ?>" <?= old('assigned_to_group_id') == $g['id'] ? 'selected' : '' ?>><?= e($g['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text text-muted">Use when the entire department is responsible.</div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Priority -->
                        <div class="col-md-6 mb-3">
                            <label for="priority" class="form-label text-primary">Priority Level</label>
                            <select name="priority" id="priority" class="form-select bg-input border-color text-primary" required>
                                <option value="low" <?= old('priority') === 'low' ? 'selected' : '' ?>>Low</option>
                                <option value="medium" <?= old('priority', 'medium') === 'medium' ? 'selected' : '' ?>>Medium</option>
                                <option value="high" <?= old('priority') === 'high' ? 'selected' : '' ?>>High</option>
                                <option value="urgent" <?= old('priority') === 'urgent' ? 'selected' : '' ?>>Urgent</option>
                            </select>
                        </div>

                        <!-- Due Date -->
                        <div class="col-md-6 mb-3">
                            <label for="due_date" class="form-label text-primary">Due Date</label>
                            <input type="date" class="form-control bg-input border-color text-primary" id="due_date" name="due_date" value="<?= old('due_date') ?>">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a href="<?= url('admin/tasks') ?>" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-success"><i class="bi bi-plus-lg me-2"></i>Create Task</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
