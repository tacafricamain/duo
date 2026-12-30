import { expect, test, type Locator, type Page } from '@playwright/test';

// Tables that are described in PHP. See workbench/app/ManagesVisits.php and workbench/app/Livewire/EveryTable.php.

test.use({ baseURL: 'http://127.0.0.1:8200', viewport: { width: 1280, height: 900 } });
test.describe.configure({ mode: 'parallel' });

const button = (page: Page | Locator, name: string | RegExp): Locator => page.getByRole('button', { name, exact: true });
const dialog = (page: Page, name: string | RegExp): Locator => page.getByRole('dialog', { name }).or(page.getByRole('alertdialog', { name }));
const unique = (name: string): string => `${name} ${Math.random().toString(36).slice(2, 8)}`;
const messages = (page: Page): Locator => page.locator('.duo-snackbar');
const rows = (page: Page | Locator): Locator => page.locator('tr[data-duo-key]');
const row = (page: Page | Locator, name: string): Locator => page.locator('tr[data-duo-key]', { hasText: name });
const search = (page: Page | Locator): Locator => page.getByRole('searchbox', { name: 'Search visits' });
const bar = (page: Page): Locator => page.getByRole('region', { name: 'Selected visits' });
const pick = (page: Page | Locator, name: string): Locator => page.getByRole('checkbox', { name: `Select ${name}` });
/** One of the tables on the page with every table. */
const table = (page: Page, name: string): Locator => page.locator(`[data-duo-table="${name}"]`);
const heading = (page: Page | Locator, name: string): Locator => page.getByRole('columnheader', { name });

const open = (page: Page, path = 'tables/visits') => page.goto(path, { waitUntil: 'networkidle' });

/** The status of the reply after a record or a column is moved. Other tables on the page ask for things too. */
const savedMove = async (page: Page): Promise<number> => (await page.waitForResponse((response) => response.request().postData()?.includes('"method":"moveDuo') ?? false)).status();

/** Drags with the mouse until it is there, and doesn't let go. The rows move out of the way slowly, so the mouse keeps moving, as a hand does. */
async function drag(page: Page, handle: Locator, target: Locator, isThere: () => Promise<void>): Promise<void> {
    const from = (await handle.boundingBox())!;
    const to = (await target.boundingBox())!;
    await page.mouse.move(from.x + 10, from.y + 10);
    await page.mouse.down();
    await page.mouse.move(from.x + 10, from.y - 10, { steps: 5 });
    await expect(async () => {
        await page.mouse.move(to.x + 10, to.y + 8, { steps: 3 });
        await page.mouse.move(to.x + 10, to.y + 2, { steps: 3 });
        await isThere();
    }).toPass({ timeout: 5000 });
}

/** Visits of this test alone. The name they share is in the search field afterwards. */
async function visits(page: Page, names: string[]): Promise<string> {
    const shared = unique('Test');
    await open(page);

    for (const name of names) {
        await button(page, 'New visit').click();
        await dialog(page, 'New visit').getByRole('textbox', { name: 'Client' }).fill(`${name} ${shared}`);
        await button(dialog(page, 'New visit'), 'Create').click();
        await expect(dialog(page, 'New visit')).toHaveCount(0);
    }

    await search(page).fill(shared);
    await expect(rows(page)).toHaveCount(names.length);

    return shared;
}

