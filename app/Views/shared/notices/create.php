<div class="row justify-content-center fade-in">
    <div class="col-lg-8">
        <div class="card" style="background: var(--bg-card); border: 1px solid var(--border-color);">
            <div class="card-header border-color">
                <h3 class="card-title h5 mb-0 text-accent"><i class="bi bi-megaphone me-2"></i>Publish Notice / Announcement</h3>
            </div>
            <div class="card-body">
                <form action="<?= url('shared/notices/create') ?>" method="POST">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="title" class="form-label text-primary">Announcement Title</label>
                        <input type="text" class="form-control bg-input border-color text-primary" id="title" name="title" value="<?= old('title') ?>" required placeholder="e.g. Office Roster Adjustments for Holidays">
                        <?php if (isset($errors['title'])): ?>
                            <div class="text-danger fs-sm mt-1"><?= e($errors['title']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="scope" class="form-label text-primary">Target Audience Scope</label>
                            <select name="scope" id="scope" class="form-select bg-input border-color text-primary" required onchange="toggleScope(this.value)">
                                <option value="group" <?= old('scope') === 'group' ? 'selected' : '' ?>>Whole Team / Specific Group</option>
                                <option value="individual" <?= old('scope') === 'individual' ? 'selected' : '' ?>>Specific Person / Team Member</option>
                                <?php if (auth()['role'] === 'admin' || auth()['role'] === 'hr'): ?>
                                    <option value="company" <?= old('scope') === 'company' ? 'selected' : '' ?>>Company-wide</option>
                                    <option value="hr" <?= old('scope') === 'hr' ? 'selected' : '' ?>>HR Only</option>
                                    <option value="accountant" <?= old('scope') === 'accountant' ? 'selected' : '' ?>>Accountants Only</option>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3" id="group-wrapper" style="display: none;">
                            <label for="group_id" class="form-label text-primary">Select Target Group</label>
                            <select name="group_id" id="group_id" class="form-select bg-input border-color text-primary">
                                <option value="">Select Target Group</option>
                                <?php foreach ($groups as $group): ?>
                                    <option value="<?= $group['id'] ?>" <?= old('group_id') == $group['id'] ? 'selected' : '' ?>><?= e($group['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['group_id'])): ?>
                                <div class="text-danger fs-sm mt-1"><?= e($errors['group_id']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 mb-3" id="individual-wrapper" style="display: none;">
                            <label for="recipient_user_id" class="form-label text-primary">Select Specific Person</label>
                            <select name="recipient_user_id" id="recipient_user_id" class="form-select bg-input border-color text-primary">
                                <option value="">Select Team Member / Person</option>
                                <?php if (!empty($employees)): ?>
                                    <?php foreach ($employees as $emp): ?>
                                        <option value="<?= $emp['id'] ?>" <?= old('recipient_user_id') == $emp['id'] ? 'selected' : '' ?>><?= e($emp['name']) ?> (<?= e($emp['position'] ?: 'Employee') ?>)</option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                            <?php if (isset($errors['recipient_user_id'])): ?>
                                <div class="text-danger fs-sm mt-1"><?= e($errors['recipient_user_id']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="priority" class="form-label text-primary">Priority Level</label>
                            <select name="priority" id="priority" class="form-select bg-input border-color text-primary">
                                <option value="normal" <?= old('priority') === 'normal' ? 'selected' : '' ?>>Normal</option>
                                <option value="important" <?= old('priority') === 'important' ? 'selected' : '' ?>>Important</option>
                                <option value="urgent" <?= old('priority') === 'urgent' ? 'selected' : '' ?>>Urgent / Critical</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="body" class="form-label text-primary">Message Details</label>
                        <textarea class="form-control bg-input border-color text-primary" id="body" name="body" rows="6" placeholder="Provide full announcement or direct message description here..." required><?= old('body') ?></textarea>
                        <?php if (isset($errors['body'])): ?>
                            <div class="text-danger fs-sm mt-1"><?= e($errors['body']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a href="<?= url('shared/notices') ?>" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-success">Send Notice / Message</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleScope(scope) {
        const groupWrapper = document.getElementById('group-wrapper');
        const individualWrapper = document.getElementById('individual-wrapper');
        const groupId = document.getElementById('group_id');
        const recipientId = document.getElementById('recipient_user_id');

        if (scope === 'group') {
            groupWrapper.style.display = 'block';
            individualWrapper.style.display = 'none';
            if (groupId) groupId.required = true;
            if (recipientId) recipientId.required = false;
        } else if (scope === 'individual') {
            groupWrapper.style.display = 'none';
            individualWrapper.style.display = 'block';
            if (groupId) groupId.required = false;
            if (recipientId) recipientId.required = true;
        } else {
            groupWrapper.style.display = 'none';
            individualWrapper.style.display = 'none';
            if (groupId) groupId.required = false;
            if (recipientId) recipientId.required = false;
        }
    }
    // Run on init
    toggleScope(document.getElementById('scope').value);
</script>
