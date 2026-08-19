<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <h2 class="h4 mb-0 fw-bold">My Groups & Teams</h2>
</div>

<div class="row fade-in">
    <?php if (empty($groups)): ?>
        <div class="col-12">
            <div class="card p-5 text-center" style="background: var(--bg-card); border: 1px solid var(--border-color);">
                <p class="text-muted mb-0">You are not currently assigned to any group or team.</p>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($groups as $group): ?>
            <div class="col-12 mb-4">
                <div class="card" style="background: var(--bg-card); border: 1px solid var(--border-color);">
                    <div class="card-header border-color p-3">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <h4 class="h5 mb-1 text-accent fw-bold"><?= e($group['name']) ?></h4>
                                <p class="text-secondary fs-xs mb-0"><?= e($group['description'] ?: 'No description provided.') ?></p>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <a href="<?= url("groups/{$group['id']}/messages") ?>" class="btn btn-sm btn-outline-primary d-flex align-items-center gap-1">
                                    <i class="bi bi-chat-left-dots-fill"></i> Discussions
                                </a>
                                <span class="badge bg-success"><?= count($groupMembers[$group['id']] ?? []) ?> Team Members</span>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table mb-0 align-middle">
                                <thead>
                                    <tr class="text-secondary border-color fs-xs">
                                        <th class="ps-4">Team Member</th>
                                        <th>Role / Position</th>
                                        <th>Email Address</th>
                                        <th class="pe-4">Joined Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($groupMembers[$group['id']])): ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-4 text-muted">No other members in this group.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($groupMembers[$group['id']] as $member): ?>
                                            <tr class="border-color">
                                                <td class="ps-4">
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?= avatar($member['avatar_path'] ?? null) ?>" alt="" class="avatar-sm rounded-circle me-3" style="width:36px; height:36px; object-fit:cover;">
                                                        <span class="fw-bold text-primary"><?= e($member['name']) ?></span>
                                                    </div>
                                                </td>
                                                <td><span class="badge bg-secondary"><?= e($member['position'] ?: 'Employee') ?></span></td>
                                                <td><?= e($member['email']) ?></td>
                                                <td class="text-muted pe-4 fs-sm"><?= formatDate($member['joined_at']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
