import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Locator, type Page } from '@playwright/test';

// Buttons, dialogs and messages that are described in PHP. See workbench/app/Livewire/EveryAction.php and ManagesClients.php.

test.use({ baseURL: 'http://127.0.0.1:8200', viewport: { width: 1280, height: 800 } });
test.describe.configure({ mode: 'parallel' });

const button = (page: Page | Locator, name: string | RegExp): Locator => page.getByRole('button', { name, exact: true });
const field = (page: Page | Locator, name: string): Locator => page.getByRole('textbox', { name });
const dialog = (page: Page, name: string | RegExp): Locator => page.getByRole('dialog', { name }).or(page.getByRole('alertdialog', { name }));
const unique = (name: string): string => `${name} ${Math.random().toString(36).slice(2, 8)}`;
const last = (page: Page): Locator => page.getByTestId('last');
const messages = (page: Page): Locator => page.locator('.duo-snackbar');
const row = (page: Page, name: string): Locator => page.locator('.duo-list-row', { hasText: name });

/** What every request to Livewire asked for from here on, and how big the answers were. */
function requests(page: Page): { sent: string; size: number }[] {
    const list: { sent: string; size: number }[] = [];
    page.on('requestfinished', async (request) => {
        if (request.method() === 'POST' && request.url().includes('update')) list.push({ sent: request.postData() ?? '', size: (await (await request.response())!.body()).length });
    });

    return list;
}

const open = (page: Page, path = 'actions/every') => page.goto(path, { waitUntil: 'networkidle' });

/** A client of this test alone, in a list with nobody else. */
async function client(page: Page, name = unique('Kemi')): Promise<string> {
    await open(page, `actions/clients?search=${encodeURIComponent(name)}`);
    await button(page, 'New client').click();
    await field(dialog(page, 'New client'), 'Name').fill(name);
    await button(dialog(page, 'New client'), 'Create').click();
    await expect(messages(page)).toContainText('Client created');
    await expect(row(page, name)).toBeVisible();

    return name;
}

/** How many dialogs darken what is behind them. */
const darkening = (page: Page): Promise<number> => page.evaluate(() => [...document.querySelectorAll('dialog')]
    .filter((one) => one.matches(':modal') && !/, 0\)$|transparent/.test(getComputedStyle(one, '::backdrop').backgroundColor)).length);

test('buttons of every look run their PHP', async ({ page }) => {
    await open(page);

    for (const name of ['Filled', 'Tonal', 'Text', 'Danger', 'Icon button', 'Link', 'Chip', 'Day', 'One']) {
        await button(page, name).click();
        await expect(last(page)).toContainText(`The last one was ${name}.`);
    }

    await expect(last(page)).toContainText('Clicks: 9.');
    await expect(button(page, 'Not for you')).toHaveAttribute('aria-disabled', 'true');
    await button(page, 'Not for you').hover({ force: true });
    await expect(page.getByRole('tooltip')).toHaveText('You don\'t have permission to do this.');
    await button(page, 'Not for you').click({ force: true });
    await expect(button(page, 'Disabled')).toBeDisabled();
    await expect(last(page)).toContainText('Clicks: 9.');
});

test('a menu of actions works with the keyboard, and asks first where it has to', async ({ page }) => {
    await open(page);
    await button(page, 'More actions').press('ArrowDown');
    await page.keyboard.press('ArrowDown');
    await expect(page.getByRole('menuitem', { name: /Share/ })).toBeFocused();
    await page.keyboard.press('Enter');
    await expect(last(page)).toContainText('The last one was Share.');

    await button(page, 'More actions').click();
    await page.getByRole('menuitem', { name: 'Remove' }).click();
    await expect(dialog(page, 'Remove')).toBeVisible();
    await button(dialog(page, 'Remove'), 'Cancel').click();
    await expect(dialog(page, 'Remove')).toHaveCount(0);
    await expect(button(page, 'More actions')).toBeFocused();
    await expect(last(page)).toContainText('The last one was Share.');
});

