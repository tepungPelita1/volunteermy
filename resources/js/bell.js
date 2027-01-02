import Echo from 'laravel-echo';
import Pusher from 'pusher-js'; // Reverb speaks the Pusher protocol; no Pusher account is used

// Real-time bell. settings comes from <meta name="bell"> in layouts/app.blade.php.
export default (settings) => {
    const echo = new Echo({
        broadcaster: 'reverb',
        Pusher,
        key: settings.key,
        wsHost: settings.host,
        wsPort: settings.port,
        wssPort: settings.port,
        forceTLS: settings.scheme === 'https',
        enabledTransports: ['ws', 'wss'],
    });

    // The dot in front: use the name from broadcastAs() as it is
    echo.private(settings.channel).listen('.bell.updated', async ({ title, unread }) => {
        // Red number and label, on both bells (desktop and mobile)
        document.querySelectorAll('[data-bell-count]').forEach((badge) => {
            badge.textContent = unread > 9 ? '9+' : unread;
            badge.classList.toggle('hidden', unread === 0);
            badge.closest('[aria-label]').setAttribute('aria-label', `Notifications, ${unread} new`);
        });

        // Small message at the bottom (components/bell-toast.blade.php)
        window.dispatchEvent(new CustomEvent('bell-updated', { detail: { title } }));

        // The list inside the dropdown
        const list = document.querySelector('[data-bell-list]');
        const response = list && await fetch(settings.listUrl);
        if (response?.ok) list.innerHTML = await response.text();
    });
};
