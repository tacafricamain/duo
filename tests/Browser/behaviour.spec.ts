import { expect, test, type Locator, type Page } from '@playwright/test';

// Everything Duo's script does on a normal page, mostly with the keyboard.

test.use({ baseURL: 'http://127.0.0.1:8200' });
test.describe.configure({ mode: 'parallel' });

const button = (page: Page | Locator, name: string | RegExp): Locator => page.getByRole('button', { name, exact: true });

test.describe('dialogs', () => {
    test('focus goes in, stays in, and comes back', async ({ page }) => {
        await page.goto('gallery/overlays');
        await button(page, 'New client').focus();
        await page.keyboard.press('Enter');

        const dialog = page.getByRole('dialog', { name: 'New client' });
        await expect(dialog.getByLabel('First name')).toBeFocused();

        for (let step = 0; step < 14; step++) {
            await page.keyboard.press('Tab');
            expect(await page.evaluate(() => document.activeElement === document.body || !!document.activeElement!.closest('dialog'))).toBe(true);
        }

        await page.keyboard.press('Escape');
        await expect(dialog).toBeHidden();
        await expect(button(page, 'New client')).toBeFocused();
    });

    test('one can open another, and each gives focus back', async ({ page }) => {
        await page.goto('gallery/overlays');
        await button(page, 'New client').click();
        await button(page, 'Ask first').click();
        await expect(page.getByRole('dialog', { name: 'Delete this client?' })).toBeVisible();

        await page.keyboard.press('Escape');
        await expect(page.getByRole('dialog', { name: 'New client' })).toBeVisible();
        await expect(button(page, 'Ask first')).toBeFocused();
        await button(page, 'Cancel').click();
        await expect(button(page, 'New client')).toBeFocused();
    });

    test('a click outside closes a question, but not a form', async ({ page }) => {
        await page.goto('gallery/overlays');
        await button(page, 'New client').click();
        await page.mouse.click(5, 5);
        await expect(page.getByRole('dialog', { name: 'New client' })).toBeVisible();
        await page.keyboard.press('Escape');

        await button(page, 'Delete…').click();
        await page.mouse.click(5, 5);
        await expect(page.getByRole('dialog')).toHaveCount(0);
    });

    test('only the middle of a long one scrolls', async ({ page }) => {
        await page.goto('gallery/overlays');
        await button(page, 'A long one').click();
        const dialog = page.getByRole('dialog', { name: 'Terms' });

        await expect(button(dialog, 'I have read it')).toBeInViewport();
        await dialog.getByText('30. A paragraph').scrollIntoViewIfNeeded();
        await expect(dialog.getByRole('heading', { name: 'Terms' })).toBeInViewport();
        await button(dialog, 'I have read it').click();
        await expect(dialog).toBeHidden();
    });

    test('the keyboard opens one from a menu, and focus returns to the menu button', async ({ page }) => {
        await page.goto('gallery/overlays');
        await button(page, 'Actions for Ngozi').focus();
        await page.keyboard.press('Enter');
        await page.keyboard.press('Enter');
        await expect(page.getByRole('dialog', { name: 'New client' })).toBeVisible();
        await page.keyboard.press('Escape');
        await expect(button(page, 'Actions for Ngozi')).toBeFocused();
    });
});

test('menus work with the arrow keys, letters and Escape', async ({ page }) => {
    await page.goto('gallery/overlays');
    const trigger = button(page, 'Actions for Ngozi');
    const item = (name: string): Locator => page.getByRole('menuitem', { name });

    await trigger.focus();
    await page.keyboard.press('ArrowDown');
    await expect(trigger).toHaveAttribute('aria-expanded', 'true');
    await expect(item('Edit')).toBeFocused();
    await page.keyboard.press('ArrowDown');
    await expect(item('Print')).toBeFocused();
    await page.keyboard.press('ArrowDown'); // Archive is disabled
    await expect(item('Delete')).toBeFocused();
    await page.keyboard.press('ArrowDown');
    await expect(item('Edit')).toBeFocused();
    await page.keyboard.press('End');
    await expect(item('Delete')).toBeFocused();
    await page.keyboard.press('p');
    await expect(item('Print')).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(page.getByRole('menu')).toHaveCount(0);
    await expect(trigger).toBeFocused();
    await expect(trigger).toHaveAttribute('aria-expanded', 'false');

    await trigger.click();
    await page.getByRole('heading', { name: 'Messages' }).click();
    await expect(page.getByRole('menu')).toHaveCount(0);
});

