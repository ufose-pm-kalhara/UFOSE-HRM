<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 fade-in">
    <div>
        <h2 class="h4 mb-0 fw-bold text-dark-title">Notifications Inbox</h2>
        <small class="text-muted">Stay updated on leaves, approvals, meetings &amp; schedules</small>
    </div>
    <?php
    $hasUnread = false;
    foreach ($notifications as $n) {
        if (!$n['is_read']) { $hasUnread = true; break; }
    }
    if ($hasUnread):
    ?>
        <form action="<?= url('shared/notifications/mark-all-read') ?>" method="POST">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-success rounded-pill px-3 btn-sm fw-semibold shadow-sm">
                <i class="bi bi-check2-all me-1"></i> Mark All as Read
            </button>
        </form>
    <?php endif; ?>
</div>

<div class="hr-glass-card p-3 p-md-4 fade-in">
    <?php if (empty($notifications)): ?>
        <div class="p-5 text-center text-muted">
            <i class="bi bi-bell-slash fs-1 d-block mb-3 text-secondary"></i>
            <span>Your notification inbox is empty.</span>
        </div>
    <?php else: ?>
        <div class="d-flex flex-column gap-2">
            <?php foreach ($notifications as $notif):
                $t = strtolower((string) ($notif['type'] ?? ''));
                if (str_contains($t, 'reject') || str_contains($t, 'cancel')) {
                    $tone = 'tone-danger'; $icon = 'bi-calendar-x-fill'; $appLbl = 'Leave Alert';
                } elseif (str_contains($t, 'partial')) {
                    $tone = 'tone-warning'; $icon = 'bi-exclamation-triangle-fill'; $appLbl = 'Leave Update';
                } elseif (str_contains($t, 'approved') || str_contains($t, 'allocated')) {
                    $tone = 'tone-success'; $icon = 'bi-calendar-check-fill'; $appLbl = 'Leave Approved';
                } elseif (str_contains($t, 'leave')) {
                    $tone = 'tone-info'; $icon = 'bi-calendar-plus-fill'; $appLbl = 'Leave Request';
                } elseif (str_contains($t, 'meeting')) {
                    $tone = 'tone-info'; $icon = 'bi-camera-video-fill'; $appLbl = 'Meeting';
                } elseif (str_contains($t, 'calendar') || str_contains($t, 'shift') || str_contains($t, 'task')) {
                    $tone = 'tone-purple'; $icon = 'bi-alarm-fill'; $appLbl = 'Schedule';
                } else {
                    $tone = 'tone-success'; $icon = 'bi-megaphone-fill'; $appLbl = 'UFOSE HRM';
                }
            ?>
                <div class="mobile-notif-card <?= !$notif['is_read'] ? 'is-unread' : '' ?>" style="<?= $notif['link'] ? 'cursor:pointer;' : '' ?>"
                     <?php if ($notif['link']): ?>onclick="if(!event.target.closest('button')) window.location.href='<?= e($notif['link']) ?>';"<?php endif; ?>>
                    <div class="mobile-notif-icon <?= $tone ?>">
                        <i class="bi <?= $icon ?>"></i>
                    </div>
                    <div class="mobile-notif-body">
                        <div class="mobile-notif-top">
                            <span class="mobile-notif-app"><?= e($appLbl) ?></span>
                            <span class="mobile-notif-time">
                                <?php if (!$notif['is_read']): ?><span class="mobile-notif-dot"></span><?php endif; ?>
                                <?= timeAgo($notif['created_at']) ?>
                            </span>
                        </div>
                        <div class="mobile-notif-title"><?= e($notif['title']) ?></div>
                        <div class="mobile-notif-msg"><?= e($notif['message']) ?></div>
                    </div>
                    <?php if (!$notif['is_read']): ?>
                        <button type="button" class="mobile-notif-read-btn" title="Mark as read" onclick="markAsRead(<?= (int) $notif['id'] ?>, this)">
                            <i class="bi bi-check2"></i>
                        </button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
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
            const card = buttonEl.closest('.mobile-notif-card');
            if (card) {
                card.classList.remove('is-unread');
                card.querySelector('.mobile-notif-dot')?.remove();
            }
            buttonEl.remove();
        }
        fetchUnreadNotifications();
    });
}
</script>