test('searching, sorting and turning the page only ask for the records, and are in the address', async ({ page }) => {
    const replies: { url: string; size: number }[] = [];
    page.on('requestfinished', async (request) => {
        if (request.method() === 'POST') replies.push({ url: request.url(), size: (await (await request.response())!.body()).length });
    });
    await open(page);
    await expect(rows(page)).toHaveCount(10);
    await expect(page.locator('.duo-pagination')).toContainText(/1–10 of \d+/);

    await search(page).fill('okafor');
    await expect(page.locator('.duo-pagination')).toContainText('1–10 of 12');
    await expect(page).toHaveURL(/search=okafor/);
    await expect(search(page)).toBeFocused();

    await button(page, 'Client').click();
    await expect(heading(page, 'Client')).toHaveAttribute('aria-sort', 'ascending');
    await expect(rows(page).first()).toContainText('Amara Okafor');
    await button(page, 'Client').click();
    await expect(heading(page, 'Client')).toHaveAttribute('aria-sort', 'descending');
    await expect(rows(page).first()).toContainText('Ẹniọlá Okafor');

    await button(page, 'Page 2').click();
    await expect(rows(page)).toHaveCount(2);
    await expect(page).toHaveURL(/page=2/);
    await expect(button(page, 'Page 2')).toHaveAttribute('aria-current', 'page');

    // Only the records come back, not the page around them.
    expect(replies.length).toBeLessThanOrEqual(5);
    expect(Math.max(...replies.map(({ size }) => size))).toBeLessThan(80_000);

    await page.reload({ waitUntil: 'networkidle' });
    await expect(rows(page)).toHaveCount(2);
    await expect(search(page)).toHaveValue('okafor');
});

test('the next page starts at the top', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 500 });
    await open(page);
    await button(page, 'Next page').scrollIntoViewIfNeeded();
    await button(page, 'Next page').click();
    await expect(page.locator('.duo-pagination')).toContainText(/11–20 of/);
    await expect(page.locator('.duo-records-tools')).toBeInViewport();
});

test('filters are in a sheet, and what is chosen is above the table', async ({ page }) => {
    await open(page);
    await button(page, 'Filters').click();
    const sheet = dialog(page, 'Filters');
    await sheet.getByRole('combobox', { name: 'Paid' }).selectOption('Yes');
    // Every third of the sixty.
    await button(sheet, 'Show 20').click();

    await expect(sheet).toBeHidden();
    await expect(page.locator('.duo-pagination')).toContainText('1–10 of 20');
    await expect(page.locator('.duo-records-chips')).toContainText('Paid: Yes');
    await expect(button(page, 'Filters, 1 on')).toBeVisible();

    await button(page, /Remove Paid/).click();
    await expect(page.locator('.duo-records-chips')).toHaveCount(0);
    await expect(page.locator('.duo-pagination')).not.toContainText('of 20');
});

test('filters above the table wait for a button', async ({ page }) => {
    await open(page, 'tables/every');
    const grouped = table(page, 'grouped');
    await expect(grouped.locator('.duo-row-group').first()).toContainText('In the waiting room');
    await grouped.getByRole('combobox', { name: 'Status' }).selectOption('Done');
    await page.waitForTimeout(300);
    await expect(grouped.locator('.duo-row-group').first()).toContainText('In the waiting room');
    await button(grouped, 'Show results').click();
    await expect(grouped.locator('.duo-row-group').first()).toContainText('Done');
});

test('a few filters open at their button', async ({ page }) => {
    await open(page, 'tables/every');
    const cards = table(page, 'cards');
    await button(cards, 'Filters').click();
    // It rises while it opens, so measure once it stands still.
    await dialog(page, 'Filters').first().evaluate((one) => Promise.all(one.getAnimations().map((animation) => animation.finished)));
    const [from, box] = [await button(cards, 'Filters').boundingBox(), await dialog(page, 'Filters').first().boundingBox()];
    expect(Math.abs(box!.y - from!.y - from!.height)).toBeLessThan(8);
    expect(Math.abs(box!.x + box!.width - from!.x - from!.width)).toBeLessThan(8);
    await dialog(page, 'Filters').first().getByText('Unpaid').click();
    await expect(cards.locator('.duo-records-chips')).toContainText('Unpaid');
    // Still there, and still in the same place.
    expect((await dialog(page, 'Filters').first().boundingBox())!.x).toBe(box!.x);
    await page.keyboard.press('Escape');
    await expect(button(cards, 'Filters, 1 on')).toBeFocused();
});

