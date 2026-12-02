<?php
$serverTs = $nowTs ?? time();
$attStatus = $attendance['status'] ?? null;
$isWorking = ($attStatus === 'clocked_in');
$isOnBreak = ($attStatus === 'on_break');
$isActive  = $isWorking || $isOnBreak;

$initWorkSec  = (int) ($workedSeconds ?? ($attendance ? calculateWorkedSeconds($attendance, $serverTs) : 0));
$initBreakSec = (int) ($breakSeconds ?? ($attendance ? calculateBreakSeconds($attendance, $serverTs) : 0));
?>

<div class="row justify-content-center fade-in">
    <!-- Work Tracker Widget -->
    <div class="col-md-8 col-lg-7 mb-4">
        <div class="hr-glass-card text-center p-4 p-md-5">
            <h4 class="text-secondary fs-xs fw-bold text-uppercase tracking-wider mb-1">Current Server Time (Asia/Colombo)</h4>
            <div class="fw-bold mb-3 text-success" id="realTimeClock" style="font-size: 2.35rem; font-family: monospace; letter-spacing: 0.04em;">
                <?= date('H:i:s', $serverTs) ?>
            </div>

            <!-- Real-Time Work Stopwatch -->
            <div class="p-4 mb-4 rounded-4 border" style="background: linear-gradient(135deg, rgba(16,185,129,0.09), rgba(14,165,233,0.08)); border-color: rgba(16,185,129,0.28) !important;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fs-xs fw-bold text-uppercase text-muted">
                        <i class="bi bi-stopwatch-fill text-success me-1"></i>
                        <?= $isWorking ? 'Work Time Running' : ($isOnBreak ? 'Work Time Paused (On Break)' : ($attStatus === 'clocked_out' ? 'Last Completed Work Time' : 'Work Stopwatch')) ?>
                    </span>
                    <?php if ($isWorking): ?>
                        <span class="badge bg-success rounded-pill px-3"><i class="bi bi-record-circle-fill me-1"></i>LIVE</span>
                    <?php elseif ($isOnBreak): ?>
                        <span class="badge bg-warning text-dark rounded-pill px-3"><i class="bi bi-pause-circle-fill me-1"></i>PAUSED</span>
                    <?php elseif ($attStatus === 'clocked_out'): ?>
                        <span class="badge bg-secondary rounded-pill px-3">COMPLETED</span>
                    <?php else: ?>
                        <span class="badge bg-light text-secondary border rounded-pill px-3">READY</span>
                    <?php endif; ?>
                </div>

                <div id="workStopwatch" class="fw-bold text-dark my-1" style="font-size: 3.1rem; font-family: monospace; letter-spacing: 0.05em;">
                    <?= formatDurationClock($isActive || $attStatus === 'clocked_out' ? $initWorkSec : 0) ?>
                </div>
                <div class="text-secondary fs-xs" id="workHumanLabel">
                    <?php if ($isActive || $attStatus === 'clocked_out'): ?>
                        Total worked: <strong><?= e(formatDurationHuman($initWorkSec, true)) ?></strong>
                    <?php else: ?>
                        Press <strong>START</strong> below to begin tracking your real-time work duration
                    <?php endif; ?>
                </div>

                <?php if ($isActive): ?>
                    <div class="row g-2 mt-3 pt-3 border-top text-center">
                        <div class="col-4">
                            <span class="text-muted fs-xxs d-block text-uppercase">Started At</span>
                            <span class="fw-bold text-success small"><?= date('h:i:s A', strtotime($attendance['clock_in_at'])) ?></span>
                        </div>
                        <div class="col-4">
                            <span class="text-muted fs-xxs d-block text-uppercase">Status</span>
                            <span class="fw-bold small <?= $isWorking ? 'text-success' : 'text-warning' ?>">
                                <?= $isWorking ? 'Working' : 'On Break' ?>
                            </span>
                        </div>
                        <div class="col-4">
                            <span class="text-muted fs-xxs d-block text-uppercase">Break Timer</span>
                            <span id="breakStopwatch" class="fw-bold text-primary small" style="font-family: monospace;">
                                <?= formatDurationClock($initBreakSec) ?>
                            </span>
                        </div>
                    </div>
                <?php elseif ($attendance && $attStatus === 'clocked_out'): ?>
                    <div class="row g-2 mt-3 pt-3 border-top text-center small">
                        <div class="col-4">
                            <span class="text-muted fs-xxs d-block text-uppercase">Started</span>
                            <span class="fw-semibold text-success"><?= date('h:i A', strtotime($attendance['clock_in_at'])) ?></span>
                        </div>
                        <div class="col-4">
                            <span class="text-muted fs-xxs d-block text-uppercase">Ended</span>
                            <span class="fw-semibold text-danger"><?= $attendance['clock_out_at'] ? date('h:i A', strtotime($attendance['clock_out_at'])) : '—' ?></span>
                        </div>
                        <div class="col-4">
                            <span class="text-muted fs-xxs d-block text-uppercase">Break</span>
                            <span class="fw-semibold text-primary"><?= e(formatDurationHuman($initBreakSec)) ?></span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($scheduledShift): ?>
                <div class="mb-4 p-3 rounded-3 border bg-white bg-opacity-75">
                    <h5 class="fs-xs text-muted mb-1 text-uppercase fw-bold">Today's Scheduled Roster</h5>
                    <div class="fw-bold text-primary"><?= e($scheduledShift['shift_name']) ?></div>
                    <div class="text-secondary fs-sm">
                        <?= date('h:i A', strtotime($scheduledShift['start_time'])) ?> to <?= date('h:i A', strtotime($scheduledShift['end_time'])) ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="mb-4 p-3 rounded-3 border bg-white bg-opacity-50">
                    <div class="text-muted fs-sm"><i class="bi bi-info-circle me-1"></i>No roster scheduled for you today.</div>
                </div>
            <?php endif; ?>

            <!-- 3 Action Controls: Start, Break, End -->
            <div class="work-tracker-controls">
                <?php if (!$isActive): ?>
                    <form action="<?= url('employee/shift/clock-in') ?>" method="POST">
                        <?= csrf_field() ?>
                        <div class="mb-3 text-start">
                            <label for="notes" class="form-label fs-xs fw-bold text-muted">Work Notes (Optional)</label>
                            <input type="text" name="notes" id="notes" class="form-control" placeholder="e.g. Starting morning tasks / Project work">
                        </div>

                        <div class="row g-2">
                            <div class="col-4">
                                <button type="submit" class="btn btn-success btn-lg w-100 py-3 d-flex flex-column align-items-center justify-content-center gap-1 rounded-4">
                                    <i class="bi bi-play-circle-fill fs-3"></i>
                                    <span class="fw-bold fs-sm">START</span>
                                </button>
                            </div>
                            <div class="col-4">
                                <button type="button" class="btn btn-outline-secondary btn-lg w-100 py-3 d-flex flex-column align-items-center justify-content-center gap-1 opacity-50 rounded-4" disabled title="Start work first">
                                    <i class="bi bi-cup-hot fs-3"></i>
                                    <span class="fw-bold fs-sm">BREAK</span>
                                </button>
                            </div>
                            <div class="col-4">
                                <button type="button" class="btn btn-outline-secondary btn-lg w-100 py-3 d-flex flex-column align-items-center justify-content-center gap-1 opacity-50 rounded-4" disabled title="Start work first">
                                    <i class="bi bi-stop-circle fs-3"></i>
                                    <span class="fw-bold fs-sm">END</span>
                                </button>
                            </div>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="row g-2">
                        <div class="col-4">
                            <button type="button" class="btn btn-outline-success btn-lg w-100 py-3 d-flex flex-column align-items-center justify-content-center gap-1 opacity-75 rounded-4" disabled>
                                <i class="bi bi-check-circle-fill fs-3"></i>
                                <span class="fw-bold fs-sm">STARTED</span>
                            </button>
                        </div>

                        <div class="col-4">
                            <?php if ($isWorking): ?>
                                <form action="<?= url('employee/shift/break-start') ?>" method="POST" class="h-100">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-warning btn-lg w-100 py-3 d-flex flex-column align-items-center justify-content-center gap-1 text-dark rounded-4">
                                        <i class="bi bi-cup-hot-fill fs-3"></i>
                                        <span class="fw-bold fs-sm">START BREAK</span>
                                    </button>
                                </form>
                            <?php else: ?>
                                <form action="<?= url('employee/shift/break-end') ?>" method="POST" class="h-100">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-primary btn-lg w-100 py-3 d-flex flex-column align-items-center justify-content-center gap-1 rounded-4">
                                        <i class="bi bi-play-fill fs-3"></i>
                                        <span class="fw-bold fs-sm">END BREAK</span>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <div class="col-4">
                            <form action="<?= url('employee/shift/clock-out') ?>" method="POST" class="h-100" onsubmit="return confirm('End your current shift work?')">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-danger btn-lg w-100 py-3 d-flex flex-column align-items-center justify-content-center gap-1 rounded-4">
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

