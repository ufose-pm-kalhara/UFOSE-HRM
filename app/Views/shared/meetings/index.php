<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <h2 class="h4 mb-0 fw-bold text-primary">Video Meetings</h2>
    <a href="<?= url('shared/meetings/create') ?>" class="btn btn-success d-flex align-items-center gap-2">
        <i class="bi bi-camera-video-fill"></i>
        <span>Schedule Meeting</span>
    </a>
</div>

<div class="card fade-in" style="background: var(--bg-card); border: 1px solid var(--border-color);">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead>
                    <tr class="text-secondary border-color" style="border-bottom: 2px solid var(--border-color);">
                        <th class="ps-4">Meeting Title</th>
                        <th>Host</th>
                        <th>Schedule</th>
                        <th>My RSVP</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($meetings)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">No scheduled meetings.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($meetings as $meet): ?>
                            <tr class="border-color">
                                <td class="ps-4">
                                    <div class="fw-bold text-primary"><?= e($meet['title']) ?></div>
                                    <div class="text-muted fs-xs"><?= e($meet['description'] ?: 'No description provided.') ?></div>
                                </td>
                                <td><?= e($meet['scheduler_name']) ?></td>
                                <td class="text-secondary fw-medium">
                                    <?= formatDateTime($meet['start_datetime']) ?>
                                </td>
                                <td>
                                    <?php if ($meet['rsvp_status'] === 'accepted'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Accepted</span>
                                    <?php elseif ($meet['rsvp_status'] === 'declined'): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Declined</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Pending RSVP</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($meet['status'] === 'live'): ?>
                                        <span class="badge bg-success animate-pulse"><i class="bi bi-broadcast me-1"></i> Live</span>
                                    <?php elseif ($meet['status'] === 'cancelled'): ?>
                                        <span class="badge bg-danger">Cancelled</span>
                                    <?php elseif ($meet['status'] === 'ended'): ?>
                                        <span class="badge bg-secondary">Ended</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary">Scheduled</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-flex justify-content-end gap-2">
                                        <?php if ($meet['status'] !== 'cancelled' && $meet['status'] !== 'ended'): ?>
                                            <a href="<?= url("shared/meetings/{$meet['id']}/join") ?>" class="btn btn-sm btn-success px-3">
                                                <i class="bi bi-box-arrow-in-right me-1"></i> Join Room
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if ($meet['scheduled_by'] === auth()['id'] && $meet['status'] !== 'cancelled'): ?>
                                            <form action="<?= url("shared/meetings/{$meet['id']}/cancel") ?>" method="POST" onsubmit="return confirm('Cancel this meeting?')">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    Cancel
                                                </button>
                                            </form>
                                        <?php endif; ?>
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
