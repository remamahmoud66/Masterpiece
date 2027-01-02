import { defineConfig, devices } from '@playwright/test';
import { BASE_URL, PORT, env } from './e2e/env.js';

// Browser tests: npm run e2e (builds nothing; run npm run build first when the React code changed).
export default defineConfig({
  testDir: 'e2e',
  globalSetup: './e2e/global-setup.js',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  reporter: [['list']],
  use: {
    baseURL: BASE_URL,
    locale: 'en-GB',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  projects: [
    { name: 'sign-in', testMatch: /auth\.setup\.js/ },
    {
      name: 'desktop',
      use: { ...devices['Desktop Chrome'] },
      testIgnore: /responsive\.spec\.js/,
      dependencies: ['sign-in'],
    },
    { name: 'phone', use: { ...devices['Pixel 7'] }, testMatch: /responsive\.spec\.js/, dependencies: ['sign-in'] },
  ],
  webServer: {
    // JIT off: GitHub's PHP turns it on, and the test server stopped in the middle of the run there
    command: `php -d opcache.jit_buffer_size=0 -S 127.0.0.1:${PORT} ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`,
    cwd: 'public',
    url: `${BASE_URL}/up`,
    env,
    reuseExistingServer: false,
    timeout: 60_000,
  },
});