test('people select records with a click, with Shift, a whole page, or all of them', async ({ page }) => {
    await open(page, 'tables/visits?search=okafor');
    await expect(bar(page)).toBeHidden();
    await pick(page, 'Tunde Okafor').check();
    await expect(bar(page)).toContainText('1 selected');
    await pick(page, 'Yusuf Okafor').click({ modifiers: ['Shift'] });
    await expect(bar(page)).toContainText('4 selected');
    await expect(pick(page, 'Amara Okafor')).toBeChecked();

    const whole = page.getByRole('checkbox', { name: 'Select all on this page' }).first();
    expect(await whole.evaluate((box: HTMLInputElement) => box.indeterminate)).toBe(true);
    await whole.click();
    await expect(bar(page)).toContainText('10 selected');

    // They stay selected on the next page.
    await button(page, 'Next page').click();
    await expect(page.locator('.duo-pagination')).toContainText('11–12');
    await expect(bar(page)).toContainText('10 selected');
    await expect(whole).not.toBeChecked();
    await button(page, 'Previous page').click();
    await expect(whole).toBeChecked();

    await button(bar(page), 'Select all 12').click();
    await expect(bar(page)).toContainText('12 selected');
    await pick(page, 'Tunde Okafor').uncheck();
    await expect(bar(page)).toContainText('11 selected');

    await button(bar(page), 'Clear the selection').click();
    await expect(bar(page)).toBeHidden();
    await expect(search(page)).toBeFocused();
});

test('another search starts a new selection', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 800 });
    await open(page);
    await page.locator('label.duo-choice', { hasText: 'Select all on this page' }).click();
    await expect(bar(page)).toContainText('10 selected');
    await search(page).fill('bakare');
    await expect(rows(page).first()).toContainText('Bakare');
    await expect(bar(page)).toBeHidden();
});

test('something is done to all that are selected, and can be undone', async ({ page }) => {
    const shared = await visits(page, ['Ada', 'Bola', 'Chidi']);
    await pick(page, `Ada ${shared}`).check();
    await pick(page, `Chidi ${shared}`).check();
    await button(bar(page), 'Arrived').click();
    await expect(messages(page).last()).toContainText('Done for 2 visits');
    await expect(bar(page)).toBeHidden();
    await expect(row(page, 'Ada')).toContainText('In the waiting room');
    await expect(row(page, 'Bola')).toContainText('Planned');
    await expect(pick(page, `Ada ${shared}`)).not.toBeChecked();

    await pick(page, `Ada ${shared}`).check();
    await pick(page, `Bola ${shared}`).check();
    await button(bar(page), 'Delete').click();
    await expect(dialog(page, 'Delete 2 visits?')).toBeVisible();
    await button(dialog(page, 'Delete 2 visits?'), 'Delete').click();
    await expect(rows(page)).toHaveCount(1);
    await button(messages(page).last(), 'Undo').click();
    await expect(rows(page)).toHaveCount(3);
});

test('a click on a record opens it, and its menu has the rest', async ({ page }) => {
    const shared = await visits(page, ['Dayo']);
    // Anywhere in the row that isn't a button itself.
    await row(page, 'Dayo').locator('td.is-status').click({ force: true });
    await expect(page.getByRole('dialog')).toBeVisible();
    await expect(page.getByRole('dialog').getByRole('textbox', { name: 'Client' })).toHaveValue(`Dayo ${shared}`);
    await page.keyboard.press('Escape');
    await button(page, `Actions for Dayo ${shared}`).click();
    await page.getByRole('menuitem', { name: 'Edit' }).click();
    await dialog(page, /Edit/).getByRole('textbox', { name: 'Client' }).fill(`Efe ${shared}`);
    await button(dialog(page, /Edit/), 'Save').click();
    await expect(row(page, `Efe ${shared}`)).toBeVisible();
    await expect(search(page)).toHaveValue(shared);
});