test('menus stay on the screen, also in right-to-left', async ({ page }) => {
    for (const dir of ['ltr', 'rtl']) {
        await page.setViewportSize({ width: 375, height: 600 });
        await page.goto(`examples/clients?dir=${dir}`);
        for (const name of ['Actions for Ngozi Okafor', 'Apps', /^Account/]) {
            await button(page, name).first().click();
            const box = (await page.locator('.duo-menu:popover-open').boundingBox())!;
            expect(box.x).toBeGreaterThanOrEqual(0);
            expect(box.x + box.width).toBeLessThanOrEqual(375);
            expect(box.y + box.height).toBeLessThanOrEqual(600);
            await page.keyboard.press('Escape');
        }
    }
});

test('tabs switch with the arrow keys, turned around in right-to-left', async ({ page }) => {
    for (const [dir, next] of [['ltr', 'ArrowRight'], ['rtl', 'ArrowLeft']] as const) {
        await page.goto(`gallery/containers?dir=${dir}`);
        await page.getByRole('tab', { name: 'Summary' }).focus();
        await page.keyboard.press(next);
        await expect(page.getByRole('tab', { name: 'Notes' })).toBeFocused();
        await expect(page.getByRole('tabpanel')).toHaveText('The notes.');
        await page.keyboard.press('End');
        await expect(page.getByRole('tabpanel')).toHaveText('The files.');
        await page.keyboard.press('Tab');
        await expect(page.getByRole('tabpanel')).toBeFocused();
    }
});

test.describe('select', () => {
    test('finds names typed without accents, and picks with the keyboard', async ({ page }) => {
        await page.goto('gallery/pickers', { waitUntil: 'networkidle' });
        const combo = button(page, /^State/);
        await combo.focus();
        await page.keyboard.press('Enter');
        await page.keyboard.type('osun');
        await expect(page.getByRole('listbox').getByRole('option')).toHaveText(['Ọ̀ṣun']);
        await page.keyboard.press('Enter');

        await expect(combo).toBeFocused();
        await expect(combo).toHaveText('Ọ̀ṣun');
        await expect(page.locator('select[name=state]')).toHaveValue('Ọ̀ṣun');

        await page.keyboard.press('ArrowDown');
        await page.keyboard.type('zzz');
        await expect(page.getByText('No matches')).toBeVisible();
        await page.keyboard.press('Escape');
        await expect(combo).toHaveText('Ọ̀ṣun');
    });

    test('picks several', async ({ page }) => {
        await page.goto('gallery/pickers', { waitUntil: 'networkidle' });
        await button(page, /^Languages/).click();
        await page.getByRole('option', { name: 'Hausa' }).click();
        await page.getByRole('option', { name: 'English' }).click();
        await expect(page.getByRole('listbox')).toBeVisible();
        await page.keyboard.press('Escape');

        await expect(page.locator('select[name="languages[]"]')).toHaveValues(['yo', 'ha']);
        await expect(button(page, /^Languages/)).toHaveText('YorùbáHausa');
    });

    test('opens a list of 3,000 at the chosen one, quickly', async ({ page }) => {
        await page.goto('gallery/pickers', { waitUntil: 'networkidle' });
        const took = await page.evaluate(async () => {
            const start = performance.now();
            document.querySelector<HTMLElement>('[name=client] + button')!.click();
            document.querySelector('.duo-options')!.getBoundingClientRect();
            return performance.now() - start;
        });
        expect(took).toBeLessThan(500);
        await expect(page.getByRole('option', { name: 'Client number 2500' })).toBeInViewport();
        await expect(page.getByRole('listbox').getByRole('option', { selected: true })).toHaveText('Client number 2500');
    });
});

