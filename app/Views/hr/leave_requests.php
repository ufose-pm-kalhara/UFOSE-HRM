<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Leave Management & Allocations</h2>
        <p class="text-secondary mb-0 fs-sm">Define general leave quotas, grant specific employee leaves, and manage requests</p>
    </div>
</div>

<!-- Navigation Tabs -->
<ul class="nav nav-pills mb-4 fade-in gap-2 border-bottom border-light-subtle pb-3" id="leaveTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active d-flex align-items-center gap-2 fw-semibold px-3 py-2" id="requests-tab" data-bs-toggle="tab" data-bs-target="#requests-pane" type="button" role="tab">
            <i class="bi bi-clock-history"></i>
            <span>Leave Requests</span>
            <?php 
                $pendingCount = count(array_filter($requests, fn($r) => $r['status'] === 'pending'));
                if ($pendingCount > 0): 
            ?>
                <span class="badge bg-warning text-dark rounded-pill ms-1"><?= $pendingCount ?></span>
            <?php endif; ?>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link d-flex align-items-center gap-2 fw-semibold px-3 py-2" id="general-tab" data-bs-toggle="tab" data-bs-target="#general-pane" type="button" role="tab">
            <i class="bi bi-people-fill"></i>
            <span>General Quota (All Employees)</span>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link d-flex align-items-center gap-2 fw-semibold px-3 py-2" id="specific-tab" data-bs-toggle="tab" data-bs-target="#specific-pane" type="button" role="tab">
            <i class="bi bi-person-check-fill"></i>
            <span>Specific Employee Leave</span>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link d-flex align-items-center gap-2 fw-semibold px-3 py-2" id="balances-tab" data-bs-toggle="tab" data-bs-target="#balances-pane" type="button" role="tab">
            <i class="bi bi-pie-chart-fill"></i>
            <span>Employee Balances (<?= e($year) ?>)</span>
        </button>
    </li>
</ul>

