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

// Toggle light/dark theme
function toggleTheme() {
    const html = document.documentElement;
    const currentTheme = html.getAttribute('data-theme') || 'dark';
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    
    html.setAttribute('data-theme', newTheme);
    localStorage.setItem('theme', newTheme);
    
    updateThemeIcon(newTheme);
}

function updateThemeIcon(theme) {
    const icon = document.getElementById('themeIcon');
    if (icon) {
        if (theme === 'light') {
            icon.className = 'bi bi-sun';
        } else {
            icon.className = 'bi bi-moon-stars-fill';
        }
    }
}

// Load saved theme on boot
document.addEventListener('DOMContentLoaded', () => {
    const savedTheme = localStorage.getItem('theme') || 'dark';
    document.documentElement.setAttribute('data-theme', savedTheme);
    updateThemeIcon(savedTheme);
    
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
    // Poll every 30 seconds
    notifPollInterval = setInterval(fetchUnreadNotifications, 30000);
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

function fetchRecentNotifications() {
    if (!window.csrfToken) return;

    fetch(url('api/notifications/recent'))
        .then(response => response.ok ? response.json() : Promise.reject())
        .then(data => {
            const container = document.getElementById('notifList');
            if (!container) return;

            if (data.notifications && data.notifications.length > 0) {
                container.innerHTML = '';
                data.notifications.forEach(n => {
                    const item = document.createElement('div');
                    item.className = 'dropdown-item p-3 border-bottom border-color d-flex justify-content-between align-items-center ' + (!n.is_read ? 'bg-success-subtle' : '');
                    if (!n.is_read) {
                        item.style.background = 'rgba(0, 238, 0, 0.02)';
                    }
                    item.style.whiteSpace = 'normal';
                    item.style.borderBottom = '1px solid var(--border-color)';
                    
                    const textContainer = document.createElement('div');
                    textContainer.className = 'flex-grow-1 pe-2';
                    
                    const title = document.createElement('div');
                    title.className = 'fw-bold fs-xs text-primary';
                    title.textContent = n.title;

                    const msg = document.createElement('div');
                    msg.className = 'text-secondary fs-xxs mt-1';
                    msg.textContent = n.message;

                    textContainer.appendChild(title);
                    textContainer.appendChild(msg);
                    item.appendChild(textContainer);
                    
                    // Mark as read eye button
                    if (!n.is_read) {
                        const btn = document.createElement('button');
                        btn.className = 'btn btn-sm btn-outline-secondary rounded-circle px-2 py-1';
                        btn.innerHTML = '<i class="bi bi-eye"></i>';
                        btn.title = 'Mark as read';
                        btn.onclick = (e) => {
                            e.stopPropagation();
                            fetch(url('shared/notifications/' + n.id + '/read'), {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': window.csrfToken
                                }
                            }).then(() => fetchUnreadNotifications());
                        };
                        item.appendChild(btn);
                    }
                    
                    if (n.link) {
                        item.style.cursor = 'pointer';
                        item.onclick = (e) => {
                            if (e.target.closest('button')) return;
                            window.location.href = n.link;
                        };
                    }
                    container.appendChild(item);
                });
            } else {
                container.innerHTML = '<div class="text-center py-3 text-muted fs-sm">No new notifications</div>';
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
