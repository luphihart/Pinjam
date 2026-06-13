// General UI Helper scripts for the Inventory and Borrowing System

document.addEventListener('DOMContentLoaded', () => {
    // 1. Sidebar toggles
    const toggleBtn = document.getElementById('sidebar-toggle-btn');
    const sidebar = document.querySelector('.sidebar');
    
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', () => {
            if (window.innerWidth <= 768) {
                sidebar.classList.toggle('open');
            } else {
                sidebar.classList.toggle('collapsed');
            }
        });
    }

    // Close mobile sidebar when clicking outside
    document.addEventListener('click', (e) => {
        if (window.innerWidth <= 768 && sidebar && sidebar.classList.contains('open')) {
            if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        }
    });

    // 2. Profile Dropdown toggles
    const profileBtn = document.getElementById('profile-btn');
    const profileDropdown = document.getElementById('profile-dropdown');

    if (profileBtn && profileDropdown) {
        profileBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            profileDropdown.style.display = profileDropdown.style.display === 'block' ? 'none' : 'block';
            // Close other dropdowns
            const notifDropdown = document.getElementById('notif-dropdown');
            if (notifDropdown) notifDropdown.style.display = 'none';
        });
    }

    // 3. Notification Dropdown toggles
    const notifBtn = document.getElementById('notif-bell-btn');
    const notifDropdown = document.getElementById('notif-dropdown');

    if (notifBtn && notifDropdown) {
        notifBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            notifDropdown.style.display = notifDropdown.style.display === 'block' ? 'none' : 'block';
            // Close other dropdowns
            if (profileDropdown) profileDropdown.style.display = 'none';
        });
    }

    // Close dropdowns on clicking outside
    document.addEventListener('click', () => {
        if (profileDropdown) profileDropdown.style.display = 'none';
        if (notifDropdown) notifDropdown.style.display = 'none';
    });

    // 4. Initial Notif Load & Setup periodic checking
    loadNotifications();
    setInterval(loadNotifications, 30000); // check notifications every 30 seconds
});

// Toast notification service
window.showToast = function(title, message, type = 'info') {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    
    let iconClass = 'fa-info-circle';
    if (type === 'success') iconClass = 'fa-check-circle';
    if (type === 'danger') iconClass = 'fa-exclamation-circle';
    if (type === 'warning') iconClass = 'fa-exclamation-triangle';

    toast.innerHTML = `
        <div class="toast-icon"><i class="fas ${iconClass}"></i></div>
        <div class="toast-content">
            <div class="toast-title">${title}</div>
            <div class="toast-message">${message}</div>
        </div>
        <button class="toast-close" onclick="this.parentElement.remove()">&times;</button>
    `;

    container.appendChild(toast);
    
    // Trigger animation
    setTimeout(() => toast.classList.add('show'), 10);

    // Auto dismiss after 4 seconds
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 4000);
};

// Modal helpers
window.openModal = function(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('open');
    }
};

window.closeModal = function(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('open');
    }
};

// Notification loading service via AJAX
function loadNotifications() {
    const badge = document.getElementById('notif-badge');
    const list = document.getElementById('notif-list-dropdown');

    if (!badge || !list) return;

    fetch(`${window.baseUrl || ''}/api/notifications`)
        .then(response => {
            if (!response.ok) throw new Error('Network response not ok');
            return response.json();
        })
        .then(data => {
            if (data.status === 'success') {
                const count = data.unread_count;
                
                // Update Badge
                if (count > 0) {
                    badge.innerText = count;
                    badge.style.display = 'inline-block';
                } else {
                    badge.style.display = 'none';
                }

                // Update List
                if (data.notifications.length === 0) {
                    list.innerHTML = `<div style="padding:1rem; text-align:center; font-size:0.8rem; color:#6b7280;">Tidak ada notifikasi baru</div>`;
                    return;
                }

                let html = '';
                data.notifications.forEach(notif => {
                    const unreadClass = notif.is_read == 0 ? 'unread' : '';
                    // Convert date
                    const date = new Date(notif.created_at);
                    const timeStr = date.toLocaleDateString('id-ID', { hour: '2-digit', minute: '2-digit' });

                    html += `
                        <div class="notif-item-dropdown ${unreadClass}" onclick="markNotifRead(${notif.id}, this)">
                            <div class="notif-item-dropdown-title">${escapeHtml(notif.title)}</div>
                            <div class="notif-item-dropdown-body">${escapeHtml(notif.message)}</div>
                            <div class="notif-item-dropdown-time">${timeStr}</div>
                        </div>
                    `;
                });
                list.innerHTML = html;
            }
        })
        .catch(err => console.error('Failed to load notifications:', err));
}

// Mark single notification as read
window.markNotifRead = function(id, element) {
    const formData = new FormData();
    formData.append('id', id);

    fetch(`${window.baseUrl || ''}/api/notifications-read`, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            if (element) {
                element.classList.remove('unread');
            }
            // Update badge count
            const badge = document.getElementById('notif-badge');
            if (badge) {
                if (data.unread_count > 0) {
                    badge.innerText = data.unread_count;
                    badge.style.display = 'inline-block';
                } else {
                    badge.style.display = 'none';
                }
            }
        }
    })
    .catch(err => console.error('Failed to update notification:', err));
};

// Mark all notifications as read
window.markAllNotifsRead = function() {
    fetch(`${window.baseUrl || ''}/api/notifications-read-all`, {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            const unreads = document.querySelectorAll('.notif-item-dropdown.unread');
            unreads.forEach(el => el.classList.remove('unread'));
            
            const badge = document.getElementById('notif-badge');
            if (badge) {
                badge.style.display = 'none';
            }
            window.showToast('Sukses', 'Semua notifikasi ditandai dibaca.', 'success');
        }
    })
    .catch(err => console.error('Failed to mark all notifications read:', err));
};

// Simple HTML Escaper
function escapeHtml(str) {
    if (!str) return '';
    return str.toString()
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
