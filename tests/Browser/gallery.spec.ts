import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';

test.use({ baseURL: 'http://127.0.0.1:8200' });
test.describe.configure({ mode: 'parallel' });

const pages = ['', 'gallery/buttons', 'gallery/status', 'gallery/fields', 'gallery/choices', 'gallery/pickers', 'gallery/containers', 'gallery/overlays', 'gallery/icons', 'gallery/live', 'examples/clients', 'examples/client', 'examples/focus', 'examples/sign-in'];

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