test('a cell saves itself, says what is wrong, and goes back if the server fails', async ({ page }) => {
    await open(page, 'tables/every');
    const changed = table(page, 'changed');
    const room = changed.getByRole('textbox', { name: 'Room of Peter Okafor' });
    const next = changed.getByRole('textbox', { name: 'Room of Ngozi Bakare' });

    await room.fill('');
    await room.press('Tab');
    await expect(changed.getByRole('alert')).toContainText('required');
    await expect(room).toHaveAttribute('aria-invalid', 'true');

    // As in a spreadsheet: Enter goes down.
    await room.fill('Lab');
    await room.press('Enter');
    await expect(next).toBeFocused();
    await expect(changed.getByRole('alert')).toHaveCount(0);
    await expect(room).not.toHaveAttribute('aria-invalid', 'true');

    await next.fill('Nothing');
    await next.press('Escape');
    await expect(next).toHaveValue('Room 1');

    const paid = changed.getByRole('switch', { name: 'Paid of Peter Okafor' });
    await paid.click();
    await expect(paid).not.toHaveAttribute('aria-busy', 'true');
    await page.reload({ waitUntil: 'networkidle' });
    await expect(room).toHaveValue('Lab');
    await expect(paid).toBeChecked();
    // Also in the other table on the page.
    await expect(row(table(page, 'shown'), 'Peter Okafor').getByText('Yes')).toBeAttached();

    await page.route('**/update', (route) => route.abort());
    await paid.click();
    await expect(paid).toBeChecked();
    await room.fill('Never');
    await room.press('Tab');
    await expect(room).toHaveValue('Lab');
});

test('people choose their columns, and find them again', async ({ page }) => {
    await open(page);
    await expect(heading(page, 'Phone')).toHaveCount(0);
    await button(page, 'Columns').click();
    const sheet = dialog(page, 'Columns');
    await sheet.getByRole('checkbox', { name: 'Phone' }).check();
    await expect(page.locator('th', { hasText: 'Phone' })).toHaveCount(1);
    await expect(sheet).toBeVisible();

    const handle = button(sheet, /^Move Status/);
    await handle.press('ArrowUp');
    await expect(handle).toBeFocused();
    await expect(page.locator('[data-duo-moved]')).toHaveText('Status is now number 3 of 8');
    await expect(page.locator('thead th').nth(2)).toHaveText('Status');

    const dropped = savedMove(page);
    const moves = sheet.getByRole('button', { name: /^Move / });
    await drag(page, handle, moves.nth(1), async () => expect(await moves.nth(1).getAttribute('aria-label')).toMatch(/^Move Status/));
    await page.mouse.up();
    expect(await dropped).toBe(200);
    await expect(page.locator('thead th').nth(1)).toHaveText('Status');
    await page.keyboard.press('Escape');

    await page.reload({ waitUntil: 'networkidle' });
    await expect(heading(page, 'Phone')).toBeVisible();
    await expect(page.locator('thead th').nth(1)).toHaveText('Status');
});

test('groups fold, and stay that way', async ({ page }) => {
    await open(page);
    await button(page, 'Group by').click();
    await page.getByRole('menuitemradio', { name: 'Status' }).click();
    const group = page.locator('.duo-row-group', { hasText: 'In the waiting room' });
    await expect(group).toContainText('Total');
    const fold = group.getByRole('button');
    await fold.click();
    await expect(fold).toHaveAttribute('aria-expanded', 'false');
    await expect(rows(page).first()).toBeHidden();
    await button(page, 'Next page').click();
    await expect(page.locator('.duo-pagination')).toContainText('11–20');
    await button(page, 'Previous page').click();
    await expect(page.locator('.duo-pagination')).toContainText('1–10');
    await expect(rows(page).first()).toBeHidden();
    await fold.click();
    await expect(rows(page).first()).toBeVisible();
});

test('the arrow shows more about a record, and an update leaves it open', async ({ page }) => {
    await open(page);
    const arrow = button(page, 'More about Ngozi Okafor');
    await arrow.click();
    await expect(arrow).toHaveAttribute('aria-expanded', 'true');
    await expect(page.getByText('Prefers mornings').first()).toBeVisible();
    await button(page, 'Starts').click();
    await expect(heading(page, 'Starts')).toHaveAttribute('aria-sort', 'descending');
    await button(page, 'Starts').click();
    await expect(heading(page, 'Starts')).toHaveAttribute('aria-sort', 'ascending');
    await expect(rows(page).first()).toContainText('Ngozi Okafor');
});

