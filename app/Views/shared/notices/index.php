<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <h2 class="h4 mb-0 fw-bold text-primary">Notice Board</h2>
    <?php 
    $db = \App\Core\Database::getInstance();
    $isPM = (bool)$db->fetchColumn("SELECT COUNT(*) FROM `groups` WHERE manager_id = ?", [\App\Core\Session::get('user_id')]);
    ?>
    <?php if (auth()['role'] === 'admin' || auth()['role'] === 'hr' || $isPM): ?>
        <a href="<?= url('shared/notices/create') ?>" class="btn btn-success d-flex align-items-center gap-2">
            <i class="bi bi-plus-lg"></i>
            <span>Publish Announcement / Team Notice</span>
        </a>
    <?php endif; ?>
</div>

<div class="row fade-in">
    <?php if (empty($notices)): ?>
        <div class="col-12">
            <div class="card p-5 text-center" style="background: var(--bg-card); border: 1px solid var(--border-color);">
                <p class="text-muted mb-0">No notices posted yet.</p>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($notices as $notice): ?>
            <div class="col-md-12 mb-3">
                <div class="card" style="background: var(--bg-card); border: 1px solid var(--border-color);">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <h4 class="h6 mb-0 text-primary fw-bold">
                                    <a href="<?= url("shared/notices/{$notice['id']}") ?>" class="text-primary hover:text-accent"><?= e($notice['title']) ?></a>
                                </h4>
                                <?php if ($notice['priority'] === 'urgent'): ?>
                                    <span class="badge bg-danger">Urgent</span>
                                <?php elseif ($notice['priority'] === 'important'): ?>
                                    <span class="badge bg-warning text-dark">Important</span>
                                <?php endif; ?>
                                
                                <?php if (isset($notice['is_read']) && !$notice['is_read']): ?>
                                    <span class="badge bg-success">New</span>
                                <?php endif; ?>
                            </div>
                            <span class="text-muted fs-xs"><?= formatDateTime($notice['created_at']) ?></span>
                        </div>
                        
                        <p class="text-secondary fs-sm mb-3">
                            <?= e(substr(strip_tags($notice['body']), 0, 200)) ?>...
                        </p>

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top border-color">
                            <div class="fs-xs text-muted">
                                By: <b><?= e($notice['author_name']) ?></b> 
                                <?php if ($notice['scope'] === 'group'): ?>
                                    &bull; Group: <span class="text-success fw-bold"><?= e($notice['group_name']) ?></span>
                                <?php elseif ($notice['scope'] === 'hr'): ?>
                                    &bull; Target: <span class="badge bg-warning text-dark">HR Only</span>
                                <?php elseif ($notice['scope'] === 'accountant'): ?>
                                    &bull; Target: <span class="badge bg-info text-dark">Accountants Only</span>
                                <?php else: ?>
                                    &bull; Scope: <span class="text-success fw-bold">Company-wide</span>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <a href="<?= url("shared/notices/{$notice['id']}") ?>" class="btn btn-sm btn-ghost text-accent p-0 fw-bold">Read Full Announcement <i class="bi bi-arrow-right"></i></a>
                                <?php if (in_array(auth()['role'] ?? '', ['admin', 'hr'])): ?>
                                    <form action="<?= url("shared/notices/{$notice['id']}/delete") ?>" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this notice?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-ghost text-danger p-0" title="Delete Notice"><i class="bi bi-trash fs-6"></i></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