test('three dialogs deep: values, focus, Escape and errors stay where they belong', async ({ page }) => {
    await open(page);
    const [first, second, third] = [dialog(page, 'The first'), dialog(page, 'The second'), dialog(page, 'The third')];

    await button(page, 'Three deep').click();
    await expect(field(first, 'Name')).toBeFocused();
    await field(first, 'Name').fill('One');
    expect(await darkening(page)).toBe(1);

    await button(first, 'Open the second').click();
    await expect(field(second, 'Name')).toBeFocused();
    await field(second, 'Name').fill('Two');
    await button(second, 'Open the third').click();
    await expect(field(third, 'Name')).toBeFocused();
    expect(await darkening(page)).toBe(1);

    // Tab stays in the one on top.
    for (let step = 0; step < 6; step++) {
        await page.keyboard.press('Tab');
        expect(await page.evaluate(() => document.activeElement === document.body || !!document.activeElement?.closest('dialog[aria-label="The third"]'))).toBe(true);
    }

    // An error is only shown in the one on top.
    await button(third, 'Save the third').click();
    await expect(third.locator('.duo-field-error')).toHaveCount(1);
    await expect(page.locator('.duo-field-error')).toHaveCount(1);
    await expect(field(third, 'Name')).toBeFocused();

    // Escape closes one at a time, and the focus goes back to the button that opened it.
    await page.keyboard.press('Escape');
    await expect(third).toHaveCount(0);
    await expect(button(second, 'Open the third')).toBeFocused();
    await expect(field(second, 'Name')).toHaveValue('Two');
    expect(await darkening(page)).toBe(1);

    await button(second, 'Open the third').click();
    await field(third, 'Name').fill('Three');
    await button(third, 'Save the third').click();
    await expect(third).toHaveCount(0);
    await expect(button(second, 'Open the third')).toBeFocused();
    await expect(field(second, 'Name')).toHaveValue('Two');

    await button(second, 'Save the second').click();
    await expect(second).toHaveCount(0);
    await expect(field(first, 'Name')).toHaveValue('One');
    await expect(button(first, 'Open the second')).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(first).toHaveCount(0);
    await expect(button(page, 'Three deep')).toBeFocused();
    expect(await darkening(page)).toBe(0);
    await expect(last(page)).toContainText('Clicks: 2. The last one was Open the second.');
});

test('a double click does something once', async ({ page }) => {
    await open(page);
    await button(page, 'Filled').dblclick();
    await expect(last(page)).toContainText('Clicks: 1.');

    await button(page, 'Ask first').dblclick();
    await expect(page.locator('dialog[open]')).toHaveCount(1);
    await button(page.locator('dialog[open]'), 'Ask first').dblclick();
    await expect(page.locator('dialog[open]')).toHaveCount(0);
    await expect(last(page)).toContainText('Clicks: 2.');

    // Someone who holds Enter means it once.
    await button(page, 'Tonal').focus();
    await page.keyboard.down('Enter');
    for (let time = 0; time < 10; time++) await page.keyboard.down('Enter');
    await page.keyboard.up('Enter');
    await expect(last(page)).toContainText('The last one was Tonal.');
    await page.waitForTimeout(400);
    await expect(last(page)).toContainText('Clicks: 3.');
});

test('a form in a dialog goes in steps, at the side or over the whole screen', async ({ page }) => {
    await open(page);
    await button(page, 'In steps').click();
    const steps = dialog(page, 'In steps');
    await button(steps, 'Next').click();
    await expect(steps.locator('.duo-field-error')).toBeVisible();
    await field(steps, 'Name').fill('Bola');
    await button(steps, 'Next').click();
    await steps.getByRole('combobox', { name: 'Day' }).selectOption('Tuesday');
    await button(steps, 'In steps').click();
    await expect(steps).toHaveCount(0);
    await expect(last(page)).toContainText('The last one was In steps.');

    for (const name of ['At the side', 'From below', 'Full screen', 'Only to read']) {
        await button(page, name).click();
        await expect(dialog(page, name)).toBeVisible();
        await page.keyboard.press('Escape');
        await expect(dialog(page, name)).toHaveCount(0);
        await expect(button(page, name)).toBeFocused();
    }
});

test('opening a dialog is a small request', async ({ page }) => {
    await open(page);
    const all = requests(page);
    await button(page, 'With fields').click();
    await expect(dialog(page, 'With fields')).toBeVisible();
    await expect.poll(() => all.length).toBe(1);
    expect(all[0]!.size).toBeLessThan(15_000);
});

test('buttons in a form change its fields', async ({ page }) => {
    await open(page);
    await button(page, 'Generate').click();
    await expect(field(page, 'Code')).toHaveValue('DUO-1234');
    await button(page, 'Take blue').click();
    await expect(page.getByRole('combobox', { name: 'Colour' })).toHaveValue('blue');
    await button(page, 'Help').click();
    await expect(last(page)).toContainText('The last one was Help.');
    await expect(field(page, 'Code')).toHaveValue('DUO-1234');
});

test('keys press buttons, but not while someone types or behind a dialog', async ({ page }) => {
    await open(page);
    await page.keyboard.press('ControlOrMeta+k');
    await expect(last(page)).toContainText('The last one was Refresh.');
    await page.keyboard.press('p');
    await expect(last(page)).toContainText('The last one was Print.');

    await field(page, 'Code').pressSequentially('pp');
    await button(page, 'Only to read').click();
    await expect(dialog(page, 'Only to read')).toBeVisible();
    await page.keyboard.press('p');
    await page.keyboard.press('ControlOrMeta+k');
    await page.keyboard.press('Escape');
    await expect(dialog(page, 'Only to read')).toHaveCount(0);
    await expect(last(page)).toContainText('Clicks: 2.');
});

