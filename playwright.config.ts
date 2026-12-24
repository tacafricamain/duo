import { defineConfig, devices } from '@playwright/test';

const ci = !!process.env.CI;

// Run `composer build` first: it publishes the compiled assets to the demo app.
export default defineConfig({
    forbidOnly: ci,
    reporter: ci ? [['github'], ['html', { open: 'never' }]] : 'list',
    timeout: 20_000,
    use: { trace: 'retain-on-failure', actionTimeout: 5_000 },
    projects: [
        { name: 'browser', testDir: 'tests/Browser', use: devices['Desktop Chrome'] },
        { name: 'screenshots', testDir: 'tests/Screenshots', use: devices['Desktop Chrome'], snapshotPathTemplate: 'screenshots/{arg}{ext}' },
    ],
    webServer: [
        { command: 'php vendor/bin/testbench serve --port=8200', url: 'http://127.0.0.1:8200', stderr: 'ignore', reuseExistingServer: !ci },
        { command: 'php -S 127.0.0.1:8201 prototypes/server.php', url: 'http://127.0.0.1:8201', stderr: 'ignore', reuseExistingServer: !ci },
    ],
});
