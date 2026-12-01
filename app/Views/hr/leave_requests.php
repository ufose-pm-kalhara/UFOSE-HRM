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
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="fw-bold text-dark-title"><?= e($req['employee_name']) ?></div>
                                                <span class="badge <?= ($req['employment_type'] ?? 'permanent') === 'temporary' ? 'bg-warning text-dark' : 'bg-info-subtle text-info' ?>" style="font-size:10px;">
                                                    <?= ucfirst($req['employment_type'] ?? 'permanent') ?>
                                                </span>
                                            </div>
                                            <div class="text-muted fs-xs"><?= e($req['employee_email']) ?></div>
                                        </td>
                                        <td>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 text-uppercase fw-bold fs-xs">
                                                <?= e(leaveTypeLabel($req['leave_type'])) ?>
                                            </span>
                                        </td>
                                        <td class="col-timestamp fw-medium">
                                            <div class="d-flex flex-wrap gap-1" style="max-width: 240px;">
                                                <?php foreach ($req['dates'] ?? [] as $dRow):
                                                    $dCls = $dRow['status'] === 'approved' ? 'bg-success-subtle text-success border-success-subtle'
                                                          : ($dRow['status'] === 'rejected' ? 'bg-danger-subtle text-danger border-danger-subtle text-decoration-line-through'
                                                          : 'bg-warning-subtle text-dark border-warning-subtle');
                                                ?>
                                                    <span class="badge border <?= $dCls ?>" style="font-size:10.5px;" title="<?= !empty($dRow['review_note']) ? e($dRow['review_note']) : e(ucfirst($dRow['status'])) ?>">
                                                        <?= date('M d, Y', strtotime($dRow['leave_date'])) ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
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
                                                <div class="d-flex justify-content-end flex-wrap gap-1">
                                                    <button type="button"
                                                            class="btn btn-sm btn-outline-primary"
                                                            onclick='openReviewDatesModal(<?= (int) $req["id"] ?>, <?= json_encode($req["employee_name"]) ?>, <?= json_encode($req["dates"] ?? []) ?>)'>
                                                        <i class="bi bi-calendar2-check me-1"></i> Review Dates
                                                    </button>
                                                    <form action="<?= url("hr/leave-requests/{$req['id']}/approve") ?>" method="POST" class="d-inline" onsubmit="return confirm('Approve all selected dates?')">
                                                        <?= csrf_field() ?>
                                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Approve All">
                                                            <i class="bi bi-check-lg"></i>
                                                        </button>
                                                    </form>
                                                    <form action="<?= url("hr/leave-requests/{$req['id']}/reject") ?>" method="POST" class="d-inline" onsubmit="return confirm('Reject entire leave request?')">
                                                        <?= csrf_field() ?>
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Reject All">
                                                            <i class="bi bi-x-lg"></i>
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
                        <h5 class="card-title fw-bold text-dark-title mb-1">General Leave Quotas (By Employment Type)</h5>
                        <p class="text-secondary fs-sm mb-0">Set base annual leave counts for <?= e($year) ?>. Employees with specific period allocations are skipped automatically so their custom counts stay intact.</p>
                    </div>
                    <div class="card-body p-4">
                        <form action="<?= url('hr/leave-allocations/general') ?>" method="POST">
                            <?= csrf_field() ?>

                            <div class="row g-3 mb-3">
                                <div class="col-md-7">
                                    <label for="target_employment_type" class="form-label fs-xs fw-bold text-uppercase text-secondary">Apply Quota To</label>
                                    <select name="target_employment_type" id="target_employment_type" class="form-select">
                                        <option value="permanent" selected>Permanent Employees Only</option>
                                        <option value="temporary">Temporary Employees Only</option>
                                        <option value="all">All Active Employees</option>
                                    </select>
                                </div>
                                <div class="col-md-5 d-flex align-items-end">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="overwrite_custom" name="overwrite_custom" value="1">
                                        <label class="form-check-label small fw-semibold" for="overwrite_custom">
                                            Overwrite custom period overrides
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <div class="p-3 rounded-3 border border-success-subtle text-center" style="background: rgba(0, 200, 83, 0.03);">
                                        <label for="medical_days" class="form-label fs-xs fw-bold text-uppercase text-success mb-2">Medical Leave (Days)</label>
                                        <input type="number" step="0.5" min="0" class="form-control text-center font-monospace fs-5 fw-bold" id="medical_days" name="medical_days" value="10" required>
                                        <span class="fs-xs text-muted mt-1 d-block">Medical &amp; Health</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="p-3 rounded-3 border border-info-subtle text-center" style="background: rgba(2, 136, 209, 0.03);">
                                        <label for="casual_days" class="form-label fs-xs fw-bold text-uppercase text-info mb-2">Casual Leave (Days)</label>
                                        <input type="number" step="0.5" min="0" class="form-control text-center font-monospace fs-5 fw-bold" id="casual_days" name="casual_days" value="10" required>
                                        <span class="fs-xs text-muted mt-1 d-block">Personal &amp; Short Absences</span>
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
                                <button type="submit" class="btn btn-success px-4 shadow-sm"><i class="bi bi-save me-1.5"></i> Apply Quotas</button>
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
                                <label for="alloc_user" class="form-label fs-xs fw-bold text-uppercase text-secondary">Select Employee <span class="text-danger">*</span></label>
                                <select name="user_id" id="alloc_user" class="form-select" required onchange="renderSelectedEmployeePreview(this.value)">
                                    <option value="">-- Choose Employee --</option>
                                    <?php foreach ($employees as $emp): ?>
                                        <option value="<?= $emp['id'] ?>">
                                            <?= e($emp['name']) ?> (<?= e($emp['position'] ?: 'Staff') ?> — <?= ucfirst($emp['employment_type'] ?? 'permanent') ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div id="empCurrentBalanceBox" class="mt-2 p-2 px-3 rounded-3 bg-light border small d-none"></div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fs-xs fw-bold text-uppercase text-secondary d-block mb-2">Specific Leave Counts For This Employee (Days)</label>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <div class="p-2 rounded-3 border border-success-subtle bg-success-subtle bg-opacity-25">
                                            <label for="spec_medical_days" class="form-label fs-xxs fw-bold text-success text-uppercase mb-1">Medical Leave</label>
                                            <input type="number" step="0.5" min="0" class="form-control form-control-sm text-center fw-bold" id="spec_medical_days" name="medical_days" placeholder="0">
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-2 rounded-3 border border-info-subtle bg-info-subtle bg-opacity-25">
                                            <label for="spec_casual_days" class="form-label fs-xxs fw-bold text-info text-uppercase mb-1">Casual Leave</label>
                                            <input type="number" step="0.5" min="0" class="form-control form-control-sm text-center fw-bold" id="spec_casual_days" name="casual_days" placeholder="0">
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-2 rounded-3 border border-primary-subtle bg-primary-subtle bg-opacity-25">
                                            <label for="spec_annual_days" class="form-label fs-xxs fw-bold text-primary text-uppercase mb-1">Annual Leave</label>
                                            <input type="number" step="0.5" min="0" class="form-control form-control-sm text-center fw-bold" id="spec_annual_days" name="annual_days" placeholder="0">
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-2 rounded-3 border border-secondary-subtle bg-light">
                                            <label for="spec_special_days" class="form-label fs-xxs fw-bold text-secondary text-uppercase mb-1">Special / Other</label>
                                            <input type="number" step="0.5" min="0" class="form-control form-control-sm text-center fw-bold" id="spec_special_days" name="special_days" placeholder="0">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="valid_from" class="form-label fs-xs fw-bold text-uppercase text-secondary">Period Start <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="valid_from" name="valid_from" value="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="valid_to" class="form-label fs-xs fw-bold text-uppercase text-secondary">Period End <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="valid_to" name="valid_to" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="form-check p-2 px-3 rounded-3 border border-warning-subtle bg-warning-subtle">
                                    <input type="hidden" name="replace_general" value="0">
                                    <input class="form-check-input ms-0 me-2" type="checkbox" id="replace_general" name="replace_general" value="1" checked>
                                    <label class="form-check-label small fw-bold text-dark" for="replace_general">
                                        Remove general leave counts from this employee
                                    </label>
                                    <div class="fs-xxs text-secondary mt-1">
                                        Removes all general quotas from this employee so only the specific counts entered above apply for this period.
                                    </div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="alloc_reason" class="form-label fs-xs fw-bold text-uppercase text-secondary">Reason / Purpose <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="alloc_reason" name="reason" rows="2" placeholder="e.g. Temporary contract period allocation..." required></textarea>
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
                                                <td class="col-user fw-bold">
                                                    <div><?= e($alloc['employee_name']) ?></div>
                                                    <span class="badge <?= ($alloc['employment_type'] ?? 'permanent') === 'temporary' ? 'bg-warning text-dark' : 'bg-info-subtle text-info' ?>" style="font-size:10px;">
                                                        <?= ucfirst($alloc['employment_type'] ?? 'permanent') ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="fw-bold text-success font-monospace"><?= e($alloc['allocated_days']) ?> Days</div>
                                                    <span class="badge bg-secondary-subtle text-secondary border fs-xs text-uppercase"><?= e(leaveTypeLabel($alloc['leave_type'])) ?></span>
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
                                <th class="text-end">CUSTOMIZE</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($balances)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-exclamation-circle fs-1 d-block mb-2 text-warning"></i>
                                        No leave balances found for <?= e($year) ?>. Click "General Quota" tab to set initial quotas.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($balances as $b): ?>
                                    <tr>
                                        <td class="col-user">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="fw-bold text-dark-title"><?= e($b['employee_name']) ?></div>
                                                <span class="badge <?= ($b['employment_type'] ?? 'permanent') === 'temporary' ? 'bg-warning text-dark' : 'bg-info-subtle text-info' ?>" style="font-size:10px;">
                                                    <?= ucfirst($b['employment_type'] ?? 'permanent') ?>
                                                </span>
                                            </div>
                                            <div class="text-muted fs-xs"><?= e($b['employee_email']) ?></div>
                                        </td>
                                        <td class="col-timestamp"><?= e($b['position'] ?: 'Staff') ?></td>
                                        <td>
                                            <span class="badge bg-secondary-subtle text-secondary border text-uppercase font-monospace"><?= e(leaveTypeLabel($b['leave_type'])) ?></span>
                                            <?php if (!empty($b['is_custom_override'])): ?>
                                                <div class="text-primary fs-xxs fw-semibold mt-1">
                                                    Custom Period<?php if (!empty($b['period_start']) && !empty($b['period_end'])): ?> (<?= formatDate($b['period_start']) ?> – <?= formatDate($b['period_end']) ?>)<?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="fw-bold font-monospace"><?= e($b['total_days']) ?> Days</td>
                                        <td class="fw-semibold font-monospace text-danger"><?= e($b['used_days']) ?> Days</td>
                                        <td>
                                            <span class="fw-bold font-monospace fs-6 <?= (float)$b['remaining_days'] > 0 ? 'text-success' : 'text-danger' ?>">
                                                <?= e($b['remaining_days']) ?> Days
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" onclick="jumpToSpecificAllocation(<?= (int) $b['user_id'] ?>)">
                                                <i class="bi bi-sliders2 me-1"></i> Set Specific
                                            </button>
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

<script>
const HR_BALANCES_BY_USER = <?= json_encode(array_reduce($balances, function($acc, $b) {
    $uid = (int) $b['user_id'];
    $acc[$uid][] = [
        'type' => leaveTypeLabel($b['leave_type']),
        'total' => $b['total_days'],
        'remaining' => $b['remaining_days'],
        'is_custom' => !empty($b['is_custom_override']),
    ];
    return $acc;
}, [])) ?>;

function renderSelectedEmployeePreview(uid) {
    const box = document.getElementById('empCurrentBalanceBox');
    if (!box) return;
    const rows = HR_BALANCES_BY_USER[Number(uid)] || [];
    if (!uid) {
        box.classList.add('d-none');
        return;
    }
    box.classList.remove('d-none');
    if (!rows.length) {
        box.innerHTML = '<span class="text-muted">No current leave balances assigned to this employee.</span>';
        return;
    }
    box.innerHTML = '<div class="fw-bold text-dark mb-1">Current Leave Quotas:</div>'
        + rows.map(r => `<span class="badge ${r.is_custom ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-dark'} me-1 mb-1">${r.type}: ${r.remaining}/${r.total}d</span>`).join('');
}

function jumpToSpecificAllocation(uid) {
    const tabBtn = document.getElementById('specific-tab');
    if (tabBtn) bootstrap.Tab.getOrCreateInstance(tabBtn).show();
    const sel = document.getElementById('alloc_user');
    if (sel) {
        sel.value = String(uid);
        renderSelectedEmployeePreview(uid);
        sel.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
}

const LEAVE_REVIEW_BASE = <?= json_encode(url(activeRole() === 'admin' ? 'admin/leave-requests' : 'hr/leave-requests')) ?>;

function openReviewDatesModal(reqId, empName, dates) {
    const form = document.getElementById('reviewLeaveDatesForm');
    form.action = `${LEAVE_REVIEW_BASE}/${reqId}/review-dates`;
    document.getElementById('revEmpName').textContent = empName || 'Employee';

    const list = document.getElementById('revDatesList');
    list.innerHTML = (dates || []).map(d => {
        const key = String(d.id || d.leave_date);
        const pretty = new Date(d.leave_date + 'T00:00:00').toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
        return `<div class="p-3 rounded-3 border bg-light-subtle mb-2">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="fw-bold text-dark"><i class="bi bi-calendar-event text-success me-2"></i>${pretty}</div>
                <div class="btn-group btn-group-sm" role="group">
                    <input type="radio" class="btn-check" name="date_decisions[${key}]" id="dec_app_${key}" value="approved" checked onchange="toggleDateRejectNote('${key}', false)">
                    <label class="btn btn-outline-success" for="dec_app_${key}">Valid / Approve</label>
                    <input type="radio" class="btn-check" name="date_decisions[${key}]" id="dec_rej_${key}" value="rejected" onchange="toggleDateRejectNote('${key}', true)">
                    <label class="btn btn-outline-danger" for="dec_rej_${key}">Reject Date</label>
                </div>
            </div>
            <div class="mt-2 d-none" id="rej_note_wrap_${key}">
                <input type="text" class="form-control form-control-sm border-danger-subtle" name="date_notes[${key}]" placeholder="Reject message for this specific date (sent to employee)...">
            </div>
        </div>`;
    }).join('');

    bootstrap.Modal.getOrCreateInstance(document.getElementById('reviewLeaveDatesModal')).show();
}

function toggleDateRejectNote(key, show) {
    const wrap = document.getElementById(`rej_note_wrap_${key}`);
    if (!wrap) return;
    wrap.classList.toggle('d-none', !show);
    const inp = wrap.querySelector('input');
    if (inp) inp.required = !!show;
}

document.addEventListener('DOMContentLoaded', () => {
    const revModal = document.getElementById('reviewLeaveDatesModal');
    if (revModal && revModal.parentElement !== document.body) {
        document.body.appendChild(revModal);
    }
});
</script>

<!-- Review Individual Leave Dates Modal -->
<div class="modal fade" id="reviewLeaveDatesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form id="reviewLeaveDatesForm" action="" method="POST" class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <?= csrf_field() ?>
            <div class="modal-header border-0 px-4 py-3 text-white" style="background: linear-gradient(135deg, #064e3b 0%, #059669 60%, #10b981 100%);">
                <div>
                    <h5 class="modal-title fw-bold mb-0"><i class="bi bi-calendar2-check me-2"></i>Review Requested Dates</h5>
                    <small id="revEmpName" class="opacity-75"></small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <p class="small text-secondary mb-3">Approve valid dates or reject specific invalid date(s) with a reason. The employee will be notified immediately.</p>
                <div id="revDatesList"></div>
                <div class="mt-3">
                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">General Note (Optional)</label>
                    <input type="text" name="review_notes" class="form-control form-control-sm" placeholder="Optional overall review remark">
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-2 justify-content-between bg-light bg-opacity-50">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">
                    <i class="bi bi-send-check me-1"></i> Submit Review &amp; Notify
                </button>
            </div>
        </form>
    </div>
</div>
