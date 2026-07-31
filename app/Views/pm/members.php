<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Group Members Management</h2>
        <p class="text-secondary mb-0 fs-sm">Manage members for your assigned group(s) as Project Manager</p>
    </div>
    <button class="btn btn-success d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addMemberModal">
        <i class="bi bi-person-plus-fill"></i>
        <span>Add Member to Group</span>
    </button>
</div>

<!-- Members Table Card -->
<div class="audit-logs-card fade-in">
    <div class="audit-card-header d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <div class="header-icon-box">
                <i class="bi bi-people-fill"></i>
            </div>
            <h5 class="header-title">Managed Team Members</h5>
        </div>
        <span class="badge bg-secondary"><?= count($members) ?> Total Members</span>
    </div>
    <div class="audit-card-body">
        <div class="table-responsive">
            <table class="table custom-audit-table align-middle">
                <thead>
                    <tr>
                        <th>MEMBER</th>
                        <th>POSITION</th>
                        <th>GROUP</th>
                        <th>JOINED AT</th>
                        <th class="text-end">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($members)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">No members assigned to your groups yet. Click "Add Member to Group" to include team members.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($members as $m): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="<?= avatar($m['avatar_path'] ?? null) ?>" alt="" class="avatar-sm rounded-circle me-3" style="width:36px; height:36px; object-fit:cover;">
                                        <div>
                                            <div class="col-user fw-bold"><?= e($m['name']) ?></div>
                                            <div class="fs-xs text-muted"><?= e($m['email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-secondary me-1"><?= e($m['position'] ?: 'Employee') ?></span>
                                    <button class="btn btn-xs btn-link p-0 text-accent" data-bs-toggle="modal" data-bs-target="#editPositionModal<?= $m['id'] ?>" title="Assign/Change Position">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                </td>
                                <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1.5 rounded-pill fw-bold"><?= e($m['group_name']) ?></span></td>
                                <td class="col-timestamp"><?= date('M d, Y', strtotime($m['joined_at'])) ?></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-success me-1" data-bs-toggle="modal" data-bs-target="#editPositionModal<?= $m['id'] ?>"><i class="bi bi-person-badge me-1"></i> Edit Position</button>
                                    <form action="<?= url("project-manager/members/{$m['id']}/remove/{$m['group_id']}") ?>" method="POST" class="d-inline" onsubmit="return confirm('Remove this employee from group?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Remove from Group"><i class="bi bi-person-x me-1"></i> Remove</button>
                                    </form>

                                    <!-- Modal: Edit Position -->
                                    <div class="modal fade text-start" id="editPositionModal<?= $m['id'] ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 shadow">
                                                <div class="modal-header border-bottom border-light-subtle">
                                                    <h5 class="modal-title fw-bold text-dark-title"><i class="bi bi-person-badge text-success me-2"></i>Assign Team Position / Role</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <form action="<?= url("project-manager/members/{$m['id']}/update-position") ?>" method="POST">
                                                    <div class="modal-body p-4">
                                                        <?= csrf_field() ?>
                                                        <div class="mb-3">
                                                            <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Team Member</label>
                                                            <input type="text" class="form-control" value="<?= e($m['name']) ?>" disabled>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label for="pos_<?= $m['id'] ?>" class="form-label fs-xs fw-bold text-uppercase text-secondary">Developer / Team Position</label>
                                                            <input type="text" class="form-control" id="pos_<?= $m['id'] ?>" name="position" value="<?= e($m['position'] ?: 'Developer') ?>" required placeholder="e.g. Lead Backend Developer, Frontend Engineer, UI/UX Designer, QA Tester...">
                                                            <div class="form-text fs-xs text-muted">Assign needed role in your development team (e.g. Senior Full-Stack Developer, DevOps Engineer, QA Analyst).</div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer border-top border-light-subtle">
                                                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-success px-4"><i class="bi bi-check-circle me-1"></i> Save Position</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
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

<!-- Modal: Add Member to Group -->
<div class="modal fade" id="addMemberModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom border-light-subtle">
                <h5 class="modal-title fw-bold text-dark-title"><i class="bi bi-person-plus text-success me-2"></i>Add Member to Group</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= url('project-manager/members/add') ?>" method="POST">
                <div class="modal-body p-4">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="group_id" class="form-label fs-xs fw-bold text-uppercase text-secondary">Target Group</label>
                        <select name="group_id" id="group_id" class="form-select" required>
                            <?php foreach ($managedGroups as $g): ?>
                                <option value="<?= $g['id'] ?>"><?= e($g['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="user_id" class="form-label fs-xs fw-bold text-uppercase text-secondary">Select Employee</label>
                        <select name="user_id" id="user_id" class="form-select" required>
                            <option value="">Select Employee</option>
                            <?php foreach ($allEmployees as $emp): ?>
                                <option value="<?= $emp['id'] ?>"><?= e($emp['name']) ?> (<?= e($emp['position'] ?: 'Employee') ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top border-light-subtle">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4"><i class="bi bi-check-circle me-1"></i> Add Member</button>
                </div>
            </form>
        </div>
    </div>
</div>