test('messages have a tone, buttons and a time, and survive a redirect', async ({ page }) => {
    await open(page);
    await button(page, 'Warning').click();
    await expect(messages(page)).toContainText('There is room for 3 more clients.');
    await expect(messages(page)).toHaveClass(/is-warning/);
    await button(messages(page), 'Close').click();
    await expect(messages(page)).toHaveCount(0);

    await page.evaluate(() => addEventListener('told', (event) => { document.title = (event as CustomEvent).detail.who; }));
    await button(page, 'With two buttons').click();
    await expect(messages(page).getByRole('link', { name: 'See' })).toHaveAttribute('href', /gallery\/overlays$/);
    await button(messages(page), 'Tell them').click();
    await expect(page).toHaveTitle('Ngozi');
    await expect(messages(page)).toHaveCount(0);

    await button(page, 'After a redirect').click();
    await expect(messages(page)).toContainText('You came back');
    await page.reload();
    await expect(messages(page)).toHaveCount(0);
});

test('a message is above an open dialog', async ({ page }) => {
    await open(page);
    await button(page, 'Only to read').click();
    await expect(dialog(page, 'Only to read')).toBeVisible();
    await page.evaluate(() => window.Duo.snackbar({ message: 'Look', action: { label: 'Do it', run: () => { document.title = 'Done'; } } }));
    await button(messages(page), 'Do it').click();
    await expect(page).toHaveTitle('Done');
    await expect(dialog(page, 'Only to read')).toBeVisible();
});

for (const [device, width, height] of [['phone', 375, 700], ['laptop', 1280, 560]] as const) {
    test(`messages leave the buttons of a dialog free on a ${device}`, async ({ page }) => {
        await page.setViewportSize({ width, height });
        await open(page);
        await page.evaluate(() => window.Duo.snackbar({ message: 'Before', seconds: 0 }));
        await button(page, 'With fields').click();
        await page.evaluate(() => ['One', 'Two'].forEach((message) => window.Duo.snackbar({ message, seconds: 0 })));

        await expect(messages(page)).toHaveCount(3);
        for (const message of await messages(page).all()) await expect(message).toBeInViewport({ ratio: 1 });

        // Playwright refuses to click something that is covered.
        await button(dialog(page, 'With fields'), 'Cancel').click();
        await expect(dialog(page, 'With fields')).toHaveCount(0);
        await expect(page.locator('.duo-snackbars')).not.toHaveClass(/is-top/);
    });
}

test('a new client, with a new doctor and their title, without leaving the page', async ({ page }) => {
    const name = unique('Bisi');
    const surname = unique('Okon');
    await open(page, `actions/clients?search=${encodeURIComponent(name)}`);
    await page.keyboard.press('n');
    const made = dialog(page, 'New client');
    await field(made, 'Name').fill(name);

    await button(made, 'New doctor').click();
    const doctor = dialog(page, 'New doctor');
    await field(doctor, 'Name of the doctor').fill(surname);
    await button(doctor, 'Add a title').click();
    await dialog(page, 'Add a title').getByRole('radio', { name: 'Prof' }).check();
    await button(dialog(page, 'Add a title'), 'Use this title').click();
    await expect(field(doctor, 'Name of the doctor')).toHaveValue(`Prof ${surname}`);
    await button(doctor, 'Create').click();
    await expect(doctor).toHaveCount(0);

    await expect(field(made, 'Name')).toHaveValue(name);
    await expect(button(made, /^Doctor/)).toContainText(`Prof ${surname}`);

    // The one that was chosen can be changed from here.
    await button(made, 'Edit doctor').click();
    await field(dialog(page, 'Edit doctor'), 'Name of the doctor').fill(`Dr ${surname}`);
    await button(dialog(page, 'Edit doctor'), 'Save').click();
    await expect(button(made, /^Doctor/)).toContainText(`Dr ${surname}`);

    // "Create and start another" keeps the doctor and empties the rest.
    await button(made, 'Create and start another').click();
    await expect(messages(page).last()).toContainText('Client created');
    await expect(field(made, 'Name')).toHaveValue('');
    await expect(field(made, 'Name')).toBeFocused();
    await expect(button(made, /^Doctor/)).toContainText(`Dr ${surname}`);
    await button(made, 'Cancel').click();
    await expect(row(page, name)).toContainText(`Dr ${surname}`);
});

