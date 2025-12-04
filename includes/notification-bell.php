<!-- Notification Bell Component -->
<div class="relative">
    <button id="notificationBell" class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center hover:bg-white/30 transition-colors relative">
        <i class="fas fa-bell text-white"></i>
        <span id="notificationBadge" class="absolute -top-1 -right-1 w-5 h-5 bg-red-500 rounded-full flex items-center justify-center text-white text-xs font-bold hidden">0</span>
    </button>
    
    <!-- Notification Dropdown -->
    <div id="notificationDropdown" class="hidden absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-2xl z-50 border border-gray-200 max-h-96 overflow-hidden">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="font-bold text-gray-800">Notifications</h3>
            <button onclick="markAllNotificationsRead()" class="text-sm text-blue-600 hover:text-blue-700 font-medium">Mark all read</button>
        </div>
        <div id="notificationList" class="overflow-y-auto max-h-80">
            <div class="p-8 text-center">
                <i class="fas fa-spinner fa-spin text-gray-400 text-2xl mb-2"></i>
                <p class="text-gray-500 text-sm">Loading notifications...</p>
            </div>
        </div>
        <div class="p-3 border-t border-gray-200 text-center">
            <a href="notifications.php" class="text-sm text-blue-600 hover:text-blue-700 font-medium">View all notifications</a>
        </div>
    </div>
</div>

<style>
    .notification-item {
        padding: 0.75rem 1rem;
        border-bottom: 1px solid #F3F4F6;
        cursor: pointer;
        transition: background-color 0.2s;
    }
    
    .notification-item:hover {
        background-color: #F9FAFB;
    }
    
    .notification-item.unread {
        background-color: #EFF6FF;
    }
    
    .notification-item.read {
        background-color: white;
    }
</style>

<script>
    let notificationDropdownOpen = false;
    
    // Load notifications
    async function loadNotifications() {
        try {
            const response = await fetch('/cardswaphubs/api/notifications/get.php');
            const data = await response.json();
            
            if (data.success) {
                const notifications = data.data.notifications || [];
                const unreadCount = data.data.unread_count || 0;
                
                // Update badge
                const badge = document.getElementById('notificationBadge');
                if (unreadCount > 0) {
                    badge.textContent = unreadCount > 99 ? '99+' : unreadCount;
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
                
                // Update notification list
                const list = document.getElementById('notificationList');
                if (notifications.length === 0) {
                    list.innerHTML = `
                        <div class="p-8 text-center">
                            <i class="fas fa-bell-slash text-gray-400 text-2xl mb-2"></i>
                            <p class="text-gray-500 text-sm">No notifications</p>
                        </div>
                    `;
                } else {
                    list.innerHTML = notifications.map(notif => `
                        <div class="notification-item ${notif.is_read ? 'read' : 'unread'}" onclick="handleNotificationClick(${notif.id}, '${notif.link || ''}')">
                            <div class="flex items-start">
                                <div class="w-2 h-2 rounded-full ${notif.is_read ? 'bg-transparent' : 'bg-blue-600'} mt-2 mr-3 flex-shrink-0"></div>
                                <div class="flex-1">
                                    <p class="font-semibold text-gray-800 text-sm">${escapeHtml(notif.title)}</p>
                                    <p class="text-gray-600 text-xs mt-1">${escapeHtml(notif.message)}</p>
                                    <p class="text-gray-400 text-xs mt-1">${formatNotificationDate(notif.created_at)}</p>
                                </div>
                            </div>
                        </div>
                    `).join('');
                }
            }
        } catch (error) {
            console.error('Error loading notifications:', error);
        }
    }
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    function formatNotificationDate(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diffMs = now - date;
        const diffMins = Math.floor(diffMs / 60000);
        const diffHours = Math.floor(diffMs / 3600000);
        const diffDays = Math.floor(diffMs / 86400000);
        
        if (diffMins < 1) return 'Just now';
        if (diffMins < 60) return `${diffMins} minute${diffMins > 1 ? 's' : ''} ago`;
        if (diffHours < 24) return `${diffHours} hour${diffHours > 1 ? 's' : ''} ago`;
        if (diffDays < 7) return `${diffDays} day${diffDays > 1 ? 's' : ''} ago`;
        return date.toLocaleDateString();
    }
    
    async function handleNotificationClick(notificationId, link) {
        // Mark as read
        try {
            await fetch('/cardswaphubs/api/notifications/mark-read.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ notification_id: notificationId })
            });
            
            // Reload notifications
            loadNotifications();
            
            // Navigate if link exists
            if (link) {
                window.location.href = link;
            }
        } catch (error) {
            console.error('Error marking notification as read:', error);
        }
    }
    
    async function markAllNotificationsRead() {
        try {
            await fetch('/cardswaphubs/api/notifications/mark-read.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({})
            });
            
            loadNotifications();
        } catch (error) {
            console.error('Error marking all notifications as read:', error);
        }
    }
    
    // Toggle dropdown
    document.getElementById('notificationBell').addEventListener('click', function(e) {
        e.stopPropagation();
        const dropdown = document.getElementById('notificationDropdown');
        notificationDropdownOpen = !notificationDropdownOpen;
        
        if (notificationDropdownOpen) {
            dropdown.classList.remove('hidden');
            loadNotifications();
        } else {
            dropdown.classList.add('hidden');
        }
    });
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('#notificationBell') && !e.target.closest('#notificationDropdown')) {
            document.getElementById('notificationDropdown').classList.add('hidden');
            notificationDropdownOpen = false;
        }
    });
    
    // Load notifications on page load
    document.addEventListener('DOMContentLoaded', function() {
        loadNotifications();
        // Refresh notifications every 30 seconds
        setInterval(loadNotifications, 30000);
    });
</script>

