import { defineConfig, devices } from '@playwright/test';

const ci = !!process.env.CI;

// scripts/quick-start.mjs makes the app and starts this.
export default defineConfig({
    testDir: '.',
    outputDir: '../../test-results',
    forbidOnly: ci,
    reporter: ci ? [['github'], ['list']] : 'list',
    // One after the other, on the same records.
    workers: 1,
    timeout: 60_000,
    expect: { timeout: ci ? 15_000 : 5_000 },
    use: { baseURL: 'http://127.0.0.1:8210', actionTimeout: ci ? 15_000 : 5_000, trace: 'retain-on-failure' },
    projects: [
        { name: 'laptop', use: { ...devices['Desktop Chrome'], viewport: { width: 1280, height: 800 } } },
        { name: 'phone', use: { ...devices['Pixel 7'] } },
    ],
    webServer: { command: 'php artisan serve --port=8210', cwd: process.env.QUICK_START_APP, url: 'http://127.0.0.1:8210/admin/login', stderr: 'ignore', reuseExistingServer: false },
});
