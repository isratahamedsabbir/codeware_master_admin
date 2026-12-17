import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

// On an https page the browser refuses plain ws:// (mixed content), so it talks
// wss:// to the page's own host and the web server forwards /reverb-ws to Reverb
// (see C:\laragon\etc\apache2\alias\reverb-proxy.conf locally, or the nginx
// `location /reverb-ws` block in production). On http it uses the .env values.
const secure = window.location.protocol === 'https:';
const port = secure ? Number(window.location.port || 443) : (import.meta.env.VITE_REVERB_PORT ?? 80);

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: secure ? window.location.hostname : import.meta.env.VITE_REVERB_HOST,
    wsPort: port,
    wssPort: port,
    wsPath: secure ? '/reverb-ws' : '',
    forceTLS: secure,
    enabledTransports: ['ws', 'wss'],
    csrfToken: document.querySelector('meta[name="csrf-token"]')?.content,
});