<script>
(() => {
    const serverStartMs = <?= (int) $serverTs * 1000 ?>;
    const clientBootMs  = Date.now();
    const isWorking     = <?= $isWorking ? 'true' : 'false' ?>;
    const isOnBreak     = <?= $isOnBreak ? 'true' : 'false' ?>;
    const initWorkSec   = <?= (int) $initWorkSec ?>;
    const initBreakSec  = <?= (int) $initBreakSec ?>;
    <?php $clockInTsVal = ($isActive && !empty($attendance['clock_in_at'])) ? (int) strtotime((string) $attendance['clock_in_at']) : 0; ?>
    const clockInElapsedBase = <?= $clockInTsVal > 0 ? max(0, (int) $serverTs - $clockInTsVal) : 0 ?>;
    let autoClosedTriggered = false;

    function pad2(n) { return String(n).padStart(2, '0'); }

    function fmtClock(sec) {
        const s = Math.max(0, Math.floor(sec));
        return `${pad2(Math.floor(s / 3600))}:${pad2(Math.floor((s % 3600) / 60))}:${pad2(s % 60)}`;
    }

    function fmtHuman(sec) {
        const s = Math.max(0, Math.floor(sec));
        const h = Math.floor(s / 3600);
        const m = Math.floor((s % 3600) / 60);
        const rem = s % 60;
        if (h > 0) return `${h}h ${m}m ${rem}s`;
        if (m > 0) return `${m}m ${rem}s`;
        return `${rem}s`;
    }

    const colomboFmt = new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Colombo',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false
    });

    function tick() {
        const elapsedSinceLoad = Math.max(0, Math.floor((Date.now() - clientBootMs) / 1000));
        const serverNow = new Date(serverStartMs + elapsedSinceLoad * 1000);

        const clockEl = document.getElementById('realTimeClock');
        if (clockEl) {
            clockEl.textContent = colomboFmt.format(serverNow);
        }

        if (isWorking || isOnBreak) {
            if (!autoClosedTriggered && (clockInElapsedBase + elapsedSinceLoad) >= 86400) {
                autoClosedTriggered = true;
                window.location.reload();
                return;
            }
        }

        if (isWorking) {
            const curWork = initWorkSec + elapsedSinceLoad;
            const swEl = document.getElementById('workStopwatch');
            const humEl = document.getElementById('workHumanLabel');
            if (swEl) swEl.textContent = fmtClock(curWork);
            if (humEl) humEl.innerHTML = 'Total worked: <strong>' + fmtHuman(curWork) + '</strong>';
        } else if (isOnBreak) {
            const curBreak = initBreakSec + elapsedSinceLoad;
            const brEl = document.getElementById('breakStopwatch');
            if (brEl) brEl.textContent = fmtClock(curBreak);
        }
    }

    tick();
    setInterval(tick, 1000);
})();
</script>
