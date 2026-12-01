<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <h2 class="h4 mb-0 fw-bold">Employee Management</h2>
    <a href="<?= url('hr/employees/invite') ?>" class="btn btn-success d-flex align-items-center gap-2">
        <i class="bi bi-person-plus-fill"></i>
        <span>Invite Employee</span>
    </a>
</div>

<div class="card mb-4 fade-in" style="background: var(--bg-card); border: 1px solid var(--border-color);">
    <div class="card-body">
        <form method="GET" action="<?= url('hr/employees') ?>" class="row g-3">
            <div class="col-md-4">
                <label for="status" class="form-label fs-xs text-muted">Filter Status</label>
                <select name="status" id="status" class="form-select bg-input border-color text-primary" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="active" <?= ($statusFilter ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="suspended" <?= ($statusFilter ?? '') === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                    <option value="pending_invite" <?= ($statusFilter ?? '') === 'pending_invite' ? 'selected' : '' ?>>Pending Invite</option>
                </select>
            </div>
            <div class="col-md-8 d-flex align-items-end justify-content-md-end">
                <?php if ($statusFilter): ?>
                    <a href="<?= url('hr/employees') ?>" class="btn btn-outline-secondary btn-sm">Clear Filter</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card fade-in" style="background: var(--bg-card); border: 1px solid var(--border-color);">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead>
                    <tr class="text-secondary border-color" style="border-bottom: 2px solid var(--border-color);">
                        <th class="ps-4">Employee</th>
                        <th>Email</th>
                        <th>Position</th>
                        <th>Employment</th>
                        <th>Status</th>
                        <th>Groups / Teams</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($usersData['data'])): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">No employees found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($usersData['data'] as $emp): ?>
                            <tr class="border-color">
                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                        <img src="<?= avatar($emp['avatar_path'] ?? null) ?>" alt="Avatar" class="avatar-sm rounded-circle me-3" style="width:40px; height:40px; object-fit:cover;">
                                        <div>
                                            <div class="fw-bold text-primary"><?= e($emp['name']) ?></div>
                                            <div class="text-muted fs-xs"><?= e($emp['phone'] ?: 'No phone number') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?= e($emp['email']) ?></td>
                                <td><span class="badge bg-secondary"><?= e($emp['position'] ?: 'Employee') ?></span></td>
                                <td>
                                    <?php $etype = $emp['employment_type'] ?? 'permanent'; ?>
                                    <span class="badge <?= $etype === 'temporary' ? 'bg-warning text-dark' : 'bg-info text-dark' ?>">
                                        <?= ucfirst($etype) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($emp['status'] === 'active'): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php elseif ($emp['status'] === 'suspended'): ?>
                                        <span class="badge bg-danger">Suspended</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Pending Invite</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="fs-sm"><?= e($emp['group_names'] ?: 'None') ?></span>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-flex gap-2 justify-content-end">
                                        <?php
                                            $empPayload = [
                                                'id' => (int) $emp['id'],
                                                'name' => $emp['name'] ?? '',
                                                'email' => $emp['email'] ?? '',
                                                'phone' => $emp['phone'] ?? '',
                                                'position' => $emp['position'] ?? '',
                                                'address' => $emp['address'] ?? '',
                                                'hire_date' => $emp['hire_date'] ?? '',
                                                'employment_type' => $emp['employment_type'] ?? 'permanent',
                                                'avatar' => avatar($emp['avatar_path'] ?? null),
                                                'group_ids' => $userGroupMap[(int) $emp['id']] ?? [],
                                            ];
                                        ?>
                                        <button type="button"
                                                class="btn btn-sm btn-ghost"
                                                title="Edit Employee"
                                                onclick='openEditEmployeeModal(<?= json_encode($empPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                            <i class="bi bi-pencil-fill text-accent"></i>
                                        </button>

                                        <?php if ($emp['status'] === 'active'): ?>
                                            <form action="<?= url("hr/employees/{$emp['id']}/suspend") ?>" method="POST" class="d-inline" onsubmit="return confirm('Suspend employee account?')">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-ghost" title="Suspend">
                                                    <i class="bi bi-slash-circle-fill text-warning"></i>
                                                </button>
                                            </form>
                                        <?php elseif ($emp['status'] === 'suspended'): ?>
                                            <form action="<?= url("hr/employees/{$emp['id']}/activate") ?>" method="POST" class="d-inline" onsubmit="return confirm('Activate employee account?')">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-ghost" title="Activate">
                                                    <i class="bi bi-check-circle-fill text-success"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <form action="<?= url("hr/employees/{$emp['id']}/delete") ?>" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this employee? This action is irreversible.')">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-ghost" title="Delete">
                                                <i class="bi bi-trash3-fill text-danger"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($usersData['total_pages'] > 1): ?>
    <div class="d-flex justify-content-center mt-4">
        <nav>
            <ul class="pagination">
                <li class="page-item <?= !$usersData['has_prev'] ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= url('hr/employees') ?>?page=<?= $usersData['current_page'] - 1 ?><?= $statusFilter ? '&status=' . urlencode($statusFilter) : '' ?>">Previous</a>
                </li>
                <?php for ($i = 1; $i <= $usersData['total_pages']; $i++): ?>
                    <li class="page-item <?= $usersData['current_page'] === $i ? 'active' : '' ?>">
                        <a class="page-link" href="<?= url('hr/employees') ?>?page=<?= $i ?><?= $statusFilter ? '&status=' . urlencode($statusFilter) : '' ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= !$usersData['has_next'] ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= url('hr/employees') ?>?page=<?= $usersData['current_page'] + 1 ?><?= $statusFilter ? '&status=' . urlencode($statusFilter) : '' ?>">Next</a>
                </li>
            </ul>
        </nav>
    </div>
