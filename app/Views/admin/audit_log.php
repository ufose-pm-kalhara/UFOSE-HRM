<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">System Audit Trail</h2>
        <p class="text-secondary mb-0 fs-sm">Search and track security, user actions, and operational events</p>
    </div>
    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2 fw-semibold">
        <i class="bi bi-shield-check me-1"></i> <?= e($total) ?> Total Events
    </span>
</div>

<!-- Filter Card -->
<div class="hr-glass-card mb-4 fade-in">
    <div class="hr-glass-card-header">
        <div class="hr-glass-card-title">
            <span class="hr-title-icon"><i class="bi bi-search"></i></span>
            <span>Filter Audit Events</span>
        </div>
    </div>
    <div class="p-3 p-md-4">
        <form action="<?= url('admin/audit-log') ?>" method="GET" class="row g-3 align-items-end">
            <div class="col-md-9">
                <label for="action" class="form-label fs-xs fw-bold text-uppercase text-secondary">Search Action / Event</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 rounded-start-3"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" class="form-control border-start-0" id="action" name="action" value="<?= e($actionFilter) ?>" placeholder="e.g. user.suspended, group.created, shift.clock_in...">
                </div>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-success w-100 py-2 rounded-pill fw-semibold">
                    <i class="bi bi-funnel me-1"></i> Filter Logs
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Audit Records Table Card -->
<div class="hr-glass-card fade-in">
    <div class="hr-glass-card-header">
        <div class="hr-glass-card-title">
            <span class="hr-title-icon"><i class="bi bi-shield-lock"></i></span>
            <span>Audit Records</span>
        </div>
        <span class="fs-xs text-muted fw-semibold">Page <?= (int) $pageNo ?> of <?= max(1, (int) $totalPages) ?></span>
    </div>

    <div class="table-responsive px-3 pb-3 pt-2">
        <table class="table hr-table align-middle">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Actor</th>
                    <th>Action Event</th>
                    <th>Target</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">No logs matching the search criteria were found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="text-nowrap fw-medium text-secondary">
                                <?= formatDateTime($log['created_at']) ?>
                            </td>
                            <td>
                                <span class="fw-bold text-dark"><?= e($log['actor_name'] ?: 'System Administrator') ?></span>
                            </td>
                            <td>
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1 fw-semibold">
                                    <?= e($log['action']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($log['target_type'])): ?>
                                    <span class="badge bg-secondary-subtle text-dark rounded-pill px-2 py-1"><?= e($log['target_type']) ?></span>
                                    <?php if (!empty($log['target_id'])): ?>
                                        <span class="text-muted fs-xxs ms-1">#<?= e($log['target_id']) ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($log['before_value'])): ?>
                                    <div class="text-muted fs-xxs text-truncate" style="max-width: 280px;" title="<?= e($log['before_value']) ?>">
                                        <?= e($log['before_value']) ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="d-flex justify-content-center p-3 border-top border-success-subtle">
            <ul class="pagination pagination-sm mb-0 gap-1">
                <li class="page-item <?= $pageNo <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link rounded-pill px-3" href="<?= url('admin/audit-log?page=' . ($pageNo - 1) . ($actionFilter ? '&action=' . urlencode($actionFilter) : '')) ?>">Previous</a>
                </li>
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $pageNo === $i ? 'active' : '' ?>">
                        <a class="page-link rounded-pill px-3" href="<?= url('admin/audit-log?page=' . $i . ($actionFilter ? '&action=' . urlencode($actionFilter) : '')) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $pageNo >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link rounded-pill px-3" href="<?= url('admin/audit-log?page=' . ($pageNo + 1) . ($actionFilter ? '&action=' . urlencode($actionFilter) : '')) ?>">Next</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>
