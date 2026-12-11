import './echo';

const navbar = document.querySelector('[data-notification-user-id]');
const echo = window.Echo;

if (navbar && echo) {
    const userId = navbar.dataset.notificationUserId;
    const badge = document.getElementById('notification-unread-count');
    const liveRegion = document.getElementById('notification-live-region');
    let unreadCount = Number(navbar.dataset.unreadCount ?? 0);
    let hideLiveRegionTimeout;

    echo.private(`App.Models.User.${userId}`).notification((notification) => {
        unreadCount += 1;

        if (badge) {
            badge.textContent = String(unreadCount);
            badge.hidden = false;
            badge.classList.remove('hidden');
        }

        if (liveRegion) {
            liveRegion.textContent = notification.message ?? notification.title ?? 'You have a new notification.';
            liveRegion.classList.remove('hidden');

            window.clearTimeout(hideLiveRegionTimeout);
            hideLiveRegionTimeout = window.setTimeout(() => {
                liveRegion.classList.add('hidden');
            }, 6000);
        }
    });
}