test('a client is viewed, changed, copied, deleted and brought back', async ({ page }) => {
    const name = await client(page);
    const choose = async (what: string) => {
        await row(page, name).first().getByRole('button', { name: `Actions for ${name}` }).click();
        await page.getByRole('menuitem', { name: what }).click();
    };

    await choose('View');
    await expect(field(page.locator('dialog[open]'), 'Name')).toHaveAttribute('readonly');
    await page.keyboard.press('Escape');
    await expect(page.locator('dialog[open]')).toHaveCount(0);

    await choose('Edit');
    await field(page.locator('dialog[open]'), 'Notes').fill('Comes in on Tuesdays.');
    await button(page.locator('dialog[open]'), 'Save').click();
    await expect(messages(page).last()).toContainText('Changes saved');

    await choose('Make a copy');
    await field(page.locator('dialog[open]'), 'Name').fill(`${name} 2`);
    await page.locator('dialog[open] .duo-dialog-actions button').last().click();
    await expect(row(page, `${name} 2`)).toBeVisible();

    await row(page, `${name} 2`).getByRole('button', { name: `Actions for ${name} 2` }).click();
    await page.getByRole('menuitem', { name: 'Delete', exact: true }).click();
    await button(page.locator('dialog[open]'), 'Delete').click();
    await expect(row(page, `${name} 2`)).toHaveCount(0);
    await button(messages(page).last(), 'Undo').click();
    await expect(row(page, `${name} 2`)).toBeVisible();
    await expect(messages(page).last()).toContainText('Restored');
});

test('a simple change shows at once, and is taken back if the server fails', async ({ page }) => {
    const fine = await client(page);
    const star = button(row(page, fine), 'Star');
    await page.route('**/update', async (route) => { await new Promise((done) => setTimeout(done, 700)); await route.continue(); });
    await star.click();
    await expect(star).toHaveAttribute('aria-pressed', 'true', { timeout: 400 });
    await page.waitForResponse('**/update');
    await expect(star).toHaveAttribute('aria-pressed', 'true');
    await page.reload({ waitUntil: 'networkidle' });
    await expect(star).toHaveAttribute('aria-pressed', 'true');

    await button(row(page, fine), 'Archive').click();
    await expect(row(page, fine)).toBeHidden({ timeout: 400 });
    await expect(messages(page)).toContainText(`${fine} archived`);
    await page.unroute('**/update');

    const broken = await client(page, unique('Broken'));
    await button(row(page, broken), 'Star').click();
    await expect(messages(page).last()).toContainText('nothing has changed');
    await expect(button(row(page, broken), 'Star')).toHaveAttribute('aria-pressed', 'false');
});

test('an address can open a dialog', async ({ page }) => {
    const name = await client(page);
    const id = (await row(page, name).getAttribute('wire:key'))!.replace('client-', '');
    await open(page, `actions/clients?action=editClient&record=${id}&search=${encodeURIComponent(name)}`);
    const edit = page.locator('dialog[open]');
    await expect(field(edit, 'Name')).toHaveValue(name);
    await button(edit, 'Cancel').click();
    await expect(edit).toHaveCount(0);
    await expect.poll(() => new URL(page.url()).searchParams.toString()).toBe(new URLSearchParams({ search: name }).toString());

    await open(page, 'actions/clients?action=create');
    await expect(dialog(page, 'New client')).toBeVisible();
    await page.goto('actions/clients?action=nonsense');
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Clients');
    await expect(page.locator('dialog[open]')).toHaveCount(0);
});

for (const [theme, width, dir] of [['light', 1280, 'ltr'], ['dark', 375, 'rtl']] as const) {
    test(`open dialogs have no accessibility violations (${theme}, ${width}px, ${dir})`, async ({ page }) => {
        // Five complete checks, one after the other.
        test.slow();
        await page.setViewportSize({ width, height: 800 });
        const check = async () => expect((await new AxeBuilder({ page }).analyze()).violations.map((violation) => [violation.id, violation.nodes.map((node) => `${node.target} ${node.failureSummary}`)])).toEqual([]);
        await open(page, `actions/every?theme=${theme}&dir=${dir}`);

        for (const name of ['Ask first', 'In steps', 'At the side', 'From below']) {
            await button(page, name).click();
            await expect(page.locator('dialog[open]')).toBeVisible();
            await page.waitForTimeout(350);
            await check();
            expect(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(0);
            await page.keyboard.press('Escape');
            await expect(page.locator('dialog[open]')).toHaveCount(0);
        }

        await button(page, 'Three deep').click();
        await button(page, 'Open the second').click();
        await button(page, 'With two buttons').count();
        await expect(page.locator('dialog[open]')).toHaveCount(2);
        await page.waitForTimeout(350);
        await check();
    });
}
