import { defineConfig, devices } from '@playwright/test';

const ci = !!process.env.CI;

// Run `composer build` first: it publishes the compiled assets to the demo app.
export default defineConfig({
    forbidOnly: ci,
    reporter: ci ? [['github'], ['html', { open: 'never' }]] : 'list',
    // The demo server answers one request at a time, so a busy machine may need a while.
    timeout: ci ? 45_000 : 20_000,
    expect: { timeout: ci ? 15_000 : 5_000 },
    use: { trace: 'retain-on-failure', actionTimeout: ci ? 15_000 : 5_000 },
    projects: [
        { name: 'browser', testDir: 'tests/Browser', use: devices['Desktop Chrome'] },
        { name: 'screenshots', testDir: 'tests/Screenshots', use: devices['Desktop Chrome'], snapshotPathTemplate: 'screenshots/{arg}{ext}' },
    ],
    webServer: [
        // On GitHub, what it says is kept: if it stops, every test after that fails and none of them says why.
        { command: `php vendor/bin/testbench serve --port=8200${ci ? ' > server.log 2>&1 || echo The demo server stopped by itself >> server.log' : ''}`, url: 'http://127.0.0.1:8200', stderr: 'ignore', reuseExistingServer: !ci },
        { command: 'php -S 127.0.0.1:8201 prototypes/server.php', url: 'http://127.0.0.1:8201', stderr: 'ignore', reuseExistingServer: !ci },
    ],
});
