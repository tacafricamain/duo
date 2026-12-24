import { expect, test, type Locator, type Page } from '@playwright/test';

test.use({ baseURL: 'http://127.0.0.1:8200' });
test.describe.configure({ mode: 'parallel' });

const button = (page: Page | Locator, name: string | RegExp): Locator => page.getByRole('button', { name, exact: true });

test.beforeEach(async ({ page }) => {
    await page.goto('gallery/live', { waitUntil: 'networkidle' });
});

test('fields send their values', async ({ page }) => {
    const values = page.getByTestId('values');

    await button(page, /^State/).click();
    await page.keyboard.type('kano');
    await page.keyboard.press('Enter');
    await expect(values).toContainText('"Kano"');
    await expect(button(page, /^State/)).toHaveText('Kano');

    await button(page, /^Languages/).click();
    await page.getByRole('option', { name: 'Igbo' }).click();
    await expect(values).toContainText('["en","ig"]');
    await expect(page.getByRole('listbox')).toBeVisible(); // the update must not close it
    await page.keyboard.press('Escape');

    await button(page, /^Date:/).click();
    await page.locator('[data-date="2026-03-20"]').click();
    await expect(values).toContainText('2026-03-20');

    await page.locator('.duo-segment', { hasText: 'In person' }).click();
    await expect(values).toContainText('office');
    await page.getByRole('switch', { name: 'Reminders' }).click();
    await expect(values).toContainText('false');
});

test('the calendar stays open while its values are being saved', async ({ page }) => {
    await button(page, /^Visit/).click();
    const first = page.locator('.duo-day:not(.is-outside)').first();
    const date = await first.getAttribute('data-date');
    await first.click();
    await expect(page.getByTestId('values')).toContainText(`${date}T09:00`);
    await page.locator('[data-time="10:30"]').click();
    await expect(page.getByTestId('values')).toContainText(`${date}T10:30`);
});

test('fields show values set by the server', async ({ page }) => {
    await button(page, 'Set from the server').click();
    await expect(button(page, /^State/)).toHaveText('Lagos');
    await expect(page.getByLabel('Date', { exact: true })).toHaveValue('2026-04-01');
});

test('a button shows that it is working', async ({ page }) => {
    await button(page, 'Refresh').click();
    await expect(button(page, 'Refresh')).toHaveCSS('color', 'rgba(0, 0, 0, 0)');
    await expect(page.locator('output')).toHaveText('1');
    await expect(button(page, 'Refresh')).not.toHaveCSS('color', 'rgba(0, 0, 0, 0)');
});

test('the chosen tab stays chosen', async ({ page }) => {
    await page.getByRole('tab', { name: 'Two' }).click();
    await button(page, 'Refresh').click();
    await expect(page.locator('output')).toHaveText('1');
    await expect(page.getByRole('tabpanel')).toHaveText('Second, after 1 updates.');
    await expect(page.getByRole('tab', { name: 'Two' })).toHaveAttribute('aria-selected', 'true');
});

test('the server opens a dialog, keeps it open on errors and closes it when saved', async ({ page }) => {
    await button(page, 'Add row').click();
    const dialog = page.getByRole('dialog', { name: 'Add row' });
    await expect(dialog.getByLabel('Name')).toBeFocused();

    await page.keyboard.type('Ab');
    await page.keyboard.press('Enter');
    await expect(dialog.getByLabel('Name')).toHaveAccessibleDescription(/at least 3 characters/);
    await expect(dialog.getByLabel('Name')).toHaveValue('Ab');

    await dialog.getByLabel('Name').fill('Abuja');
    await button(dialog, 'Save row').click();
    await expect(dialog).toBeHidden();
    await expect(page.locator('.duo-snackbar')).toContainText('Saved Abuja');
    await expect(button(page, 'Add row')).toBeFocused();
});

