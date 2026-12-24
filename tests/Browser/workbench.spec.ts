import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';

test.use({ baseURL: 'http://127.0.0.1:8200' });

test('loads the compiled stylesheet and script', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (error) => errors.push(error.message));
    page.on('response', (response) => response.ok() || errors.push(`${response.status()} ${response.url()}`));

    await page.goto('/');

    await expect(page.getByTestId('hidden')).toHaveCSS('position', 'absolute');
    expect(await page.evaluate(() => window.Duo.version)).toMatch(/^\d+\.\d+\.\d+/);
    expect(errors).toEqual([]);
});

test("an app's own CSS wins over Duo's", async ({ page }) => {
    await page.goto('/');

    await expect(page.getByTestId('override')).toHaveCSS('position', 'static');
});

test('has no accessibility violations', async ({ page }) => {
    await page.goto('/');

    expect((await new AxeBuilder({ page }).analyze()).violations).toEqual([]);
});