<?php endif; ?>

<!-- Modern Frosted Edit Employee Popup Modal -->
<div class="modal fade" id="editEmployeeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form id="editEmployeeForm" action="" method="POST" class="modal-content border-0 shadow-lg" style="border-radius: 22px; overflow: hidden;">
            <?= csrf_field() ?>

            <div class="modal-header border-0 px-4 py-3 text-white" style="background: linear-gradient(135deg, #064e3b 0%, #059669 55%, #10b981 100%);">
                <div class="d-flex align-items-center gap-3">
                    <img id="editEmpAvatar" src="<?= asset('img/default-avatar.svg') ?>" alt="Employee Avatar" class="rounded-circle border border-2 border-white shadow-sm" style="width: 46px; height: 46px; object-fit: cover;">
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="editEmpModalHeading">Edit Employee Profile</h5>
                        <small id="editEmpSubEmail" class="opacity-75"></small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body px-4 py-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="editEmpName" class="form-label fs-xs fw-bold text-uppercase text-secondary">Full Name *</label>
                        <input type="text" class="form-control" id="editEmpName" name="name" required>
                    </div>
                    <div class="col-md-6">
                        <label for="editEmpEmail" class="form-label fs-xs fw-bold text-uppercase text-secondary">Email Address</label>
                        <input type="email" class="form-control bg-light text-muted" id="editEmpEmail" readonly>
                    </div>

                    <div class="col-md-6">
                        <label for="editEmpPhone" class="form-label fs-xs fw-bold text-uppercase text-secondary">Phone Number</label>
                        <input type="text" class="form-control" id="editEmpPhone" name="phone" placeholder="+94 ...">
                    </div>
                    <div class="col-md-6">
                        <label for="editEmpPosition" class="form-label fs-xs fw-bold text-uppercase text-secondary">Position / Job Title *</label>
                        <input type="text" class="form-control" id="editEmpPosition" name="position" required>
                    </div>

                    <div class="col-md-6">
                        <label for="editEmpHireDate" class="form-label fs-xs fw-bold text-uppercase text-secondary">Hire Date</label>
                        <input type="date" class="form-control" id="editEmpHireDate" name="hire_date">
                    </div>
                    <div class="col-md-6">
                        <label for="editEmpType" class="form-label fs-xs fw-bold text-uppercase text-secondary">Employment Type</label>
                        <select name="employment_type" id="editEmpType" class="form-select">
                            <option value="permanent">Permanent Employee</option>
                            <option value="temporary">Temporary Employee</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label for="editEmpAddress" class="form-label fs-xs fw-bold text-uppercase text-secondary">Home Address</label>
                        <textarea class="form-control" id="editEmpAddress" name="address" rows="2" placeholder="Street, City"></textarea>
                    </div>

                    <div class="col-12">
                        <label class="form-label fs-xs fw-bold text-uppercase text-secondary d-block">Group / Team Assignments</label>
                        <div class="row g-2">
                            <?php if (empty($allGroups)): ?>
                                <div class="col-12"><span class="text-muted fs-sm">No groups created yet.</span></div>
                            <?php else: ?>
                                <?php foreach ($allGroups as $group): ?>
                                    <div class="col-md-4">
                                        <label class="d-flex align-items-center gap-2 p-2 px-3 rounded-3 border bg-light-subtle cursor-pointer" style="cursor: pointer;">
                                            <input class="form-check-input mt-0 edit-emp-group-chk" type="checkbox" name="groups[]" value="<?= (int) $group['id'] ?>">
                                            <span class="fw-semibold small text-dark text-truncate"><?= e($group['name']) ?></span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer border-0 px-4 pb-4 pt-2 bg-light bg-opacity-50 justify-content-between">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold shadow-sm">
                    <i class="bi bi-check2-circle me-1"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const HR_EMP_EDIT_BASE = <?= json_encode(rtrim(url('hr/employees'), '/')) ?>;

function openEditEmployeeModal(emp) {
    const form = document.getElementById('editEmployeeForm');
    form.action = `${HR_EMP_EDIT_BASE}/${emp.id}/edit`;

    document.getElementById('editEmpAvatar').src = emp.avatar || <?= json_encode(asset('img/default-avatar.svg')) ?>;
    document.getElementById('editEmpModalHeading').textContent = emp.name || 'Edit Employee Profile';
    document.getElementById('editEmpSubEmail').textContent = emp.email || '';
    document.getElementById('editEmpName').value = emp.name || '';
    document.getElementById('editEmpEmail').value = emp.email || '';
    document.getElementById('editEmpPhone').value = emp.phone || '';
    document.getElementById('editEmpPosition').value = emp.position || '';
    document.getElementById('editEmpHireDate').value = emp.hire_date || '';
    document.getElementById('editEmpType').value = (emp.employment_type === 'temporary') ? 'temporary' : 'permanent';
    document.getElementById('editEmpAddress').value = emp.address || '';

    const assigned = (emp.group_ids || []).map(Number);
    document.querySelectorAll('.edit-emp-group-chk').forEach(chk => {
        chk.checked = assigned.includes(Number(chk.value));
    });

    bootstrap.Modal.getOrCreateInstance(document.getElementById('editEmployeeModal')).show();
}

document.addEventListener('DOMContentLoaded', () => {
    const modalEl = document.getElementById('editEmployeeModal');
    if (modalEl && modalEl.parentElement !== document.body) {
        document.body.appendChild(modalEl);
    }
});
</script>
