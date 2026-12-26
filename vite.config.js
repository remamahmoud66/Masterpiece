import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

// The React app lives in resources/react; Laravel serves it (see SpaController + resources/views/spa.blade.php).
// npm run dev  → instant updates while working
// npm run build → public/build, what the live server uses (no Node needed there)
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/react/main.jsx'],
            refresh: ['resources/views/spa.blade.php'],
        }),
        react(),
    ],
    server: {
        // a plain address: the page's security policy (SecurityHeaders.php) cannot name the default one, [::1],
        // so the browser refused the live-update connection
        host: '127.0.0.1',
        watch: { ignored: ['**/storage/framework/views/**'] },
    },
});