test.describe('an order of their own', () => {
    // These change the same records, so one after the other.
    test.describe.configure({ mode: 'default' });

    test('records are put in order with the arrow keys and with the mouse', async ({ page }) => {
        await open(page, 'tables/every');
        const line = table(page, 'line');
        const names = (): Promise<string[]> => line.locator('tr[data-duo-key] th').allTextContents();
        const [first, second, third] = await names();

        await button(line, 'Change the order').click();
        const handle = button(line, new RegExp(`^Move ${first}`));
        const moved = savedMove(page);
        await handle.press('ArrowDown');
        await expect.poll(names).toEqual([second, first, third, expect.anything()]);
        await expect(handle).toBeFocused();
        await expect(line.locator('[data-duo-moved]')).toHaveText(`${first} is now number 2 of 4`);

        expect(await moved).toBe(200);
        const dropped = savedMove(page);
        await drag(page, button(line, new RegExp(`^Move ${third}`)), button(line, new RegExp(`^Move ${second}`)), async () => expect((await names())[0]).toBe(third));
        await page.mouse.up();
        expect(await dropped).toBe(200);
        await button(line, 'Done').click();
        await page.reload({ waitUntil: 'networkidle' });
        expect(await names()).toEqual([third, second, first, expect.anything()]);
    });

    test('a record can be dragged while the one before it is still being saved', async ({ page }) => {
        await open(page, 'tables/every');
        const line = table(page, 'line');
        const names = (): Promise<string[]> => line.locator('tr[data-duo-key] th').allTextContents();
        const [first, second, third, fourth] = (await names()) as [string, string, string, string];
        await button(line, 'Change the order').click();
        const handle = (name: string): Locator => button(line, new RegExp(`^Move ${name}`));
        await expect(handle(first)).toBeVisible();

        // The answer to the first one comes in the middle of dragging the second.
        let answer = (): void => {};
        const wait = new Promise<void>((done) => { answer = done; });
        await page.route('**/update', async (route) => { await wait; await route.continue(); }, { times: 1 });
        const moved = savedMove(page);
        await handle(first).press('ArrowDown');
        await expect.poll(names).toEqual([second, first, third, fourth]);

        await drag(page, handle(third), handle(second), async () => expect(await names()).toEqual([third, second, first, fourth]));
        answer();
        expect(await moved).toBe(200);
        await page.waitForTimeout(300);
        expect(await names()).toEqual([third, second, first, fourth]);

        const dropped = savedMove(page);
        await page.mouse.up();
        expect(await dropped).toBe(200);
        await page.waitForLoadState('networkidle');
        expect(await names()).toEqual([third, second, first, fourth]);
        await page.reload({ waitUntil: 'networkidle' });
        expect(await names()).toEqual([third, second, first, fourth]);
    });
});

test('a slow table comes after the page, and an array can be searched', async ({ page }) => {
    await page.goto('tables/every', { waitUntil: 'commit' });
    await expect(rows(table(page, 'later'))).toHaveCount(5);
    const rooms = table(page, 'rooms');
    await rooms.getByRole('searchbox').fill('iro');
    await expect(rows(rooms)).toHaveCount(1);
    await expect(rows(rooms)).toContainText('Iroko');
    await rooms.getByRole('searchbox').fill('nowhere');
    await expect(rooms).toContainText('Nothing found');
    await button(rooms, 'Clear all').click();
    await expect(rows(rooms)).toHaveCount(3);
});

