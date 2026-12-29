import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Locator, type Page } from '@playwright/test';

// The bell in a panel. One after the other, because they are all about the same list.

test.use({ baseURL: 'http://127.0.0.1:8200', viewport: { width: 1280, height: 800 } });
test.describe.configure({ mode: 'serial' });

let page: Page;

const button = (name: string | RegExp): Locator => page.getByRole('button', { name, exact: true });
const bell = (): Locator => page.getByRole('button', { name: /^Notifications/ });
const list = (): Locator => page.getByRole('dialog', { name: 'Notifications' });
const items = (): Locator => list().locator('.duo-inbox-item');

test.beforeAll(async ({ browser }) => {
    page = await (await browser.newContext()).newPage();
    await page.goto('admin/clients');
    await page.getByLabel('Email', { exact: true }).fill('bola@example.com');
    await page.getByLabel('Password', { exact: true }).fill('only-for-the-demo'); // See workbench/database/seeders.
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await expect(page.getByRole('heading', { level: 1, name: 'Clients' })).toBeVisible();

    // Whatever an earlier run left.
    await bell().click();
    await expect(list().locator('.duo-inbox-item, .duo-empty').first()).toBeVisible();
    if (await items().count()) {
        if (await button('Mark all as read').count()) await button('Mark all as read').click();
        await button('Remove those I\'ve read').click();
    }
    await expect(list()).toContainText('No notifications');
    await page.keyboard.press('Escape');
});

test.afterAll(() => page.close());

test('gets the list, even if someone is quicker than Livewire', async () => {
    let release = (): void => {};
    const held = new Promise<void>((resolve) => { release = resolve; });
    await page.route(/livewire[^/]*\.js/, async (route) => { await held; await route.continue(); });
    await page.reload({ waitUntil: 'commit' });
    await bell().click();
    release();
    await expect(list()).toContainText('No notifications');
    await page.unroute(/livewire[^/]*\.js/);

    // And again each time, because there may be something new.
    await page.keyboard.press('Escape');
    const asked = page.waitForRequest((request) => (request.postData() ?? '').includes('"open"'));
    await bell().click();
    await asked;
    await page.keyboard.press('Escape');
});

test('looks for new ones by itself, but not in a page that nobody looks at', async () => {
    await page.clock.install();
    await page.reload({ waitUntil: 'networkidle' });
    const looks: string[] = [];
    page.on('request', (request) => request.method() === 'POST' && (request.postData() ?? '').includes('"check"') && looks.push(request.url()));

    await button('Remind me').click();
    await expect(page.locator('.duo-snackbar')).toContainText('It is behind the bell');
    await expect(bell()).toHaveAccessibleName('Notifications');
    await page.clock.runFor(31_000);
    await expect(bell()).toHaveAccessibleName('Notifications, 1 unread');
    expect(looks).toHaveLength(1);

    const hide = (hidden: boolean) => page.evaluate((value) => {
        Object.defineProperty(document, 'hidden', { value, configurable: true });
        document.dispatchEvent(new Event('visibilitychange'));
    }, hidden);
    await hide(true);
    await page.clock.runFor(120_000);
    expect(looks).toHaveLength(1);
    // Someone comes back to it.
    await hide(false);
    await page.clock.runFor(10);
    await expect.poll(() => looks.length).toBe(2);
    await page.clock.resume();
});

test('marks as read, follows a button and removes', async () => {
    await button('Remind me').click();
    await bell().click();
    await expect(items()).toHaveCount(2);
    await expect(list().getByRole('heading', { level: 3 })).toHaveText('Today');
    await expect(bell()).toHaveAccessibleName('Notifications, 2 unread');

    const { violations } = await new AxeBuilder({ page }).analyze();
    expect(violations.map((violation) => [violation.id, violation.nodes.map((node) => `${node.target} ${node.failureSummary}`)])).toEqual([]);

    // The button stays where it is, and so does the focus.
    await items().first().getByRole('button', { name: 'Mark as read' }).click();
    await expect(items().first().getByRole('button', { name: 'Mark as unread' })).toBeFocused();
    await expect(items().first()).not.toHaveClass(/is-unread/);

    await items().first().getByRole('button', { name: 'Remove' }).click();
    await expect(items()).toHaveCount(1);
    await expect(items().first().getByRole('button', { name: 'Remove' })).toBeFocused();

    await items().first().getByRole('link', { name: 'Open the list' }).click();
    await expect(list()).toBeHidden();
    await expect(bell()).toHaveAccessibleName('Notifications');
    await expect(page.getByRole('heading', { level: 1, name: 'Clients' })).toBeVisible();
});

test('shows what is broadcast at once', async () => {
    // Stands in for Laravel Echo, which needs a server of its own.
    await page.addInitScript(() => {
        const listeners: ((message: unknown) => void)[] = [];
        Object.assign(window, { Echo: { private: (channel: string) => ({ notification: (run: (message: unknown) => void) => { (window as { channel?: string }).channel = channel; listeners.push(run); } }) }, arrive: (message: unknown) => listeners.forEach((run) => run(message)) });
    });
    await page.route('**/admin/clients', async (route) => {
        const response = await route.fetch();
        await route.fulfill({ response, body: (await response.text()).replace('data-duo-poll="30"', 'data-duo-poll="30" data-duo-echo="Users.1"') });
    });
    await page.goto('admin/clients', { waitUntil: 'networkidle' });
    expect(await page.evaluate(() => (window as { channel?: string }).channel)).toBe('Users.1');

    await page.evaluate(() => (window as unknown as { arrive: (message: unknown) => void }).arrive({ type: 'other', message: 'Not for Duo' }));
    await page.evaluate(() => (window as unknown as { arrive: (message: unknown) => void }).arrive({ type: 'duo', message: 'Export ready', tone: 'success', stored: true }));
    await expect(page.locator('.duo-snackbar')).toHaveText(/Export ready/);
    await expect(page.locator('.duo-snackbar')).toHaveCount(1);
});
