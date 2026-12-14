import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

const navbar = document.querySelector('[data-notification-user-id]');
const reverbKey = import.meta.env.VITE_REVERB_APP_KEY;

if (navbar && reverbKey) {
    window.Pusher = Pusher;

    const echo = new Echo({
        broadcaster: 'reverb',
        key: reverbKey,
        wsHost: import.meta.env.VITE_REVERB_HOST ?? window.location.hostname,
        wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 8080),
        wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 443),
        forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
        enabledTransports: ['ws', 'wss'],
    });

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
