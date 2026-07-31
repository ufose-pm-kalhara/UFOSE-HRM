<div class="row justify-content-center fade-in">
    <div class="col-lg-6">
        <div class="card" style="background: var(--bg-card); border: 1px solid var(--border-color);">
            <div class="card-header border-color">
                <h3 class="card-title h5 mb-0 text-accent">Create Group / Department</h3>
            </div>
            <div class="card-body">
                <form action="<?= url('admin/groups/create') ?>" method="POST">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="name" class="form-label text-primary">Group Name</label>
                        <input type="text" class="form-control bg-input border-color text-primary" id="name" name="name" value="<?= old('name') ?>" required placeholder="e.g. Frontend Engineering">
                        <?php if (isset($errors['name'])): ?>
                            <div class="text-danger fs-sm mt-1"><?= e($errors['name']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label text-primary">Description</label>
                        <textarea class="form-control bg-input border-color text-primary" id="description" name="description" rows="3" placeholder="Explain the purpose of this group/team..."><?= old('description') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="manager_id" class="form-label text-primary">Assign Project Manager / Group Lead</label>
                        <select name="manager_id" id="manager_id" class="form-select bg-input border-color text-primary">
                            <option value="">No Manager Assigned</option>
                            <?php foreach ($allUsers ?? [] as $u): ?>
                                <option value="<?= $u['id'] ?>" <?= old('manager_id') == $u['id'] ? 'selected' : '' ?>>
                                    <?= e($u['name']) ?> (<?= e($u['position'] ?: ucfirst($u['role'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text text-muted fs-xs">The assigned manager can be an employee and will be granted Project Manager access to manage tasks, meetings, and project development phases for this group.</div>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a href="<?= url('admin/groups') ?>" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-success">Create Group</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
