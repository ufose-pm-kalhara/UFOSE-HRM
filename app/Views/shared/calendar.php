<!-- FullCalendar 6 CSS & JS -->
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>

<!-- Header Title & Quick Actions -->
<div class="d-flex justify-content-between align-items-center mb-4 fade-in flex-wrap gap-3">
    <div>
        <h2 class="h4 mb-1 fw-bold text-primary">Master Roster & Event Schedule</h2>
        <p class="text-secondary mb-0 fs-sm">Interactive team calendar — filter categories, click dates to schedule, or click events for details.</p>
    </div>
    <?php if (in_array(auth()['role'] ?? '', ['admin', 'hr'])): ?>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-success btn-sm px-3 py-2 fw-semibold d-flex align-items-center gap-1.5 shadow-sm" data-bs-toggle="modal" data-bs-target="#createShiftModal">
                <i class="bi bi-calendar-plus"></i>
                <span>Schedule Shift</span>
            </button>
            <button type="button" class="btn btn-primary btn-sm px-3 py-2 fw-semibold d-flex align-items-center gap-1.5 shadow-sm" data-bs-toggle="modal" data-bs-target="#createTaskModal">
                <i class="bi bi-plus-circle"></i>
                <span>Add Task</span>
            </button>
        </div>
    <?php endif; ?>
</div>

<!-- Calendar Main Card -->
<div class="row fade-in">
    <div class="col-12 mb-4">
        <div class="audit-logs-card">
            <!-- Header Filter Bar -->
            <div class="audit-card-header d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="header-icon-box">
                        <i class="bi bi-calendar3"></i>
                    </div>
                    <h5 class="header-title">Team Schedule Overview</h5>
                </div>

                <!-- Interactive Filter Category Pills -->
                <div class="d-flex gap-1.5 align-items-center flex-wrap" id="calendarFilters">
                    <button type="button" class="btn btn-sm filter-pill active" data-filter="all">All Events</button>
                    <button type="button" class="btn btn-sm filter-pill filter-shift" data-filter="shift"><i class="bi bi-clock-history me-1"></i> Shifts</button>
                    <button type="button" class="btn btn-sm filter-pill filter-task" data-filter="task"><i class="bi bi-check2-square me-1"></i> Tasks</button>
                    <button type="button" class="btn btn-sm filter-pill filter-meeting" data-filter="meeting"><i class="bi bi-camera-video me-1"></i> Meetings</button>
                    <button type="button" class="btn btn-sm filter-pill filter-leave" data-filter="leave"><i class="bi bi-airplane me-1"></i> Leaves</button>
                    <button type="button" class="btn btn-sm filter-pill filter-holiday" data-filter="holiday"><i class="bi bi-tree me-1"></i> Holidays</button>
                </div>
            </div>

            <!-- Calendar Container -->
            <div class="audit-card-body p-4">
                <div id="calendar" style="min-height: 680px;"></div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Event Details -->
<div class="modal fade" id="eventDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-bottom border-secondary-subtle">
                <h5 class="modal-title fw-bold text-primary d-flex align-items-center gap-2" id="eventModalTitle">
                    <i class="bi bi-info-circle text-accent" id="eventModalIcon"></i>
                    <span>Event Details</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="badge px-3 py-1.5 rounded-pill fs-xs" id="eventModalBadge">Category</span>
                    <span class="text-secondary fs-xs" id="eventModalTime">Time</span>
                </div>
                <div class="mb-3">
                    <label class="text-muted fs-xs d-block text-uppercase fw-bold mb-1">Details / Subject</label>
                    <h6 class="text-primary fw-bold mb-0" id="eventModalSubject">—</h6>
                </div>
                <div id="eventModalExtra" class="mb-2"></div>
            </div>
            <div class="modal-footer border-top border-secondary-subtle" id="eventModalFooter">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <a href="#" id="eventModalActionBtn" class="btn btn-success d-none">Open Link</a>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Create Shift -->
