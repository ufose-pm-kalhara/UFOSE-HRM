<div class="row justify-content-center fade-in">
    <div class="col-lg-8">
        <div class="card" style="background: var(--bg-card); border: 1px solid var(--border-color);">
            <div class="card-header border-color">
                <h3 class="card-title h5 mb-0 text-accent">Edit Employee Details</h3>
            </div>
            <div class="card-body">
                <form action="<?= url("hr/employees/{$employee['id']}/edit") ?>" method="POST">
                    <?= csrf_field() ?>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label text-primary">Full Name</label>
                            <input type="text" class="form-control bg-input border-color text-primary" id="name" name="name" value="<?= e(old('name', $employee['name'] ?? '')) ?>" required>
                            <?php if (isset($errors['name'])): ?>
                                <div class="text-danger fs-sm mt-1"><?= e($errors['name']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label text-primary">Email (Cannot be modified)</label>
                            <input type="email" class="form-control bg-input border-color text-muted" id="email" value="<?= e($employee['email']) ?>" readonly>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label text-primary">Phone Number</label>
                            <input type="text" class="form-control bg-input border-color text-primary" id="phone" name="phone" value="<?= e(old('phone', $employee['phone'] ?? '')) ?>">
                            <?php if (isset($errors['phone'])): ?>
                                <div class="text-danger fs-sm mt-1"><?= e($errors['phone']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="position" class="form-label text-primary">Position / Job Title</label>
                            <input type="text" class="form-control bg-input border-color text-primary" id="position" name="position" value="<?= e(old('position', $employee['position'] ?? '')) ?>" required>
                            <?php if (isset($errors['position'])): ?>
                                <div class="text-danger fs-sm mt-1"><?= e($errors['position']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="address" class="form-label text-primary">Home Address</label>
                        <textarea class="form-control bg-input border-color text-primary" id="address" name="address" rows="2"><?= e(old('address', $employee['address'] ?? '')) ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="hire_date" class="form-label text-primary">Hire Date</label>
                            <input type="date" class="form-control bg-input border-color text-primary" id="hire_date" name="hire_date" value="<?= e(old('hire_date', $employee['hire_date'] ?? '')) ?>" required>
                            <?php if (isset($errors['hire_date'])): ?>
                                <div class="text-danger fs-sm mt-1"><?= e($errors['hire_date']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="employment_type" class="form-label text-primary">Employment Type</label>
                            <?php $empType = old('employment_type', $employee['employment_type'] ?? 'permanent'); ?>
                            <select name="employment_type" id="employment_type" class="form-select bg-input border-color text-primary">
                                <option value="permanent" <?= $empType === 'permanent' ? 'selected' : '' ?>>Permanent Employee</option>
                                <option value="temporary" <?= $empType === 'temporary' ? 'selected' : '' ?>>Temporary Employee</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-primary d-block">Group / Team Assignments</label>
                        <div class="row g-2">
                            <?php if (empty($allGroups)): ?>
                                <p class="text-muted fs-sm col-12">No groups created yet. Create a group to assign this employee.</p>
                            <?php else: ?>
                                <?php foreach ($allGroups as $group): ?>
                                    <div class="col-md-4">
                                        <div class="form-check bg-input p-3 border-color rounded" style="border: 1px solid var(--border-color);">
                                            <input class="form-check-input ms-0 me-2" type="checkbox" name="groups[]" value="<?= $group['id'] ?>" id="group_<?= $group['id'] ?>" <?= in_array($group['id'], $assignedGroups) ? 'checked' : '' ?>>
                                            <label class="form-check-label text-primary fw-bold" for="group_<?= $group['id'] ?>">
                                                <?= e($group['name']) ?>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a href="<?= url('hr/employees') ?>" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-success">Update Employee</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
