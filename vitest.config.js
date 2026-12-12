import { defineConfig } from 'vitest/config';
import react from '@vitejs/plugin-react';

// The React tests (npm test): run in a pretend browser (jsdom), never in the live site's bundle.
export default defineConfig({
    plugins: [react()],
    test: {
        environment: 'jsdom',
        include: ['tests/react/**/*.test.{js,jsx}'],
        setupFiles: ['tests/react/setup.js'],
    },
});
