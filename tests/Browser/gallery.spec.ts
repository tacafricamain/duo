import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';

test.use({ baseURL: 'http://127.0.0.1:8200' });
test.describe.configure({ mode: 'parallel' });

const pages = ['', 'gallery/buttons', 'gallery/status', 'gallery/fields', 'gallery/choices', 'gallery/pickers', 'gallery/containers', 'gallery/overlays', 'gallery/icons', 'gallery/live', 'forms/fields', 'forms/client', 'forms/wizard', 'actions/every', 'actions/clients', 'tables/every', 'tables/visits', 'examples/clients', 'examples/client', 'examples/focus', 'examples/sign-in'];

for (const path of pages) {
    test(`${path || 'home'} loads without errors`, async ({ page }) => {
        const errors: string[] = [];
        page.on('pageerror', (error) => errors.push(error.message));
        page.on('console', (message) => message.type() === 'error' && errors.push(message.text()));
        page.on('response', (response) => response.ok() || errors.push(`${response.status()} ${response.url()}`));

        await page.goto(path, { waitUntil: 'networkidle' });
        expect(errors).toEqual([]);
    });

    for (const [theme, width, dir] of [['light', 1280, 'ltr'], ['dark', 375, 'rtl']] as const) {
        test(`${path || 'home'} has no accessibility violations (${theme}, ${width}px, ${dir})`, async ({ page }) => {
            await page.setViewportSize({ width, height: 800 });
            await page.goto(`${path}?theme=${theme}&dir=${dir}`, { waitUntil: 'networkidle' });

            const { violations } = await new AxeBuilder({ page }).analyze();
            expect(violations.map((violation) => [violation.id, violation.nodes.map((node) => `${node.target} ${node.failureSummary}`)])).toEqual([]);
        });
    }

    test(`${path || 'home'} never scrolls sideways`, async ({ page }) => {
        for (const dir of ['ltr', 'rtl']) {
            for (const width of [320, 768, 1440]) {
                await page.setViewportSize({ width, height: 800 });
                await page.goto(`${path}?dir=${dir}`);
                expect(await page.evaluate(() => [document.documentElement.scrollWidth - innerWidth, scrollX]), `${dir} at ${width}`).toEqual([0, 0]);
            }

            // And where the layout changes, because columns are at their narrowest there.
            for (const width of [480, 640, 700, 832, 1024, 1280]) {
                await page.setViewportSize({ width, height: 800 });
                expect(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth), `${dir} at ${width}`).toBeLessThanOrEqual(0);
            }
        }
    });
}

test('only loads the calendar and the select where they are used', async ({ page }) => {
    const scripts: string[] = [];
    page.on('request', (request) => request.url().includes('vendor/duo/parts/') && scripts.push(request.url()));

    await page.goto('gallery/buttons', { waitUntil: 'networkidle' });
    expect(scripts.filter((url) => /select|date/.test(url))).toEqual([]);

    await page.goto('gallery/pickers', { waitUntil: 'networkidle' });
    expect(scripts.filter((url) => /select|date/.test(url))).toHaveLength(2);
});

test('a tap on the calendar or select counts, even if its script is still on its way', async ({ page }) => {
    await page.route('**/vendor/duo/parts/*', async (route) => { await new Promise((done) => setTimeout(done, 600)); await route.continue(); });

    await page.goto('gallery/pickers', { waitUntil: 'commit' });
    await page.waitForFunction(() => 'Duo' in window);
    await page.getByRole('button', { name: /^Date of birth/ }).click();
    await expect(page.locator('.duo-calendar')).toBeVisible();

    await page.goto('gallery/pickers', { waitUntil: 'commit' });
    await page.waitForFunction(() => 'Duo' in window);
    await page.locator('.duo-combo-button').first().click();
    await expect(page.getByRole('listbox')).toBeVisible();
});

for (const [path, opener] of [['examples/clients', /^Account/], ['examples/clients', 'Apps'], ['examples/clients', 'Actions for Ngozi Okafor'], ['gallery/pickers', /^Date of birth/], ['gallery/live', /^State/]] as const) {
    test(`what "${String(opener).replace(/\W+/g, ' ').trim()}" opens has no accessibility violations`, async ({ page }) => {
        await page.goto(path, { waitUntil: 'networkidle' });
        await page.getByRole('button', { name: opener }).first().click();
        await expect(page.locator('[popover]:popover-open:not([data-duo-snackbars], .duo-tooltip)')).toHaveCount(1);

        const { violations } = await new AxeBuilder({ page }).analyze();
        expect(violations.map((violation) => [violation.id, violation.nodes.map((node) => `${node.target} ${node.failureSummary}`)])).toEqual([]);
    });
}