<div class="tab-content fade-in" id="leaveTabContent">

    <!-- 1. LEAVE REQUESTS PANE -->
    <div class="tab-pane fade show active" id="requests-pane" role="tabpanel" aria-labelledby="requests-tab">
        <div class="audit-logs-card">
            <div class="audit-card-header d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <div class="header-icon-box">
                        <i class="bi bi-journal-text"></i>
                    </div>
                    <h5 class="header-title">Employee Leave Applications</h5>
                </div>
                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-1.5 fw-semibold"><?= count($requests) ?> Applications</span>
            </div>
            <div class="audit-card-body">
                <div class="table-responsive">
                    <table class="table custom-audit-table align-middle">
                        <thead>
                            <tr>
                                <th>EMPLOYEE</th>
                                <th>LEAVE TYPE</th>
                                <th>DATE RANGE</th>
                                <th>DAYS</th>
                                <th>REASON</th>
                                <th>STATUS</th>
                                <th class="text-end">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($requests)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                        No leave requests submitted yet.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($requests as $req): ?>
                                    <tr>
                                        <td class="col-user">
                                            <div class="fw-bold text-dark-title"><?= e($req['employee_name']) ?></div>
                                            <div class="text-muted fs-xs"><?= e($req['employee_email']) ?></div>
                                        </td>
                                        <td>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 text-uppercase fw-bold fs-xs">
                                                <?= e(ucfirst($req['leave_type'])) ?>
                                            </span>
                                        </td>
                                        <td class="col-timestamp fw-medium">
                                            <?= date('M d, Y', strtotime($req['start_date'])) ?> to <?= date('M d, Y', strtotime($req['end_date'])) ?>
                                        </td>
                                        <td class="fw-bold font-monospace"><?= e($req['total_days']) ?> days</td>
                                        <td class="fs-xs text-secondary" style="max-width: 220px;" title="<?= e($req['reason']) ?>">
                                            <?= e($req['reason'] ?: 'No reason provided') ?>
                                        </td>
                                        <td>
                                            <?php if ($req['status'] === 'pending'): ?>
                                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2.5 py-1 fw-bold">Pending</span>
                                            <?php elseif ($req['status'] === 'approved'): ?>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 fw-bold">Approved</span>
                                            <?php elseif ($req['status'] === 'rejected'): ?>
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1 fw-bold">Rejected</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2.5 py-1 fw-bold"><?= e(ucfirst($req['status'])) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <?php if ($req['status'] === 'pending'): ?>
                                                <div class="d-flex justify-content-end gap-1.5">
                                                    <form action="<?= url("hr/leave-requests/{$req['id']}/approve") ?>" method="POST" class="d-inline" onsubmit="return confirm('Approve leave request?')">
                                                        <?= csrf_field() ?>
                                                        <button type="submit" class="btn btn-sm btn-outline-success">
                                                            <i class="bi bi-check-lg me-1"></i> Approve
                                                        </button>
                                                    </form>
                                                    <form action="<?= url("hr/leave-requests/{$req['id']}/reject") ?>" method="POST" class="d-inline" onsubmit="return confirm('Reject leave request?')">
                                                        <?= csrf_field() ?>
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                                            <i class="bi bi-x-lg me-1"></i> Reject
                                                        </button>
                                                    </form>
                                                </div>
                                            <?php else: ?>
                                                <div class="fs-xs text-muted">
                                                    Reviewed by: <b><?= e($req['reviewer_name'] ?: 'System') ?></b>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. GENERAL QUOTA PANE -->
    <div class="tab-pane fade" id="general-pane" role="tabpanel" aria-labelledby="general-tab">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm" style="background: var(--bg-card); border: 1px solid var(--border-color) !important; border-radius: 12px;">
                    <div class="card-header border-bottom border-light-subtle p-4 bg-body-tertiary">
                        <h5 class="card-title fw-bold text-dark-title mb-1">General Leave Quotas (All Active Employees)</h5>
                        <p class="text-secondary fs-sm mb-0">Set or update the base annual leave counts allocated to every active employee for <?= e($year) ?>. Employees will be able to apply up to these counts.</p>
                    </div>
                    <div class="card-body p-4">
                        <form action="<?= url('hr/leave-allocations/general') ?>" method="POST">
                            <?= csrf_field() ?>

                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <div class="p-3 rounded-3 border border-success-subtle text-center" style="background: rgba(0, 200, 83, 0.03);">
                                        <label for="sick_days" class="form-label fs-xs fw-bold text-uppercase text-success mb-2">Sick Leave (Days)</label>
                                        <input type="number" step="0.5" min="0" class="form-control text-center font-monospace fs-5 fw-bold" id="sick_days" name="sick_days" value="10" required>
                                        <span class="fs-xs text-muted mt-1 d-block">Medical & Health</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="p-3 rounded-3 border border-info-subtle text-center" style="background: rgba(2, 136, 209, 0.03);">
                                        <label for="casual_days" class="form-label fs-xs fw-bold text-uppercase text-info mb-2">Casual Leave (Days)</label>
                                        <input type="number" step="0.5" min="0" class="form-control text-center font-monospace fs-5 fw-bold" id="casual_days" name="casual_days" value="10" required>
                                        <span class="fs-xs text-muted mt-1 d-block">Personal & Short Absences</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="p-3 rounded-3 border border-primary-subtle text-center" style="background: rgba(13, 110, 253, 0.03);">
                                        <label for="annual_days" class="form-label fs-xs fw-bold text-uppercase text-primary mb-2">Annual Leave (Days)</label>
                                        <input type="number" step="0.5" min="0" class="form-control text-center font-monospace fs-5 fw-bold" id="annual_days" name="annual_days" value="14" required>
                                        <span class="fs-xs text-muted mt-1 d-block">Paid Vacation</span>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-2">
                                <button type="submit" class="btn btn-success px-4 shadow-sm"><i class="bi bi-save me-1.5"></i> Apply Quotas To All Active Employees</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. SPECIFIC EMPLOYEE ALLOCATION PANE -->
    <div class="tab-pane fade" id="specific-pane" role="tabpanel" aria-labelledby="specific-tab">
        <div class="row g-4">
            <!-- Assignment Form -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm h-100" style="background: var(--bg-card); border: 1px solid var(--border-color) !important; border-radius: 12px;">
                    <div class="card-header border-bottom border-light-subtle p-4">
                        <h5 class="card-title fw-bold text-dark-title mb-1">Assign Custom Employee Leave</h5>
                        <p class="text-secondary fs-sm mb-0">Grant specific leave days to an individual employee for a specific date range with a custom reason.</p>
                    </div>
                    <div class="card-body p-4">
                        <form action="<?= url('hr/leave-allocations/specific') ?>" method="POST">
                            <?= csrf_field() ?>

                            <div class="mb-3">
                                <label for="alloc_user" class="form-label fs-xs fw-bold text-uppercase text-secondary">Target Employee <span class="text-danger">*</span></label>
                                <select name="user_id" id="alloc_user" class="form-select" required>
                                    <option value="">Select Employee</option>
                                    <?php foreach ($employees as $emp): ?>
                                        <option value="<?= $emp['id'] ?>"><?= e($emp['name']) ?> (<?= e($emp['position'] ?: 'Staff') ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="alloc_type" class="form-label fs-xs fw-bold text-uppercase text-secondary">Leave Category <span class="text-danger">*</span></label>
                                    <select name="leave_type" id="alloc_type" class="form-select" required>
                                        <option value="sick">Sick Leave</option>
                                        <option value="casual">Casual Leave</option>
                                        <option value="annual">Annual Leave</option>
                                        <option value="special">Special / Training</option>
                                        <option value="unpaid">Unpaid Leave</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="alloc_days" class="form-label fs-xs fw-bold text-uppercase text-secondary">Allocated Days <span class="text-danger">*</span></label>
                                    <input type="number" step="0.5" min="0.5" class="form-control" id="alloc_days" name="allocated_days" placeholder="e.g. 3.0" required>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="valid_from" class="form-label fs-xs fw-bold text-uppercase text-secondary">Valid From <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="valid_from" name="valid_from" value="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="valid_to" class="form-label fs-xs fw-bold text-uppercase text-secondary">Valid To <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="valid_to" name="valid_to" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" required>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="alloc_reason" class="form-label fs-xs fw-bold text-uppercase text-secondary">Reason / Purpose <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="alloc_reason" name="reason" rows="3" placeholder="e.g. Special study leave granted for certification exam..." required></textarea>
                            </div>

                            <button type="submit" class="btn btn-success w-100 shadow-sm"><i class="bi bi-person-plus-fill me-1.5"></i> Grant Leave Allocation</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Existing Custom Allocations Table -->
            <div class="col-lg-7">
                <div class="audit-logs-card h-100">
                    <div class="audit-card-header d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2">
                            <div class="header-icon-box">
                                <i class="bi bi-card-checklist"></i>
                            </div>
                            <h5 class="header-title">HR Granted Specific Allocations</h5>
                        </div>
                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-1.5 fw-semibold"><?= count($specificAllocations) ?> Granted</span>
                    </div>
                    <div class="audit-card-body">
                        <div class="table-responsive">
                            <table class="table custom-audit-table align-middle">
                                <thead>
                                    <tr>
                                        <th>EMPLOYEE</th>
                                        <th>TYPE & DAYS</th>
                                        <th>VALIDITY</th>
                                        <th>REASON</th>
                                        <th class="text-end">ACTION</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($specificAllocations)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-5 text-muted">
                                                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                                No specific custom leaves assigned yet.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($specificAllocations as $alloc): ?>
                                            <tr>
                                                <td class="col-user fw-bold"><?= e($alloc['employee_name']) ?></td>
                                                <td>
                                                    <div class="fw-bold text-success font-monospace">+<?= e($alloc['allocated_days']) ?> Days</div>
                                                    <span class="badge bg-secondary-subtle text-secondary border fs-xs text-uppercase"><?= e($alloc['leave_type']) ?></span>
                                                </td>
                                                <td class="col-timestamp fs-xs">
                                                    <?= date('M d, Y', strtotime($alloc['valid_from'])) ?><br />to <?= date('M d, Y', strtotime($alloc['valid_to'])) ?>
                                                </td>
                                                <td class="fs-xs text-secondary" style="max-width: 180px;" title="<?= e($alloc['reason']) ?>">
                                                    <?= e($alloc['reason']) ?>
                                                </td>
                                                <td class="text-end">
                                                    <form action="<?= url("hr/leave-allocations/{$alloc['id']}/delete") ?>" method="POST" onsubmit="return confirm('Revoke this leave allocation?');">
                                                        <?= csrf_field() ?>
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Revoke Allocation"><i class="bi bi-trash"></i></button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. EMPLOYEE BALANCES PANE -->
    <div class="tab-pane fade" id="balances-pane" role="tabpanel" aria-labelledby="balances-tab">
        <div class="audit-logs-card">
            <div class="audit-card-header d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <div class="header-icon-box">
                        <i class="bi bi-pie-chart"></i>
                    </div>
                    <h5 class="header-title">All Employee Leave Balances (Year <?= e($year) ?>)</h5>
                </div>
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1.5 fw-semibold"><?= count($balances) ?> Records</span>
            </div>
            <div class="audit-card-body">
                <div class="table-responsive">
                    <table class="table custom-audit-table align-middle">
                        <thead>
                            <tr>
                                <th>EMPLOYEE</th>
                                <th>POSITION</th>
                                <th>LEAVE CATEGORY</th>
                                <th>TOTAL ALLOCATED</th>
                                <th>USED DAYS</th>
                                <th>REMAINING DAYS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($balances)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="bi bi-exclamation-circle fs-1 d-block mb-2 text-warning"></i>
                                        No leave balances found for <?= e($year) ?>. Click "General Quota" tab to set initial quotas.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($balances as $b): ?>
                                    <tr>
                                        <td class="col-user">
                                            <div class="fw-bold text-dark-title"><?= e($b['employee_name']) ?></div>
                                            <div class="text-muted fs-xs"><?= e($b['employee_email']) ?></div>
                                        </td>
                                        <td class="col-timestamp"><?= e($b['position'] ?: 'Staff') ?></td>
                                        <td>
                                            <span class="badge bg-secondary-subtle text-secondary border text-uppercase font-monospace"><?= e($b['leave_type']) ?></span>
                                        </td>
                                        <td class="fw-bold font-monospace"><?= e($b['total_days']) ?> Days</td>
                                        <td class="fw-semibold font-monospace text-danger"><?= e($b['used_days']) ?> Days</td>
                                        <td>
                                            <span class="fw-bold font-monospace fs-6 <?= (float)$b['remaining_days'] > 0 ? 'text-success' : 'text-danger' ?>">
                                                <?= e($b['remaining_days']) ?> Days
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>
