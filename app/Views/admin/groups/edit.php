<div class="row fade-in">
    <!-- Group Details -->
    <div class="col-md-6 mb-4">
        <div class="card h-100" style="background: var(--bg-card); border: 1px solid var(--border-color);">
            <div class="card-header border-color">
                <h3 class="card-title h5 mb-0 text-accent">Edit Group Details</h3>
            </div>
            <div class="card-body">
                <form action="<?= url("admin/groups/{$group['id']}/edit") ?>" method="POST">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="name" class="form-label text-primary">Group Name</label>
                        <input type="text" class="form-control bg-input border-color text-primary" id="name" name="name" value="<?= e(old('name', $group['name'])) ?>" required>
                        <?php if (isset($errors['name'])): ?>
                            <div class="text-danger fs-sm mt-1"><?= e($errors['name']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label text-primary">Description</label>
                        <textarea class="form-control bg-input border-color text-primary" id="description" name="description" rows="3"><?= e(old('description', $group['description'])) ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="manager_id" class="form-label text-primary">Assign Project Manager / Group Lead</label>
                        <select name="manager_id" id="manager_id" class="form-select bg-input border-color text-primary">
                            <option value="">No Manager Assigned</option>
                            <?php foreach ($allUsers ?? [] as $u): ?>
                                <option value="<?= $u['id'] ?>" <?= (old('manager_id', $group['manager_id'] ?? '') == $u['id']) ? 'selected' : '' ?>>
                                    <?= e($u['name']) ?> (<?= e($u['position'] ?: ucfirst($u['role'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text text-muted fs-xs">The assigned manager can be an employee and will be granted Project Manager access to manage tasks, meetings, and project development phases for this group.</div>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a href="<?= url('admin/groups') ?>" class="btn btn-outline-secondary">Back to Groups</a>
                        <button type="submit" class="btn btn-success">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Group Members -->
    <div class="col-md-6 mb-4">
        <div class="card h-100" style="background: var(--bg-card); border: 1px solid var(--border-color);">
            <div class="card-header border-color d-flex justify-content-between align-items-center">
                <h3 class="card-title h5 mb-0 text-accent">Manage Members</h3>
                <span class="badge bg-secondary"><?= count($members) ?> Assigned</span>
            </div>
            <div class="card-body">
                <form action="<?= url("admin/groups/{$group['id']}/members") ?>" method="POST">
                    <?= csrf_field() ?>

                    <div class="mb-4" style="max-height: 350px; overflow-y: auto;">
                        <label class="form-label text-muted fs-xs d-block mb-3">Select employees to include in this group:</label>
                        <?php if (empty($employees)): ?>
                            <p class="text-muted fs-sm">No active employees available.</p>
                        <?php else: ?>
                            <div class="list-group border-color">
                                <?php 
                                $memberIds = array_column($members, 'id');
                                foreach ($employees as $emp): 
                                ?>
                                    <label class="list-group-item bg-input border-color d-flex align-items-center justify-content-between py-2 cursor-pointer">
                                        <div class="d-flex align-items-center">
                                            <img src="<?= avatar($emp['avatar_path'] ?? null) ?>" alt="" class="avatar-sm rounded-circle me-3" style="width:32px; height:32px; object-fit:cover;">
                                            <div>
                                                <div class="fw-bold text-primary fs-sm"><?= e($emp['name']) ?></div>
                                                <div class="text-muted fs-xs"><?= e($emp['position'] ?: 'Employee') ?> (<?= e(ucfirst($emp['role'])) ?>)</div>
                                            </div>
                                        </div>
                                        <input class="form-check-input" type="checkbox" name="members[]" value="<?= $emp['id'] ?>" <?= in_array($emp['id'], $memberIds) ? 'checked' : '' ?>>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-success w-100">Update Members</button>
                </form>
            </div>
        </div>
    </div>
</div>
