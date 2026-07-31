<div class="row justify-content-center fade-in">
    <div class="col-lg-7">
        <div class="card" style="background: var(--bg-card); border: 1px solid var(--border-color);">
            <div class="card-header border-color">
                <h3 class="card-title h5 mb-0 text-accent"><i class="bi bi-camera-video me-2"></i>Schedule Video Conference</h3>
            </div>
            <div class="card-body">
                <form action="<?= url('shared/meetings/create') ?>" method="POST">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="title" class="form-label text-primary">Meeting Title</label>
                        <input type="text" class="form-control bg-input border-color text-primary" id="title" name="title" value="<?= old('title') ?>" required placeholder="e.g. Weekly Standup / Roster Review">
                        <?php if (isset($errors['title'])): ?>
                            <div class="text-danger fs-sm mt-1"><?= e($errors['title']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label text-primary">Description (Optional)</label>
                        <textarea class="form-control bg-input border-color text-primary" id="description" name="description" rows="2" placeholder="Brief outline of agenda..."><?= old('description') ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="start_datetime" class="form-label text-primary">Start Date & Time</label>
                            <input type="datetime-local" class="form-control bg-input border-color text-primary" id="start_datetime" name="start_datetime" required min="<?= date('Y-m-d\TH:i') ?>">
                            <?php if (isset($errors['start_datetime'])): ?>
                                <div class="text-danger fs-sm mt-1"><?= e($errors['start_datetime']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="end_datetime" class="form-label text-primary">End Date & Time</label>
                            <input type="datetime-local" class="form-control bg-input border-color text-primary" id="end_datetime" name="end_datetime" required min="<?= date('Y-m-d\TH:i') ?>">
                            <?php if (isset($errors['end_datetime'])): ?>
                                <div class="text-danger fs-sm mt-1"><?= e($errors['end_datetime']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-primary">Invite Participants</label>
                        <div class="bg-input border-color rounded p-3" style="max-height: 200px; overflow-y: auto; border: 1px solid var(--border-color);">
                            <?php if (empty($employees)): ?>
                                <p class="text-muted fs-sm mb-0">No active employees found.</p>
                            <?php else: ?>
                                <?php foreach ($employees as $emp): ?>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" name="participants[]" value="<?= $emp['id'] ?>" id="emp_<?= $emp['id'] ?>">
                                        <label class="form-check-label text-primary" for="emp_<?= $emp['id'] ?>">
                                            <?= e($emp['name']) ?> (<?= e($emp['position'] ?: 'Employee') ?>)
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a href="<?= url('shared/meetings') ?>" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-success">Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