test.describe('calendar', () => {
    test('picks a day with the keyboard', async ({ page }) => {
        await page.goto('gallery/pickers', { waitUntil: 'networkidle' });
        await button(page, /^Date of birth/).focus();
        await page.keyboard.press('Enter');
        const day = (date: string): Locator => page.locator(`[data-date="${date}"]`);

        await expect(day('1990-02-28')).toBeFocused();
        await page.keyboard.press('ArrowRight');
        await expect(day('1990-03-01')).toBeFocused();
        await page.keyboard.press('ArrowUp');
        await expect(day('1990-02-22')).toBeFocused();
        await page.keyboard.press('PageDown');
        await expect(day('1990-03-22')).toBeFocused();
        await page.keyboard.press('Shift+PageUp');
        await expect(day('1989-03-22')).toBeFocused();
        await page.keyboard.press('Enter');

        await expect(page.getByLabel('Date of birth', { exact: true })).toHaveValue('1989-03-22');
        await expect(button(page, /^Date of birth/)).toBeFocused();
    });

    test('keeps to the first and last allowed day', async ({ page }) => {
        await page.goto('gallery/pickers', { waitUntil: 'networkidle' });
        await button(page, /^Within March/).click();

        await expect(page.locator('[data-date="2026-03-09"]')).toBeDisabled();
        await expect(page.locator('[data-date="2026-03-10"]')).toBeEnabled();
        await expect(page.locator('[data-date="2026-03-21"]')).toBeDisabled();
    });

    test('picks a date with a time, a time alone, and clears', async ({ page }) => {
        await page.clock.setFixedTime(new Date('2026-05-04T10:00:00'));
        await page.goto('gallery/pickers', { waitUntil: 'networkidle' });

        await button(page, /^Next visit/).click();
        await page.locator('[data-date="2026-05-08"]').click();
        await page.locator('[data-time="14:30"]').click();
        await expect(page.getByLabel('Next visit', { exact: true })).toHaveValue('2026-05-08T14:30');
        await expect(page.locator('.duo-calendar')).toBeHidden();

        await button(page, /^Starts at/).click();
        await expect(page.locator('[data-time="09:30"]')).toBeFocused();
        await page.locator('[data-time="16:00"]').click();
        await expect(page.getByLabel('Starts at', { exact: true })).toHaveValue('16:00');

        await button(page, /^Next visit/).click();
        await button(page, 'Clear').click();
        await expect(page.getByLabel('Next visit', { exact: true })).toHaveValue('');
    });

    test('a year that starts on any weekday lines up', async ({ page }) => {
        await page.goto('gallery/pickers', { waitUntil: 'networkidle' });
        const field = page.getByLabel('Date of birth', { exact: true });

        for (const date of ['2000-02-29', '2023-10-01', '2024-09-01', '2026-02-01', '1899-12-31']) {
            await field.fill(date);
            await button(page, /^Date of birth/).click();
            const cell = page.locator(`[data-date="${date}"]`);
            const column = await cell.evaluate((element) => (element.parentElement as HTMLTableCellElement).cellIndex);
            const weekday = new Date(`${date}T00:00:00Z`).getUTCDay();
            // The first header cell says which weekday the locale starts with.
            const first = await page.locator('.duo-calendar th').first().getAttribute('abbr');
            const starts = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'].indexOf(first!);
            expect(column, date).toBe((weekday - starts + 7) % 7);
            await expect(cell).toHaveText(String(Number(date.slice(-2))));
            await page.keyboard.press('Escape');
        }
    });
});

test('errors are read with their field, and what was typed comes back', async ({ page }) => {
    await page.goto('gallery/fields');
    await page.getByLabel('Full name').fill('Ng');
    await page.getByLabel('Password', { exact: true }).fill('secret');
    await page.getByRole('radio', { name: 'Email' }).check();
    await button(page, 'Save client').click();

    const name = page.getByLabel('Full name');
    await expect(name).toHaveValue('Ng');
    await expect(name).toHaveAttribute('aria-invalid', 'true');
    await expect(name).toHaveAccessibleDescription(/ID card.*at least 3 characters/);
    await expect(page.getByLabel('Password', { exact: true })).toHaveValue('');
    await expect(page.getByLabel('About')).toHaveAccessibleDescription(/required/);
    await expect(page.getByRole('radio', { name: 'Email' })).toBeChecked();
    await expect(page.getByRole('checkbox', { name: 'They accept the terms' })).toHaveAccessibleDescription(/accepted/);
});

test('a password can be shown', async ({ page }) => {
    await page.goto('examples/sign-in');
    await page.getByLabel('Password', { exact: true }).fill('secret');
    await button(page, 'Show password').click();
    await expect(page.getByLabel('Password', { exact: true })).toHaveAttribute('type', 'text');
    await expect(button(page, 'Show password')).toHaveAttribute('aria-pressed', 'true');
});

