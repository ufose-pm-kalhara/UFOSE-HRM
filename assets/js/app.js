/**
 * Global application JavaScript
 */

// Toggle mobile sidebar
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (sidebar && overlay) {
        sidebar.classList.toggle('show');
        overlay.classList.toggle('show');
    }
}

// Light theme enforced globally (dark mode removed)
function toggleTheme() {
    document.documentElement.setAttribute('data-theme', 'light');
    try { localStorage.removeItem('theme'); } catch (e) {}
}

// Enforce light theme and boot global helpers
document.addEventListener('DOMContentLoaded', () => {
    document.documentElement.setAttribute('data-theme', 'light');
    try { localStorage.removeItem('theme'); } catch (e) {}

    // Client-side quick filter on pages without a custom table search handler
    const globalSearch = document.getElementById('hrGlobalSearchInput');
    if (globalSearch && !document.getElementById('hrRecentEmployeesTable')) {
        globalSearch.addEventListener('input', function() {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('.content-area table tbody tr').forEach(function(row) {
                if (row.querySelector('[colspan]')) return;
                row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        });
    }
    
    // Move Bootstrap modals directly under <body> so transformed/animated containers never trap them behind .modal-backdrop
    document.querySelectorAll('.modal').forEach((modalEl) => {
        if (modalEl.parentElement !== document.body) {
            document.body.appendChild(modalEl);
        }
    });
    document.addEventListener('show.bs.modal', (e) => {
        const modalEl = e.target;
        if (modalEl && modalEl.classList && modalEl.classList.contains('modal') && modalEl.parentElement !== document.body) {
            document.body.appendChild(modalEl);
        }
    });

    // Inject CSRF tokens into AJAX requests if setup
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    if (csrfMeta) {
        window.csrfToken = csrfMeta.getAttribute('content');
    }
    
    // Start notification polling
    startNotificationPolling();
});

// Notifications
let notifPollInterval = null;
let lastUnreadCount = -1;

function startNotificationPolling() {
    fetchUnreadNotifications();
    pollCalendarReminders();
    // Poll every 30 seconds
    notifPollInterval = setInterval(() => {
        fetchUnreadNotifications();
        pollCalendarReminders();
    }, 30000);
}

function pollCalendarReminders() {
    if (!window.csrfToken) return;
    fetch(url('api/calendar/reminders/poll'))
        .then(r => r.ok ? r.json() : Promise.reject())
        .then(data => {
            if (Array.isArray(data.push_alerts) && data.push_alerts.length > 0) {
                data.push_alerts.forEach(alert => {
                    if ('Notification' in window && Notification.permission === 'granted') {
                        try {
                            const n = new Notification(alert.title, { body: alert.body });
                            if (alert.link) n.onclick = () => { window.focus(); window.location.href = alert.link; };
                        } catch (e) {}
                    }
                    if (typeof window.showCalendarToast === 'function') {
                        window.showCalendarToast(alert.title + ' — ' + alert.body, 'info');
                    }
                });
                fetchUnreadNotifications();
            }
        })
        .catch(() => {});
}

function fetchUnreadNotifications() {
    if (!window.csrfToken) return;
    
    fetch(url('api/notifications/unread-count'))
        .then(response => response.ok ? response.json() : Promise.reject())
        .then(data => {
            const badge = document.getElementById('notifCount');
            if (badge) {
                if (data.count > 0) {
                    badge.textContent = data.count;
                    badge.style.display = 'flex';
                } else {
                    badge.style.display = 'none';
                }
            }
            if (lastUnreadCount !== data.count) {
                lastUnreadCount = data.count;
                fetchRecentNotifications();
            }
        })
        .catch(() => {});
}

function notifVisualMeta(type) {
    const t = String(type || '').toLowerCase();
    if (t.includes('reject') || t.includes('cancel')) {
        return { tone: 'tone-danger', icon: 'bi-calendar-x-fill', label: 'Leave Alert' };
    }
    if (t.includes('partial')) {
        return { tone: 'tone-warning', icon: 'bi-exclamation-triangle-fill', label: 'Leave Update' };
    }
    if (t.includes('approved') || t.includes('allocated')) {
        return { tone: 'tone-success', icon: 'bi-calendar-check-fill', label: 'Leave Approved' };
    }
    if (t.includes('leave')) {
        return { tone: 'tone-info', icon: 'bi-calendar-plus-fill', label: 'Leave Request' };
    }
    if (t.includes('meeting')) {
        return { tone: 'tone-info', icon: 'bi-camera-video-fill', label: 'Meeting' };
    }
    if (t.includes('calendar') || t.includes('shift') || t.includes('task')) {
        return { tone: 'tone-purple', icon: 'bi-alarm-fill', label: 'Schedule' };
    }
    return { tone: 'tone-success', icon: 'bi-bell-fill', label: 'UFOSE HRM' };
}

function formatNotifTimeAgo(isoStr) {
    if (!isoStr) return 'Now';
    const ts = new Date(String(isoStr).replace(' ', 'T')).getTime();
    if (isNaN(ts)) return 'Now';
    const diff = Math.max(0, Math.floor((Date.now() - ts) / 1000));
    if (diff < 60) return 'Just now';
    if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
    if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
    return Math.floor(diff / 86400) + 'd ago';
}

function showMobilePushBanner(n) {
    let stack = document.getElementById('mobileNotifStack');
    if (!stack) {
        stack = document.createElement('div');
        stack.id = 'mobileNotifStack';
        stack.className = 'mobile-push-stack';
        document.body.appendChild(stack);
    }

    const meta = notifVisualMeta(n.type);
    const card = document.createElement('div');
    card.className = 'mobile-push-banner';

    const iconBox = document.createElement('div');
    iconBox.className = 'mobile-notif-icon ' + meta.tone;
    iconBox.innerHTML = `<i class="bi ${meta.icon}"></i>`;

    const body = document.createElement('div');
    body.className = 'mobile-notif-body';

    const top = document.createElement('div');
    top.className = 'mobile-notif-top';
    top.innerHTML = `<span class="mobile-notif-app">${meta.label}</span><span class="mobile-notif-time"><span class="mobile-notif-dot"></span>Now</span>`;

    const titleEl = document.createElement('div');
    titleEl.className = 'mobile-notif-title';
    titleEl.textContent = n.title || 'New Notification';

    const msgEl = document.createElement('div');
    msgEl.className = 'mobile-notif-msg';
    msgEl.textContent = n.message || '';

    body.appendChild(top);
    body.appendChild(titleEl);
    body.appendChild(msgEl);

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'btn-close btn-sm ms-1';
    closeBtn.onclick = (e) => { e.stopPropagation(); card.remove(); };

    card.appendChild(iconBox);
    card.appendChild(body);
    card.appendChild(closeBtn);

    if (n.link) {
        card.onclick = () => { window.location.href = n.link; };
    }

    stack.appendChild(card);
    if (window.UfoseThemeSound) {
        window.UfoseThemeSound.play('notification');
    }
    setTimeout(() => { card.style.opacity = '0'; card.style.transition = 'opacity 0.25s'; setTimeout(() => card.remove(), 260); }, 6500);
}

function fetchRecentNotifications() {
    if (!window.csrfToken) return;

    fetch(url('api/notifications/recent'))
        .then(response => response.ok ? response.json() : Promise.reject())
        .then(data => {
            const container = document.getElementById('notifList');
            const notifs = Array.isArray(data.notifications) ? data.notifications : [];

            // Pop mobile-app push banner for newly arrived unread notifications once per session
            let seenIds = [];
            try { seenIds = JSON.parse(sessionStorage.getItem('ufose_seen_notif_ids') || '[]'); } catch (e) {}
            const seenSet = new Set(seenIds.map(Number));
            const isFirstBoot = sessionStorage.getItem('ufose_notif_booted') !== '1';

            notifs.forEach(n => {
                const nid = Number(n.id);
                if (!n.is_read && !seenSet.has(nid)) {
                    if (!isFirstBoot) {
                        showMobilePushBanner(n);
                    }
                    seenSet.add(nid);
                }
            });
            try {
                sessionStorage.setItem('ufose_seen_notif_ids', JSON.stringify(Array.from(seenSet).slice(-50)));
                sessionStorage.setItem('ufose_notif_booted', '1');
            } catch (e) {}

            if (!container) return;

            if (notifs.length > 0) {
                container.innerHTML = '';
                notifs.forEach(n => {
                    const meta = notifVisualMeta(n.type);
                    const card = document.createElement('div');
                    card.className = 'mobile-notif-card ' + (!n.is_read ? 'is-unread' : '');

                    const iconBox = document.createElement('div');
                    iconBox.className = 'mobile-notif-icon ' + meta.tone;
                    iconBox.innerHTML = `<i class="bi ${meta.icon}"></i>`;

                    const body = document.createElement('div');
                    body.className = 'mobile-notif-body';

                    const top = document.createElement('div');
                    top.className = 'mobile-notif-top';
                    top.innerHTML = `<span class="mobile-notif-app">${meta.label}</span><span class="mobile-notif-time">${!n.is_read ? '<span class="mobile-notif-dot"></span>' : ''}${formatNotifTimeAgo(n.created_at)}</span>`;

                    const titleEl = document.createElement('div');
                    titleEl.className = 'mobile-notif-title';
                    titleEl.textContent = n.title;

                    const msgEl = document.createElement('div');
                    msgEl.className = 'mobile-notif-msg';
                    msgEl.textContent = n.message;

                    body.appendChild(top);
                    body.appendChild(titleEl);
                    body.appendChild(msgEl);

                    card.appendChild(iconBox);
                    card.appendChild(body);

                    if (!n.is_read) {
                        const btn = document.createElement('button');
                        btn.className = 'mobile-notif-read-btn';
                        btn.innerHTML = '<i class="bi bi-check2"></i>';
                        btn.title = 'Mark as read';
                        btn.onclick = (e) => {
                            e.stopPropagation();
                            fetch(url('shared/notifications/' + n.id + '/read'), {
                                method: 'POST',
                                headers: { 'X-CSRF-TOKEN': window.csrfToken }
                            }).then(() => fetchUnreadNotifications());
                        };
                        card.appendChild(btn);
                    }

                    if (n.link) {
                        card.style.cursor = 'pointer';
                        card.onclick = (e) => {
                            if (e.target.closest('button')) return;
                            window.location.href = n.link;
                        };
                    }

                    container.appendChild(card);
                });
            } else {
                container.innerHTML = '<div class="text-center py-4 text-muted fs-sm">No notifications yet</div>';
            }
        })
        .catch(() => {});
}


// Helper to resolve absolute URLs
function url(path) {
    const metaUrl = document.querySelector('meta[name="app-url"]');
    const base = metaUrl ? metaUrl.getAttribute('content') : window.location.origin;
    return base.replace(/\/$/, '') + '/' + path.replace(/^\//, '');
}
