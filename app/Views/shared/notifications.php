<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <h2 class="h4 mb-0 fw-bold text-primary">Notifications Inbox</h2>
    <?php 
    $hasUnread = false;
    foreach ($notifications as $n) {
        if (!$n['is_read']) { $hasUnread = true; break; }
    }
    if ($hasUnread): 
    ?>
        <form action="<?= url('shared/notifications/mark-all-read') ?>" method="POST">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-success btn-sm">
                <i class="bi bi-check-all me-1"></i> Mark All as Read
            </button>
        </form>
    <?php endif; ?>
</div>

<div class="card fade-in" style="background: var(--bg-card); border: 1px solid var(--border-color);">
    <div class="card-body p-0">
        <?php if (empty($notifications)): ?>
            <div class="p-5 text-center text-muted">
                <i class="bi bi-bell-slash fs-1 d-block mb-3 text-secondary"></i>
                <span>Your notification inbox is empty.</span>
            </div>
        <?php else: ?>
            <div class="list-group list-group-flush">
                <?php foreach ($notifications as $notif): ?>
                    <div class="list-group-item bg-transparent border-color p-3 d-flex justify-content-between align-items-start gap-3 <?= !$notif['is_read'] ? 'bg-success-subtle' : '' ?>" style="<?= !$notif['is_read'] ? 'background: rgba(0, 238, 0, 0.02) !important;' : '' ?>">
                        <div class="d-flex gap-3 align-items-start">
                            <div class="mt-1">
                                <?php if ($notif['type'] === 'meeting_invite'): ?>
                                    <i class="bi bi-camera-video-fill text-primary fs-5"></i>
                                <?php elseif ($notif['type'] === 'leave_approved'): ?>
                                    <i class="bi bi-calendar-check-fill text-success fs-5"></i>
                                <?php elseif ($notif['type'] === 'leave_rejected'): ?>
                                    <i class="bi bi-calendar-x-fill text-danger fs-5"></i>
                                <?php else: ?>
                                    <i class="bi bi-megaphone-fill text-accent fs-5"></i>
                                <?php endif; ?>
                            </div>
                            <div>
                                <h4 class="h6 mb-1 text-primary fw-bold">
                                    <?php if ($notif['link']): ?>
                                        <a href="<?= e($notif['link']) ?>" onclick="markAsRead(<?= $notif['id'] ?>)" class="text-primary hover:text-accent"><?= e($notif['title']) ?></a>
                                    <?php else: ?>
                                        <?= e($notif['title']) ?>
                                    <?php endif; ?>
                                </h4>
                                <p class="text-secondary fs-sm mb-1"><?= e($notif['message']) ?></p>
                                <span class="text-muted fs-xxs"><?= timeAgo($notif['created_at']) ?></span>
                            </div>
                        </div>
                        
                        <?php if (!$notif['is_read']): ?>
                            <button class="btn btn-xs btn-ghost text-accent" onclick="markAsRead(<?= $notif['id'] ?>, this)">
                                Mark read
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function markAsRead(id, buttonEl = null) {
        fetch("<?= url('shared/notifications/') ?>" + id + "/read", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        }).then(() => {
            if (buttonEl) {
                buttonEl.style.display = 'none';
                buttonEl.closest('.list-group-item').style.background = 'transparent';
            }
            fetchUnreadNotifications();
        });
    }
</script>