test('search has a clear button when there is something to clear', async ({ page }) => {
    await page.goto('gallery/fields');
    const field = page.getByRole('searchbox', { name: 'Search clients' });
    await expect(button(page, 'Clear')).toHaveCount(0);
    await field.fill('Ngozi');
    await button(page, 'Clear').click();
    await expect(field).toHaveValue('');
    await expect(field).toBeFocused();
});

test('the theme and the navigation are remembered', async ({ page }) => {
    await page.goto('gallery/choices');
    await button(page, 'Dark').click();
    await button(page, 'Main menu').click();
    await expect(button(page, 'Main menu')).toHaveAttribute('aria-expanded', 'false');

    await page.goto('examples/clients');
    await expect(page.locator('html')).toHaveCSS('color-scheme', 'dark');
    expect((await page.locator('.duo-nav').boundingBox())!.width).toBe(72);

    await page.getByRole('link', { name: 'Fields' }).hover();
    await expect(page.locator('.duo-tooltip')).toHaveText('Fields');
});

test('the drawer holds focus and closes on Escape', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 740 });
    await page.goto('examples/clients');
    await button(page, 'Main menu').click();
    await expect(page.locator('.duo-nav').getByRole('button', { name: 'Close' })).toBeFocused();
    await expect(page.locator('main')).toHaveAttribute('inert');

    await page.keyboard.press('Escape');
    await expect(page.locator('.duo-nav')).not.toBeVisible();
    await expect(button(page, 'Main menu')).toBeFocused();
    await expect(page.locator('main')).not.toHaveAttribute('inert');
});

test('a tooltip still comes after scrolling', async ({ page }) => {
    await page.goto('gallery/buttons');
    await page.getByRole('button', { name: 'Edit', exact: true }).first().hover();
    await page.evaluate(() => document.dispatchEvent(new Event('scroll')));
    await expect(page.locator('.duo-tooltip')).toHaveText('Edit');

    await page.keyboard.press('Escape');
    await page.evaluate(() => document.dispatchEvent(new Event('scroll')));
    await page.waitForTimeout(600);
    await expect(page.locator('.duo-tooltip')).toBeHidden();
});

test('tooltips show on keyboard focus and hide on Escape', async ({ page }) => {
    await page.goto('gallery/buttons');
    await button(page, 'Print').focus();
    await page.keyboard.press('Shift+Tab');
    await expect(page.locator('.duo-tooltip')).toHaveText('Edit');
    await page.keyboard.press('Escape');
    await expect(page.locator('.duo-tooltip')).toBeHidden();

    await page.goto('gallery/overlays');
    await button(page, 'Point at me').hover();
    await expect(page.locator('.duo-tooltip')).toHaveText('Counted every night');
});

test('messages can be undone, stay above dialogs, and survive a redirect', async ({ page }) => {
    await page.goto('gallery/overlays');
    await button(page, 'With undo').click();
    await button(page, 'Undo').click();
    await expect(page.getByRole('status').filter({ hasText: 'Restored' })).toBeVisible();

    await button(page, 'New client').click();
    await page.evaluate(() => window.Duo.snackbar({ message: 'Over the dialog', action: { label: 'Undo', run: () => window.Duo.snackbar('Clicked') } }));
    await button(page, 'Undo').click();
    await expect(page.locator('.duo-snackbar', { hasText: 'Clicked' })).toBeVisible();

    await page.keyboard.press('Escape');
    await expect(page.locator('body > .duo-snackbars .duo-snackbar', { hasText: 'Clicked' })).toBeVisible();
    while (await page.locator('.duo-snackbar').count()) await button(page, 'Close').first().click();
    await button(page, 'After a redirect').click();
    await expect(page.locator('.duo-snackbar')).toHaveText('Client saved');
    await button(page, 'Close').click();
    await expect(page.locator('.duo-snackbar')).toHaveCount(0);
});

test('the skip link jumps to the content', async ({ page }) => {
    await page.goto('examples/clients');
    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: 'Skip to content' })).toBeInViewport();
    await page.keyboard.press('Enter');
    await expect(page.locator('main')).toBeFocused();
});