<div class="modal fade" id="createShiftModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom border-secondary-subtle">
                <h5 class="modal-title fw-bold text-primary"><i class="bi bi-calendar-plus text-success me-2"></i>Schedule Shift</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= url('admin/shifts/create') ?>" method="POST">
                <div class="modal-body p-4">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="shift_user_id" class="form-label fs-xs fw-bold text-uppercase text-secondary">Employee</label>
                        <select name="user_id" id="shift_user_id" class="form-select bg-input border-color text-primary" required>
                            <option value="">Select Employee</option>
                            <?php foreach ($employees ?? [] as $emp): ?>
                                <option value="<?= $emp['id'] ?>"><?= e($emp['name']) ?> (<?= e($emp['position'] ?: 'Staff') ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="shift_type_id" class="form-label fs-xs fw-bold text-uppercase text-secondary">Shift Type</label>
                        <select name="shift_type_id" id="shift_type_id" class="form-select bg-input border-color text-primary" required>
                            <option value="">Select Shift Type</option>
                            <?php foreach ($shiftTypes ?? [] as $st): ?>
                                <option value="<?= $st['id'] ?>">
                                    <?= e($st['name']) ?> (<?= date('H:i', strtotime($st['start_time'])) ?> - <?= date('H:i', strtotime($st['end_time'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="modal_scheduled_date" class="form-label fs-xs fw-bold text-uppercase text-secondary">Scheduled Date</label>
                        <input type="date" class="form-control bg-input border-color text-primary" id="modal_scheduled_date" name="scheduled_date" required min="<?= date('Y-m-d') ?>">
                    </div>
                </div>
                <div class="modal-footer border-top border-secondary-subtle">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4"><i class="bi bi-check-circle me-1"></i> Assign Shift</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Create Task -->
<div class="modal fade" id="createTaskModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom border-secondary-subtle">
                <h5 class="modal-title fw-bold text-primary"><i class="bi bi-kanban text-primary me-2"></i>Add Quick Task</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= url('admin/tasks/create') ?>" method="POST">
                <div class="modal-body p-4">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="task_title" class="form-label fs-xs fw-bold text-uppercase text-secondary">Task Title</label>
                        <input type="text" class="form-control bg-input border-color text-primary" id="task_title" name="title" placeholder="e.g. Inspect server logs" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="task_assigned_to_user_id" class="form-label fs-xs fw-bold text-uppercase text-secondary">Assignee</label>
                            <select name="assigned_to_user_id" id="task_assigned_to_user_id" class="form-select bg-input border-color text-primary">
                                <option value="">Select Assignee</option>
                                <?php foreach ($employees ?? [] as $emp): ?>
                                    <option value="<?= $emp['id'] ?>"><?= e($emp['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="task_priority" class="form-label fs-xs fw-bold text-uppercase text-secondary">Priority</label>
                            <select name="priority" id="task_priority" class="form-select bg-input border-color text-primary" required>
                                <option value="medium">Medium</option>
                                <option value="low">Low</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="modal_task_due_date" class="form-label fs-xs fw-bold text-uppercase text-secondary">Due Date</label>
                        <input type="date" class="form-control bg-input border-color text-primary" id="modal_task_due_date" name="due_date" required min="<?= date('Y-m-d') ?>">
                    </div>

                    <div class="mb-2">
                        <label for="task_desc" class="form-label fs-xs fw-bold text-uppercase text-secondary">Description</label>
                        <textarea class="form-control bg-input border-color text-primary" id="task_desc" name="description" rows="2" placeholder="Optional details..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top border-secondary-subtle">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-plus-lg me-1"></i> Create Task</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    /* Filter Pills */
    .filter-pill {
        border-radius: 20px;
        padding: 5px 14px;
        font-size: 0.78rem;
        font-weight: 600;
        border: 1px solid var(--border-color);
        background: var(--bg-input);
        color: var(--text-secondary);
        transition: all 0.2s ease;
    }
    .filter-pill:hover, .filter-pill.active {
        background: var(--accent-primary);
        color: #000000 !important;
        border-color: var(--accent-primary);
        font-weight: 700;
        box-shadow: 0 0 10px rgba(0, 238, 0, 0.3);
    }

    /* FullCalendar Custom Theme Overrides */
    .fc {
        --fc-border-color: var(--border-color);
        --fc-daygrid-event-dot-width: 8px;
        --fc-button-bg-color: var(--bg-input);
        --fc-button-border-color: var(--border-color);
        --fc-button-hover-bg-color: var(--bg-card-hover);
        --fc-button-hover-border-color: var(--accent-primary);
        --fc-button-active-bg-color: var(--accent-primary);
        --fc-button-active-border-color: var(--accent-primary);
        --fc-button-active-text-color: #000000;
    }
    .fc .fc-toolbar-title {
        color: var(--text-primary);
        font-size: 1.25rem;
        font-weight: 800;
        letter-spacing: -0.5px;
    }
    .fc .fc-col-header-cell-cushion, 
    .fc .fc-daygrid-day-number {
        color: var(--text-secondary);
        font-weight: 700;
        text-decoration: none;
    }
    .fc-day-today {
        background-color: rgba(0, 238, 0, 0.08) !important;
        border: 1px solid rgba(0, 238, 0, 0.3) !important;
    }
    .fc-event {
        border-radius: 6px;
        padding: 3px 6px;
        font-size: 0.8rem;
        font-weight: 600;
        border: none !important;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        cursor: pointer;
    }
    .fc-event:hover {
        transform: translateY(-1px) scale(1.01);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.4);
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const calendarEl = document.getElementById('calendar');
        let currentFilter = 'all';

        if (calendarEl) {
            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                events: '<?= url("api/calendar/events") ?>',
                eventClassNames: function(arg) {
                    const category = arg.event.extendedProps.category || '';
                    if (currentFilter !== 'all' && category !== currentFilter) {
                        return ['d-none']; // hide filtered out events
                    }
                    return [];
                },
                eventContent: function(arg) {
                    const props = arg.event.extendedProps || {};
                    const iconClass = props.icon || 'bi-calendar-event';
                    
                    let customHtml = `<div class="d-flex align-items-center gap-1 text-truncate">
                        <i class="bi ${iconClass}"></i>
                        <span>${arg.event.title}</span>
                    </div>`;
                    return { html: customHtml };
                },
                dateClick: function(info) {
                    const dateStr = info.dateStr;
                    document.getElementById('modal_scheduled_date').value = dateStr;
                    document.getElementById('modal_task_due_date').value = dateStr;
                    
                    const shiftModalElement = document.getElementById('createShiftModal');
                    if (shiftModalElement) {
                        const shiftModal = new bootstrap.Modal(shiftModalElement);
                        shiftModal.show();
                    }
                },
                eventClick: function(info) {
                    info.jsEvent.preventDefault();
                    
                    const event = info.event;
                    const props = event.extendedProps || {};
                    
                    document.getElementById('eventModalTitle').querySelector('span').textContent = props.typeLabel || 'Calendar Event';
                    
                    const iconElem = document.getElementById('eventModalIcon');
                    iconElem.className = `bi ${props.icon || 'bi-info-circle'} text-accent`;
                    
                    const badgeElem = document.getElementById('eventModalBadge');
                    badgeElem.textContent = (props.category || 'event').toUpperCase();
                    badgeElem.style.backgroundColor = event.backgroundColor || 'var(--accent-primary)';
                    badgeElem.style.color = event.textColor || '#ffffff';
                    
                    document.getElementById('eventModalTime').textContent = props.timeLabel || (event.allDay ? 'All Day' : event.start?.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}));
                    document.getElementById('eventModalSubject').textContent = event.title;
                    
                    let extraHtml = '';
                    if (props.description) {
                        extraHtml += `<p class="text-secondary fs-sm mb-0 mt-2">${props.description}</p>`;
                    }
                    if (props.employeeName) {
                        extraHtml += `<div class="fs-xs text-muted mt-2">Assigned Staff: <b>${props.employeeName}</b></div>`;
                    }
                    document.getElementById('eventModalExtra').innerHTML = extraHtml;
                    
                    const actionBtn = document.getElementById('eventModalActionBtn');
                    if (event.url) {
                        actionBtn.href = event.url;
                        actionBtn.classList.remove('d-none');
                        actionBtn.textContent = props.category === 'meeting' ? 'Join Meeting' : 'View Details';
                    } else {
                        actionBtn.classList.add('d-none');
                    }
                    
                    const detailsModal = new bootstrap.Modal(document.getElementById('eventDetailsModal'));
                    detailsModal.show();
                }
            });

            calendar.render();

            // Filter Pills click handler
            document.querySelectorAll('#calendarFilters .filter-pill').forEach(button => {
                button.addEventListener('click', function() {
                    document.querySelectorAll('#calendarFilters .filter-pill').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    currentFilter = this.getAttribute('data-filter');
                    calendar.rerenderEvents();
                });
            });
        }
    });
</script>
