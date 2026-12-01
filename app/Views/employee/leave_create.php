<div class="row justify-content-center fade-in">
    <div class="col-lg-7">
        <div class="card" style="background: var(--bg-card); border: 1px solid var(--border-color);">
            <div class="card-header border-color">
                <h3 class="card-title h5 mb-0 text-accent">Apply for Leave</h3>
            </div>
            <div class="card-body">
                <form action="<?= url('employee/leave/create') ?>" method="POST" id="leaveApplyForm">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="leave_type" class="form-label text-primary fw-semibold">Leave Category</label>
                        <select name="leave_type" id="leave_type" class="form-select bg-input border-color text-primary" required>
                            <option value="">Select Category</option>
                            <option value="medical" <?= in_array(old('leave_type'), ['medical', 'sick'], true) ? 'selected' : '' ?>>Medical Leave</option>
                            <option value="casual" <?= old('leave_type') === 'casual' ? 'selected' : '' ?>>Casual Leave</option>
                            <option value="annual" <?= old('leave_type') === 'annual' ? 'selected' : '' ?>>Annual Leave</option>
                            <option value="unpaid" <?= old('leave_type') === 'unpaid' ? 'selected' : '' ?>>Unpaid Leave</option>
                        </select>
                        <?php if (isset($errors['leave_type'])): ?>
                            <div class="text-danger fs-sm mt-1"><?= e($errors['leave_type']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Multi-Date Selector -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label text-primary fw-semibold mb-0">Select Leave Dates *</label>
                            <span id="selectedDateCounter" class="badge bg-success-subtle text-success rounded-pill px-3 py-1">0 Date(s) Selected</span>
                        </div>

                        <div class="p-3 rounded-3 border bg-light-subtle mb-2">
                            <!-- Interactive Mini Calendar Grid -->
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <button type="button" class="btn btn-sm btn-light rounded-pill px-2" onclick="shiftMiniCalMonth(-1)">
                                    <i class="bi bi-chevron-left"></i>
                                </button>
                                <span id="miniCalTitle" class="fw-bold text-dark small"></span>
                                <button type="button" class="btn btn-sm btn-light rounded-pill px-2" onclick="shiftMiniCalMonth(1)">
                                    <i class="bi bi-chevron-right"></i>
                                </button>
                            </div>
                            <div id="miniCalGrid" style="display:grid; grid-template-columns: repeat(7, 1fr); gap: 5px;"></div>

                            <hr class="my-2">
                            <div class="row g-2 align-items-end">
                                <div class="col-5">
                                    <label class="form-label fs-xxs text-muted mb-1">Or Add Range From</label>
                                    <input type="date" id="rangeQuickFrom" class="form-control form-control-sm" min="<?= date('Y-m-d') ?>">
                                </div>
                                <div class="col-5">
                                    <label class="form-label fs-xxs text-muted mb-1">To</label>
                                    <input type="date" id="rangeQuickTo" class="form-control form-control-sm" min="<?= date('Y-m-d') ?>">
                                </div>
                                <div class="col-2">
                                    <button type="button" class="btn btn-sm btn-outline-success w-100" onclick="addQuickDateRange()">Add</button>
                                </div>
                            </div>
                        </div>

                        <!-- Selected Date Chips -->
                        <div id="selectedDateChips" class="d-flex flex-wrap gap-2"></div>
                        <div id="selectedDatesHiddenContainer"></div>

                        <?php if (isset($errors['selected_dates'])): ?>
                            <div class="text-danger fs-sm mt-1"><?= e($errors['selected_dates']) ?></div>
                        <?php endif; ?>
                        <?php if (isset($errors['start_date'])): ?>
                            <div class="text-danger fs-sm mt-1"><?= e($errors['start_date']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="reason" class="form-label text-primary fw-semibold">Reason / Remarks</label>
                        <textarea class="form-control bg-input border-color text-primary" id="reason" name="reason" rows="3" placeholder="Brief explanation of your leave request..." required><?= old('reason') ?></textarea>
                        <?php if (isset($errors['reason'])): ?>
                            <div class="text-danger fs-sm mt-1"><?= e($errors['reason']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a href="<?= url('employee/leave') ?>" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-success px-4 fw-semibold">Submit Leave Request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const todayIso = <?= json_encode(date('Y-m-d')) ?>;
    const selectedSet = new Set();
    let viewDate = new Date(todayIso + 'T00:00:00');
    viewDate.setDate(1);

    function pad(n) { return String(n).padStart(2, '0'); }
    function toIso(d) { return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`; }

    function renderSelectedChips() {
        const sorted = Array.from(selectedSet).sort();
        const counter = document.getElementById('selectedDateCounter');
        const chipsEl = document.getElementById('selectedDateChips');
        const hiddenEl = document.getElementById('selectedDatesHiddenContainer');

        counter.textContent = `${sorted.length} Date(s) Selected`;

        if (!sorted.length) {
            chipsEl.innerHTML = '<span class="text-muted fs-xs">Tap any calendar dates above to select the exact days you want to apply.</span>';
            hiddenEl.innerHTML = '';
            return;
        }

        chipsEl.innerHTML = sorted.map(iso => {
            const label = new Date(iso + 'T00:00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            return `<span class="badge bg-success text-white rounded-pill px-3 py-2 d-inline-flex align-items-center gap-2">
                <span>${label}</span>
                <button type="button" class="btn-close btn-close-white" style="font-size:9px;" onclick="toggleLeaveDate('${iso}')"></button>
            </span>`;
        }).join('');

        hiddenEl.innerHTML = sorted.map(iso => `<input type="hidden" name="selected_dates[]" value="${iso}">`).join('');
    }

    function renderMiniCalendar() {
        const year = viewDate.getFullYear();
        const month = viewDate.getMonth();
        document.getElementById('miniCalTitle').textContent = viewDate.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });

        const grid = document.getElementById('miniCalGrid');
        const heads = ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'];
        let html = heads.map(h => `<div class="text-center fs-xxs fw-bold text-muted py-1">${h}</div>`).join('');

        const firstDay = new Date(year, month, 1);
        const startOffset = (firstDay.getDay() + 6) % 7; // Mon=0
        const daysInMonth = new Date(year, month + 1, 0).getDate();

        for (let i = 0; i < startOffset; i++) {
            html += '<div></div>';
        }

        for (let day = 1; day <= daysInMonth; day++) {
            const iso = `${year}-${pad(month + 1)}-${pad(day)}`;
            const isPast = iso < todayIso;
            const isSel = selectedSet.has(iso);
            const cls = isSel ? 'btn-success text-white fw-bold' : (isPast ? 'btn-light text-muted opacity-50' : 'btn-outline-secondary bg-white text-dark');
            html += `<button type="button" class="btn btn-sm ${cls} rounded-3 py-1 px-0" ${isPast ? 'disabled' : ''} onclick="toggleLeaveDate('${iso}')">${day}</button>`;
        }

        grid.innerHTML = html;
    }

    window.toggleLeaveDate = function(iso) {
        if (iso < todayIso) return;
        if (selectedSet.has(iso)) selectedSet.delete(iso);
        else selectedSet.add(iso);
        renderMiniCalendar();
        renderSelectedChips();
    };

    window.shiftMiniCalMonth = function(delta) {
        viewDate.setMonth(viewDate.getMonth() + delta);
        renderMiniCalendar();
    };

    window.addQuickDateRange = function() {
        const f = document.getElementById('rangeQuickFrom').value;
        const t = document.getElementById('rangeQuickTo').value;
        if (!f || !t || f > t) return;
        let cur = new Date(f + 'T00:00:00');
        const end = new Date(t + 'T00:00:00');
        let guard = 0;
        while (cur <= end && guard < 60) {
            guard++;
            const iso = toIso(cur);
            if (iso >= todayIso) selectedSet.add(iso);
            cur.setDate(cur.getDate() + 1);
        }
        renderMiniCalendar();
        renderSelectedChips();
    };

    document.getElementById('leaveApplyForm')?.addEventListener('submit', function(e) {
        if (selectedSet.size === 0) {
            e.preventDefault();
            alert('Please select at least one leave date on the calendar.');
        }
    });

    renderMiniCalendar();
    renderSelectedChips();
})();
</script>
