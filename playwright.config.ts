import { defineConfig, devices } from '@playwright/test';

const ci = !!process.env.CI;

// Run `composer build` first: it publishes the compiled assets to the demo app.
export default defineConfig({
    testDir: 'tests/Browser',
    forbidOnly: ci,
    reporter: ci ? [['github'], ['html', { open: 'never' }]] : 'list',
    use: { trace: 'retain-on-failure' },
    projects: [{ name: 'chromium', use: devices['Desktop Chrome'] }],
    webServer: [
        { command: 'php vendor/bin/testbench serve --port=8200', url: 'http://127.0.0.1:8200', stderr: 'ignore' },
        { command: 'php -S 127.0.0.1:8201 prototypes/server.php', url: 'http://127.0.0.1:8201', stderr: 'ignore' },
    ],
});