test('numbers and dates read the right way round in a language that is written from right to left', async ({ page }) => {
    for (const width of [1280, 375]) {
        await page.setViewportSize({ width, height: 900 });
        await open(page, 'tables/visits?dir=rtl');
        await button(page, 'More about Tunde Okafor').click();

        for (const [text, place] of [['0803 555 1237', page.locator('.duo-row-details:visible .duo-cell-copy')], ['2 Mar 2026, 10:30', row(page, 'Tunde Okafor').getByText('2 Mar 2026')]] as const) {
            const [first, last] = await place.evaluate((element, whole) => {
                const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT);
                let node = walker.nextNode() as Text;
                while (!node.data.includes(whole)) node = walker.nextNode() as Text;
                const from = node.data.indexOf(whole);
                const at = (index: number): number => { const range = document.createRange(); range.setStart(node, index); range.setEnd(node, index + 1); return range.getBoundingClientRect().x; };

                return [at(from), at(from + whole.length - 1)];
            }, text);
            expect(first, `${text} at ${width}`).toBeLessThan(last!);
        }
    }
});

test('a table in a form does its own work, and leaves the form alone', async ({ page }) => {
    await open(page, 'tables/doctor/1');
    const table = page.locator('[data-duo-table=visits]');
    await expect(table.locator('tr[data-duo-key]')).toHaveCount(5);

    await page.getByRole('searchbox', { name: 'Search visits' }).fill('okafor');
    await page.getByRole('searchbox', { name: 'Search visits' }).press('Enter');
    await expect(table.locator('tr[data-duo-key]').first()).toContainText('Okafor');
    await expect(table.locator('tr[data-duo-key]').filter({ hasNotText: 'Okafor' })).toHaveCount(0);

    // Not one of those in the waiting line, because other tests put them in order at the same time.
    const room = table.getByRole('textbox', { name: 'Room of Chidera Okafor' });
    const name = unique('Room');
    const saved = page.waitForResponse((response) => response.request().postData()?.includes('saveDuoCell') ?? false);
    await room.fill(name);
    await room.press('Enter');
    expect((await saved).status()).toBe(200);
    await expect(page.getByText('Saved 0 times')).toBeVisible();

    await page.getByRole('tab', { name: 'Details' }).click();
    await page.getByRole('textbox', { name: 'Name' }).press('Enter');
    await expect(page.getByText('Saved 1 times')).toBeVisible();
    await page.getByRole('tab', { name: 'Visits' }).click();
    await expect(room).toHaveValue(name);
});

test('a text can be copied', async ({ page, context }) => {
    await context.grantPermissions(['clipboard-read', 'clipboard-write']);
    await open(page, 'tables/every');
    await row(table(page, 'shown'), 'Grace Okafor').hover();
    await button(row(table(page, 'shown'), 'Grace Okafor'), 'Copy Email').click();
    await expect(messages(page)).toContainText('Copied');
    expect(await page.evaluate(() => navigator.clipboard.readText())).toBe('grace.okafor@example.com');
});

test('a page of a panel with a table needs no view', async ({ page }) => {
    await page.goto('admin/visits', { waitUntil: 'networkidle' });
    await page.getByRole('textbox', { name: 'Email' }).fill('ada@example.com');
    await page.getByLabel('Password', { exact: true }).fill('only-for-the-demo');
    await button(page, 'Sign in').click();
    await expect(page.getByRole('heading', { name: 'Visits', level: 1 })).toBeVisible();
    await expect(rows(page)).toHaveCount(10);
});