test('a dialog that was cancelled can be opened again', async ({ page }) => {
    const dialog = page.getByRole('dialog', { name: 'Add row' });

    for (const close of [() => page.keyboard.press('Escape'), () => button(dialog, 'Cancel').click(), () => button(dialog, 'Close').click()]) {
        await button(page, 'Add row').click();
        await expect(dialog).toBeVisible();
        await close();
        await expect(dialog).toBeHidden();
        await expect(button(page, 'Add row')).toBeFocused();
    }
});

test('focus goes to the page title when the row that asked is gone', async ({ page }) => {
    await button(page, 'Actions for row 2').click();
    await page.getByRole('menuitem', { name: 'Delete' }).click();
    await expect(page.getByRole('dialog', { name: 'Delete row 2?' })).toBeVisible();
    await button(page, 'Delete row').click();
    await expect(page.getByRole('dialog')).toHaveCount(0);
    await expect(page.getByText('Row 2', { exact: true })).toHaveCount(0);
    await expect(page.getByRole('heading', { name: 'Livewire' })).toBeFocused();
});

test('pages turn without loading the page again', async ({ page }) => {
    await page.evaluate(() => { document.title = 'same page'; });
    await button(page, 'Next page').click();
    await expect(page.getByText('9–16 of 42')).toBeVisible();
    await expect(page).toHaveTitle('same page');
});

test('what someone opened or typed stays through an update', async ({ page }) => {
    await page.getByText('Details', { exact: true }).click();
    await page.getByRole('searchbox', { name: 'Find a row' }).fill('Row 1');
    await button(page, 'Refresh').click();
    await expect(page.locator('output')).toHaveText('1');
    await expect(page.getByText('Open until you close it.')).toBeVisible();
    await button(page, 'Clear').click();
    await expect(page.getByRole('searchbox', { name: 'Find a row' })).toHaveValue('');
});

test('an open menu stays in its place through an update', async ({ page }) => {
    await button(page, 'Actions for row 1').click();
    const before = await page.getByRole('menu').boundingBox();
    await page.evaluate(() => (window as unknown as { Livewire: { first: () => { refresh: () => void } } }).Livewire.first().refresh());
    await expect(page.locator('output')).toHaveText('1');
    expect(await page.getByRole('menu').boundingBox()).toEqual(before);
});

test('the theme and the script keep working after moving to another page', async ({ page }) => {
    await page.evaluate(() => { localStorage.setItem('duo-theme', 'dark'); });
    await page.reload({ waitUntil: 'networkidle' });
    await page.evaluate(() => { Object.assign(window, { samePage: true }); });
    await page.getByRole('link', { name: 'Go without reloading' }).click();
    await expect(page.getByRole('heading', { name: 'Clients', level: 1 })).toBeVisible();

    expect(await page.evaluate(() => 'samePage' in window)).toBe(true);
    await expect(page.locator('html')).toHaveCSS('color-scheme', 'dark');
    await button(page, 'Add client').click();
    await button(page, /^State/).click();
    await page.keyboard.type('lagos');
    await page.keyboard.press('Enter');
    await expect(button(page, /^State/)).toHaveText('Lagos');
    await page.keyboard.press('Escape');
    await page.evaluate(() => window.Duo.snackbar('Still here'));
    await expect(page.locator('.duo-snackbar')).toHaveText('Still here');
});

test('a dialog opened from an icon button closes and can be opened again', async ({ page }) => {
    const dialog = page.getByRole('dialog', { name: 'Add row' });

    // Focus goes back to the button, whose tooltip changes the page while the dialog is closing.
    for (const close of [() => page.keyboard.press('Escape'), () => button(dialog, 'Cancel').click(), () => button(dialog, 'Close').click()]) {
        await button(page, 'Edit row 2').click();
        await expect(dialog).toBeVisible();
        await close();
        await page.waitForTimeout(300);
        await expect(dialog).toBeHidden();
        await expect(button(page, 'Edit row 2')).toBeFocused();
    }
});
