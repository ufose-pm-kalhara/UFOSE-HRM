<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">System Audit Trail</h2>
        <p class="text-secondary mb-0 fs-sm">Search and track all security, user actions, and operational events</p>
    </div>
</div>

<!-- Search Filter -->
<div class="audit-logs-card mb-4 fade-in">
    <div class="audit-card-header">
        <div class="header-icon-box">
            <i class="bi bi-search"></i>
        </div>
        <h5 class="header-title">Filter Audit Events</h5>
    </div>
    <div class="audit-card-body p-4">
        <form action="<?= url('admin/audit-log') ?>" method="GET" class="row g-3 align-items-end">
            <div class="col-md-9">
                <label for="action" class="form-label fs-xs fw-bold text-uppercase text-secondary">Search Action / Entity</label>
                <div class="input-group">
                    <span class="input-group-text bg-body-tertiary border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" class="form-control border-start-0" id="action" name="action" value="<?= e($actionFilter) ?>" placeholder="e.g. user.suspended, group.created...">
                </div>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-success w-100 py-2"><i class="bi bi-funnel me-1"></i> Filter Logs</button>
            </div>
        </form>
    </div>
</div>

<!-- Logs Table -->
<div class="audit-logs-card fade-in">
    <div class="audit-card-header d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <div class="header-icon-box">
                <i class="bi bi-shield-lock"></i>
            </div>
            <h5 class="header-title">Audit Records</h5>
        </div>
        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fw-semibold"><?= e($total) ?> Total Events</span>
    </div>
    <div class="audit-card-body">
        <div class="table-responsive">
            <table class="table custom-audit-table align-middle">
                <thead>
                    <tr>
                        <th>TIMESTAMP</th>
                        <th>ACTOR</th>
                        <th>ACTION EVENT</th>
                        <th>TARGET (TYPE & ID)</th>
                        <th>IP ADDRESS</th>
                        <th>METADATA</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">No logs matching the search criteria were found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="col-timestamp fw-medium">
                                    <?= formatDateTime($log['created_at']) ?>
                                </td>
                                <td class="col-user">
                                    <?= e($log['actor_name'] ?: 'System Administrator') ?>
                                </td>
                                <td class="col-action">
                                    <code><?= e($log['action']) ?></code>
                                </td>
                                <td>
                                    <?php if ($log['target_type']): ?>
                                        <span class="badge bg-secondary"><?= e($log['target_type']) ?></span>
                                        <?php if ($log['target_id']): ?>
                                            <span class="text-muted fs-xs">#<?= e($log['target_id']) ?></span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="col-ip">
                                    <?= e($log['ip_address']) ?>
                                </td>
                                <td class="col-ip fs-xs">
                                    <?php if ($log['before_value']): ?>
                                        <pre class="m-0 text-muted" style="max-width: 250px; overflow-x: auto; font-size: 11px;"><?= e($log['before_value']) ?></pre>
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

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <nav class="d-flex justify-content-center p-3 border-top border-light-subtle">
                <ul class="pagination mb-0">
                    <li class="page-item <?= $pageNo <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= url('admin/audit-log?page=' . ($pageNo - 1) . ($actionFilter ? '&action=' . urlencode($actionFilter) : '')) ?>">Previous</a>
                    </li>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= $pageNo === $i ? 'active' : '' ?>">
                            <a class="page-link" href="<?= url('admin/audit-log?page=' . $i . ($actionFilter ? '&action=' . urlencode($actionFilter) : '')) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $pageNo >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= url('admin/audit-log?page=' . ($pageNo + 1) . ($actionFilter ? '&action=' . urlencode($actionFilter) : '')) ?>">Next</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>
