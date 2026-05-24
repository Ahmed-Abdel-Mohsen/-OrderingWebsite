import './bootstrap';

import Alpine from 'alpinejs';

if (import.meta.env.VITE_PUSHER_APP_KEY) {
    import('./echo');
}

window.Alpine = Alpine;

Alpine.start();
