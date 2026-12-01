<div class="row justify-content-center fade-in">
    <div class="col-lg-6">
        <div class="card" style="background: var(--bg-card); border: 1px solid var(--border-color);">
            <div class="card-header border-color">
                <h3 class="card-title h5 mb-0 text-accent">Invite New Employee</h3>
            </div>
            <div class="card-body">
                <form action="<?= url('hr/employees/invite') ?>" method="POST">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="name" class="form-label text-primary">Full Name</label>
                        <input type="text" class="form-control bg-input border-color text-primary" id="name" name="name" value="<?= old('name') ?>" required placeholder="e.g. John Doe">
                        <?php if (isset($errors['name'])): ?>
                            <div class="text-danger fs-sm mt-1"><?= e($errors['name']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label text-primary">Email Address</label>
                        <input type="email" class="form-control bg-input border-color text-primary" id="email" name="email" value="<?= old('email') ?>" required placeholder="e.g. john@company.com">
                        <?php if (isset($errors['email'])): ?>
                            <div class="text-danger fs-sm mt-1"><?= e($errors['email']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="position" class="form-label text-primary">Position / Job Title</label>
                        <input type="text" class="form-control bg-input border-color text-primary" id="position" name="position" value="<?= old('position') ?>" required placeholder="e.g. Software Engineer">
                        <?php if (isset($errors['position'])): ?>
                            <div class="text-danger fs-sm mt-1"><?= e($errors['position']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="employment_type" class="form-label text-primary">Employment Type</label>
                        <select name="employment_type" id="employment_type" class="form-select bg-input border-color text-primary">
                            <option value="permanent" <?= old('employment_type', 'permanent') === 'permanent' ? 'selected' : '' ?>>Permanent Employee</option>
                            <option value="temporary" <?= old('employment_type') === 'temporary' ? 'selected' : '' ?>>Temporary Employee</option>
                        </select>
                        <small class="text-muted fs-xs">Temporary employees receive period-specific leave allocations rather than annual general quotas.</small>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a href="<?= url('hr/employees') ?>" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-success d-flex align-items-center gap-2">
                            <i class="bi bi-send-fill"></i>
                            <span>Send Invitation</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
