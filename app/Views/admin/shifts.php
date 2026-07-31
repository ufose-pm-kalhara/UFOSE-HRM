<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Shift Schedules & Roster</h2>
        <p class="text-secondary mb-0 fs-sm">Assign shift patterns and view employee roster schedules</p>
    </div>
</div>

<div class="row fade-in">
    <!-- Schedule Form -->
    <div class="col-lg-4 mb-4">
        <div class="audit-logs-card">
            <div class="audit-card-header">
                <div class="header-icon-box">
                    <i class="bi bi-calendar-plus"></i>
                </div>
                <h5 class="header-title">Assign Shift</h5>
            </div>
            <div class="audit-card-body p-4">
                <form action="<?= url('admin/shifts/create') ?>" method="POST">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="user_id" class="form-label fs-xs fw-bold text-uppercase text-secondary">Employee</label>
                        <select name="user_id" id="user_id" class="form-select" required>
                            <option value="">Select Employee</option>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?= $emp['id'] ?>"><?= e($emp['name']) ?> (<?= e($emp['position'] ?: 'Employee') ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="shift_type_id" class="form-label fs-xs fw-bold text-uppercase text-secondary">Shift Type</label>
                        <select name="shift_type_id" id="shift_type_id" class="form-select" required>
                            <option value="">Select Shift Type</option>
                            <?php foreach ($shiftTypes as $st): ?>
                                <option value="<?= $st['id'] ?>">
                                    <?= e($st['name']) ?> (<?= date('H:i', strtotime($st['start_time'])) ?> - <?= date('H:i', strtotime($st['end_time'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="scheduled_date" class="form-label fs-xs fw-bold text-uppercase text-secondary">Scheduled Date</label>
                        <input type="date" class="form-control" id="scheduled_date" name="scheduled_date" required min="<?= date('Y-m-d') ?>">
                    </div>

                    <button type="submit" class="btn btn-success w-100 mt-2 py-2 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> Schedule Shift
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Assigned Roster List -->
    <div class="col-lg-8 mb-4">
        <div class="audit-logs-card">
            <div class="audit-card-header">
                <div class="header-icon-box">
                    <i class="bi bi-calendar2-week"></i>
                </div>
                <h5 class="header-title">Active Roster List</h5>
            </div>
            <div class="audit-card-body">
                <div class="table-responsive">
                    <table class="table custom-audit-table align-middle">
                        <thead>
                            <tr>
                                <th>EMPLOYEE</th>
                                <th>ROSTER DATE</th>
                                <th>SHIFT SCHEDULE</th>
                                <th>STATUS</th>
                                <th class="text-end">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($shifts)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">No scheduled rosters found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($shifts as $s): ?>
                                    <tr>
                                        <td class="col-user fw-bold"><?= e($s['employee_name']) ?></td>
                                        <td class="col-timestamp fw-semibold"><?= formatDate($s['scheduled_date']) ?></td>
                                        <td>
                                            <div class="col-user fw-bold"><?= e($s['shift_name']) ?></div>
                                            <div class="col-ip fs-xs"><?= date('h:i A', strtotime($s['start_time'])) ?> - <?= date('h:i A', strtotime($s['end_time'])) ?></div>
                                        </td>
                                        <td>
                                            <?= statusBadge($s['status']) ?>
                                        </td>
                                        <td class="text-end">
                                            <form action="<?= url("admin/shifts/{$s['id']}/delete") ?>" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this shift schedule?');">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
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
