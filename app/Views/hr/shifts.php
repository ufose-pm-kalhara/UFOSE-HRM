<div class="row fade-in">
    <!-- Schedule Form -->
    <div class="col-md-4 mb-4">
        <div class="card" style="background: var(--bg-card); border: 1px solid var(--border-color);">
            <div class="card-header border-color">
                <h3 class="card-title h5 mb-0 text-accent">Assign Shift / Roster</h3>
            </div>
            <div class="card-body">
                <form action="<?= url('hr/shifts/create') ?>" method="POST">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="user_id" class="form-label text-primary">Employee</label>
                        <select name="user_id" id="user_id" class="form-select bg-input border-color text-primary" required>
                            <option value="">Select Employee</option>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?= $emp['id'] ?>"><?= e($emp['name']) ?> (<?= e($emp['position'] ?: 'Employee') ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="shift_type_id" class="form-label text-primary">Shift Type</label>
                        <select name="shift_type_id" id="shift_type_id" class="form-select bg-input border-color text-primary" required>
                            <option value="">Select Shift Type</option>
                            <?php foreach ($shiftTypes as $st): ?>
                                <option value="<?= $st['id'] ?>">
                                    <?= e($st['name']) ?> (<?= date('H:i', strtotime($st['start_time'])) ?> - <?= date('H:i', strtotime($st['end_time'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="scheduled_date" class="form-label text-primary">Scheduled Date</label>
                        <input type="date" class="form-control bg-input border-color text-primary" id="scheduled_date" name="scheduled_date" required min="<?= date('Y-m-d') ?>">
                    </div>

                    <button type="submit" class="btn btn-success w-100 mt-2">Schedule Shift</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Assigned Roster -->
    <div class="col-md-8 mb-4">
        <div class="card" style="background: var(--bg-card); border: 1px solid var(--border-color);">
            <div class="card-header border-color d-flex justify-content-between align-items-center">
                <h3 class="card-title h5 mb-0 text-accent">Active Roster List</h3>
                <a href="<?= url('hr/shifts?export=csv') ?>" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-download me-1"></i> Export CSV
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <thead>
                            <tr class="text-secondary border-color">
                                <th class="ps-4">Employee</th>
                                <th>Roster Date</th>
                                <th>Shift Schedule</th>
                                <th class="pe-4">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($shifts)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-muted">No scheduled rosters found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($shifts as $s): ?>
                                    <tr class="border-color">
                                        <td class="ps-4 fw-bold text-primary"><?= e($s['employee_name']) ?></td>
                                        <td class="fw-semibold text-secondary"><?= formatDate($s['scheduled_date']) ?></td>
                                        <td>
                                            <div class="fw-bold"><?= e($s['shift_name']) ?></div>
                                            <div class="text-muted fs-xs"><?= date('h:i A', strtotime($s['start_time'])) ?> - <?= date('h:i A', strtotime($s['end_time'])) ?></div>
                                        </td>
                                        <td class="pe-4">
                                            <?php if ($s['status'] === 'scheduled'): ?>
                                                <span class="badge bg-primary">Scheduled</span>
                                            <?php elseif ($s['status'] === 'completed'): ?>
                                                <span class="badge bg-success">Completed</span>
                                            <?php elseif ($s['status'] === 'missed'): ?>
                                                <span class="badge bg-danger">Missed</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary"><?= e(ucfirst($s['status'])) ?></span>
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
</div>
