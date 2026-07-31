<div class="row justify-content-center fade-in">
    <div class="col-lg-9">
        <div class="card" style="background: var(--bg-card); border: 1px solid var(--border-color);">
            <div class="card-header border-color d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h2 class="h5 mb-1 text-accent fw-bold"><?= e($notice['title']) ?></h2>
                    <div class="fs-xs text-muted">
                        Published by: <b><?= e($notice['author_name']) ?></b> &bull; <?= formatDateTime($notice['created_at']) ?>
                    </div>
                </div>
                <a href="<?= url('shared/notices') ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Back to Board
                </a>
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <?php if ($notice['priority'] === 'urgent'): ?>
                        <span class="badge bg-danger px-3 py-1.5 rounded-pill mb-3">Critical Announcement</span>
                    <?php elseif ($notice['priority'] === 'important'): ?>
                        <span class="badge bg-warning text-dark px-3 py-1.5 rounded-pill mb-3">Important Notice</span>
                    <?php endif; ?>

                    <span class="badge bg-secondary px-3 py-1.5 rounded-pill mb-3">
                        Scope: <?= $notice['scope'] === 'group' ? 'Group (' . e($notice['group_name']) . ')' : 'Company-wide' ?>
                    </span>
                </div>
                
                <div class="text-primary fs-sm" style="white-space: pre-wrap; line-height: 1.8;">
                    <?= e($notice['body']) ?>
                </div>
            </div>
        </div>
    </div>
</div>
