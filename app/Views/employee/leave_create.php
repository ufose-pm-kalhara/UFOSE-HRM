<div class="row justify-content-center fade-in">
    <div class="col-lg-6">
        <div class="card" style="background: var(--bg-card); border: 1px solid var(--border-color);">
            <div class="card-header border-color">
                <h3 class="card-title h5 mb-0 text-accent">Apply for Leave</h3>
            </div>
            <div class="card-body">
                <form action="<?= url('employee/leave/create') ?>" method="POST">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="leave_type" class="form-label text-primary">Leave Category</label>
                        <select name="leave_type" id="leave_type" class="form-select bg-input border-color text-primary" required>
                            <option value="">Select Category</option>
                            <option value="sick" <?= old('leave_type') === 'sick' ? 'selected' : '' ?>>Sick Leave</option>
                            <option value="casual" <?= old('leave_type') === 'casual' ? 'selected' : '' ?>>Casual Leave</option>
                            <option value="annual" <?= old('leave_type') === 'annual' ? 'selected' : '' ?>>Annual Leave</option>
                            <option value="unpaid" <?= old('leave_type') === 'unpaid' ? 'selected' : '' ?>>Unpaid Leave</option>
                        </select>
                        <?php if (isset($errors['leave_type'])): ?>
                            <div class="text-danger fs-sm mt-1"><?= e($errors['leave_type']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="start_date" class="form-label text-primary">Start Date</label>
                            <input type="date" class="form-control bg-input border-color text-primary" id="start_date" name="start_date" value="<?= old('start_date') ?>" required min="<?= date('Y-m-d') ?>">
                            <?php if (isset($errors['start_date'])): ?>
                                <div class="text-danger fs-sm mt-1"><?= e($errors['start_date']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="end_date" class="form-label text-primary">End Date</label>
                            <input type="date" class="form-control bg-input border-color text-primary" id="end_date" name="end_date" value="<?= old('end_date') ?>" required min="<?= date('Y-m-d') ?>">
                            <?php if (isset($errors['end_date'])): ?>
                                <div class="text-danger fs-sm mt-1"><?= e($errors['end_date']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="reason" class="form-label text-primary">Reason / Remarks</label>
                        <textarea class="form-control bg-input border-color text-primary" id="reason" name="reason" rows="4" placeholder="Brief explanation of your leave request..." required><?= old('reason') ?></textarea>
                        <?php if (isset($errors['reason'])): ?>
                            <div class="text-danger fs-sm mt-1"><?= e($errors['reason']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a href="<?= url('employee/leave') ?>" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-success">Submit Request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
