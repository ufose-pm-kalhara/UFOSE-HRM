<div class="row justify-content-center fade-in">
    <!-- Work Tracker Widget -->
    <div class="col-md-7 mb-4">
        <div class="card text-center shadow-sm" style="background: var(--bg-card); border: 1px solid var(--border-color); padding: 30px 20px;">
            <div class="card-body">
                <h4 class="text-secondary fs-xs fw-bold tracking-wider mb-2">CURRENT SERVER TIME</h4>
                <div class="text-accent fw-bold mb-4" id="realTimeClock" style="font-size: 3rem; font-family: monospace;">
                    <?= date('H:i:s') ?>
                </div>

                <?php if ($scheduledShift): ?>
                    <div class="mb-4 bg-input p-3 border-color rounded" style="border: 1px solid var(--border-color);">
                        <h5 class="fs-xs text-muted mb-1">TODAY'S SCHEDULED ROSTER</h5>
                        <div class="fw-bold text-primary"><?= e($scheduledShift['shift_name']) ?></div>
                        <div class="text-secondary fs-sm">
                            <?= date('h:i A', strtotime($scheduledShift['start_time'])) ?> to <?= date('h:i A', strtotime($scheduledShift['end_time'])) ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="mb-4 bg-input p-3 border-color rounded" style="border: 1px solid var(--border-color);">
                        <div class="text-muted fs-sm"><i class="bi bi-info-circle me-1"></i>No roster scheduled for you today.</div>
                    </div>
                <?php endif; ?>

                <!-- Status & Active Shift Display -->
                <?php if ($attendance && $attendance['status'] !== 'clocked_out'): ?>
                    <div class="p-3 mb-4 rounded border" style="background: rgba(16, 185, 129, 0.05); border-color: rgba(16, 185, 129, 0.2) !important;">
                        <div class="d-flex align-items-center justify-content-around flex-wrap gap-2">
                            <div>
                                <span class="text-muted fs-xs d-block">STARTED AT</span>
                                <span class="fw-bold text-success fs-5"><?= date('h:i A', strtotime($attendance['clock_in_at'])) ?></span>
                            </div>
                            <div>
                                <span class="text-muted fs-xs d-block">CURRENT STATUS</span>
                                <?php if ($attendance['status'] === 'clocked_in'): ?>
                                    <span class="badge bg-success px-3 py-2 fs-xs"><i class="bi bi-person-workspace me-1"></i> Working</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark px-3 py-2 fs-xs"><i class="bi bi-cup-hot-fill me-1"></i> On Break</span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <span class="text-muted fs-xs d-block">TOTAL BREAK</span>
                                <span class="fw-bold text-primary fs-5"><?= e($attendance['break_minutes'] ?: 0) ?> mins</span>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- 3 Action Controls: Start, Break, End -->
                <div class="work-tracker-controls">
                    <?php if (!$attendance || $attendance['status'] === 'clocked_out'): ?>
                        <!-- Work Notes Input before Starting -->
                        <form action="<?= url('employee/shift/clock-in') ?>" method="POST">
                            <?= csrf_field() ?>
                            <div class="mb-3 text-start">
                                <label for="notes" class="form-label fs-xs text-muted">Work Notes (Optional)</label>
                                <input type="text" name="notes" id="notes" class="form-control bg-input border-color text-primary" placeholder="e.g. Starting morning tasks / Project work">
                            </div>

                            <div class="row g-2">
                                <div class="col-4">
                                    <button type="submit" class="btn btn-success btn-lg w-100 py-3 d-flex flex-column align-items-center justify-content-center gap-1">
                                        <i class="bi bi-play-circle-fill fs-3"></i>
                                        <span class="fw-bold fs-sm">START</span>
                                    </button>
                                </div>
                                <div class="col-4">
                                    <button type="button" class="btn btn-outline-secondary btn-lg w-100 py-3 d-flex flex-column align-items-center justify-content-center gap-1 opacity-50" disabled title="Start work first">
                                        <i class="bi bi-cup-hot fs-3"></i>
                                        <span class="fw-bold fs-sm">BREAK</span>
                                    </button>
                                </div>
                                <div class="col-4">
                                    <button type="button" class="btn btn-outline-secondary btn-lg w-100 py-3 d-flex flex-column align-items-center justify-content-center gap-1 opacity-50" disabled title="Start work first">
                                        <i class="bi bi-stop-circle fs-3"></i>
                                        <span class="fw-bold fs-sm">END</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    <?php else: ?>
                        <!-- Active Work Controls -->
                        <div class="row g-2">
                            <!-- START Button (Disabled since already started) -->
                            <div class="col-4">
                                <button type="button" class="btn btn-outline-success btn-lg w-100 py-3 d-flex flex-column align-items-center justify-content-center gap-1 opacity-75" disabled>
                                    <i class="bi bi-check-circle-fill fs-3"></i>
                                    <span class="fw-bold fs-sm">STARTED</span>
                                </button>
                            </div>

                            <!-- BREAK Button -->
                            <div class="col-4">
                                <?php if ($attendance['status'] === 'clocked_in'): ?>
                                    <form action="<?= url('employee/shift/break-start') ?>" method="POST" class="h-100">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-warning btn-lg w-100 py-3 d-flex flex-column align-items-center justify-content-center gap-1 text-dark">
                                            <i class="bi bi-cup-hot-fill fs-3"></i>
                                            <span class="fw-bold fs-sm">START BREAK</span>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form action="<?= url('employee/shift/break-end') ?>" method="POST" class="h-100">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-primary btn-lg w-100 py-3 d-flex flex-column align-items-center justify-content-center gap-1">
                                            <i class="bi bi-play-fill fs-3"></i>
                                            <span class="fw-bold fs-sm">END BREAK</span>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>

                            <!-- END Button -->
                            <div class="col-4">
                                <form action="<?= url('employee/shift/clock-out') ?>" method="POST" class="h-100" onsubmit="return confirm('End your current shift work?')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-danger btn-lg w-100 py-3 d-flex flex-column align-items-center justify-content-center gap-1">
                                        <i class="bi bi-stop-circle-fill fs-3"></i>
                                        <span class="fw-bold fs-sm">END</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Live update clock
    setInterval(() => {
        const clock = document.getElementById('realTimeClock');
        if (clock) {
            const now = new Date();
            clock.innerText = now.toTimeString().split(' ')[0];
        }
    }, 1000);
</script>