test.describe('on a phone', () => {
    test.use({ viewport: { width: 320, height: 700 }, hasTouch: true, isMobile: true });

    test('everything about a record can be reached', async ({ page }) => {
        await open(page);
        await expect(rows(page).first().getByText('2 Mar 2026, 09:00')).toBeHidden();
        await button(page, 'More about Ngozi Okafor').tap();
        await expect(rows(page).first().getByText('2 Mar 2026, 09:00')).toBeVisible();
        await expect(page.getByRole('switch', { name: 'Paid of Ngozi Okafor' })).toBeVisible();
        await expect(page.getByText('Prefers mornings').first()).toBeVisible();
        await expect(button(page, 'Actions for Ngozi Okafor')).toBeInViewport();
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(320);

        // In a list without a heading for each column, sorting is in a menu.
        await open(page, 'tables/visits?search=okafor');
        await button(page, /^Sort by/).tap();
        await page.getByRole('menuitemradio', { name: 'Client' }).tap();
        await expect(rows(page).first()).toContainText('Amara Okafor');
        await expect(button(page, 'Sort by: Client, low to high')).toBeVisible();
    });

    const press = async (page: Page, name: string, long: boolean): Promise<void> => {
        const box = (await row(page, name).locator('.is-status').boundingBox())!;
        const session = await page.context().newCDPSession(page);
        const at = [{ x: box.x + box.width + 20 > 200 ? box.x + 5 : box.x + box.width + 20, y: box.y + box.height / 2 }];
        await session.send('Input.dispatchTouchEvent', { type: 'touchStart', touchPoints: at });
        await page.waitForTimeout(long ? 700 : 30);
        await session.send('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] });
    };

    test('taps select as well when they are quick, whichever script came first', async ({ page }) => {
        // The script with the check for double clicks is there before the one of tables.
        await page.route(/\/parts\/table-/, async (route) => { await new Promise((done) => setTimeout(done, 500)); await route.continue(); });
        await open(page);
        await press(page, 'Ngozi Okafor', true);
        await expect(bar(page)).toContainText('1 selected');
        await press(page, 'Tunde Okafor', false);
        await press(page, 'Tunde Okafor', false);
        await press(page, 'Ngozi Okafor', false);
        await expect(bar(page)).toBeHidden();
        await expect(page.getByRole('dialog')).toHaveCount(0);
    });

    test('a finger that stays also selects when the phone is too busy for the timer', async ({ page }) => {
        await page.addInitScript(() => {
            const later = window.setTimeout.bind(window);
            window.setTimeout = ((run: () => void, after?: number) => later(run, after === 450 ? 60_000 : after)) as typeof window.setTimeout;
        });
        await open(page);
        await press(page, 'Ngozi Okafor', true);
        await expect(bar(page)).toContainText('1 selected');
        await expect(page.getByRole('dialog')).toHaveCount(0);
    });

    test('a finger that stays on a record selects it, and then taps select more', async ({ page }) => {
        await open(page);
        await press(page, 'Ngozi Okafor', true);
        await expect(bar(page)).toContainText('1 selected');
        await press(page, 'Tunde Okafor', false);
        await expect(bar(page)).toContainText('2 selected');
        await expect(page.getByRole('dialog')).toHaveCount(0);
        await press(page, 'Ngozi Okafor', false);
        await expect(bar(page)).toContainText('1 selected');

        // The bar is where the name of the app was, and all of its buttons can be reached.
        expect((await bar(page).boundingBox())!.y).toBe(0);
        await button(bar(page), 'Delete').tap();
        await expect(dialog(page, 'Delete 1 visit?')).toBeVisible();
        await button(dialog(page, 'Delete 1 visit?'), 'Cancel').tap();
        await button(bar(page), 'Clear the selection').tap();
        await expect(bar(page)).toBeHidden();
    });

    test('filters open from the bottom, also those that are above the table elsewhere', async ({ page }) => {
        await open(page);
        await button(page, 'Filters').tap();
        const sheet = (await dialog(page, 'Filters').boundingBox())!;
        expect(sheet.width).toBe(320);
        await expect.poll(async () => { const box = (await dialog(page, 'Filters').boundingBox())!; return Math.round(box.y + box.height); }).toBe(700);

        await open(page, 'tables/every');
        const grouped = table(page, 'grouped');
        await expect(grouped.getByRole('combobox', { name: 'Doctor' })).toBeHidden();
        await button(grouped, 'Filters').evaluate((one) => one.scrollIntoView({ block: 'center' }));
        await button(grouped, 'Filters').tap();
        await expect(grouped.getByRole('combobox', { name: 'Doctor' })).toBeVisible();
        await expect(button(grouped, 'Filters')).toHaveAttribute('aria-expanded', 'true');
    });
});
