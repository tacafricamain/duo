import AxeBuilder from '@axe-core/playwright';
import { expect, test as base, type Page } from '@playwright/test';

// The demo panels in workbench/app/Providers, as people use them: signing in, moving around, and what happens
// when something goes wrong.

const PASSWORD = 'only-for-the-demo'; // See workbench/database/seeders.
const url = 'http://127.0.0.1:8200';

type Kept = Awaited<ReturnType<import('@playwright/test').BrowserContext['storageState']>>;

async function signIn(page: Page, password = PASSWORD): Promise<void> {
    await page.getByLabel('Email', { exact: true }).fill('ada@example.com');
    await page.getByLabel('Password', { exact: true }).fill(password);
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
}

// Signs in once for every worker, because only so many attempts are allowed in a minute.
const test = base.extend<{ inside: Page }, { session: Kept }>({
    session: [async ({ browser }, use) => {
        const page = await browser.newPage({ baseURL: url });
        await page.goto('admin/login');
        await signIn(page);
        await page.waitForURL('**/admin');
        const session = await page.context().storageState();
        await page.close();
        await use(session);
    }, { scope: 'worker' }],
    inside: async ({ page, context, session }, use) => {
        await context.addCookies(session.cookies);
        await use(page);
    },
});

test.use({ baseURL: url, viewport: { width: 1280, height: 800 }, colorScheme: 'light' });
test.describe.configure({ mode: 'parallel' });

const PHONE = { width: 375, height: 760 };
const title = (page: Page, text: string) => page.getByRole('heading', { level: 1, name: text });
const menu = (page: Page) => page.getByRole('navigation', { name: 'Main menu' });
/** A full page load forgets this, a change of page within the panel doesn't. */
const mark = (page: Page) => page.evaluate(() => { (window as { stayed?: boolean }).stayed = true; });
const stayed = (page: Page) => page.evaluate(() => (window as { stayed?: boolean }).stayed === true);

for (const [device, viewport] of [['laptop', { width: 1280, height: 800 }], ['phone', PHONE]] as const) {
    test(`signing in on a ${device}`, async ({ page }) => {
        await page.setViewportSize(viewport);
        await page.goto('admin/orders');
        await expect(page).toHaveURL(/admin\/login$/);
        await expect(page.getByLabel('Email', { exact: true })).toBeFocused();

        await signIn(page, 'wrong');
        await expect(page.getByText('This email address and password don\'t match')).toBeVisible();
        await expect(page.getByLabel('Email', { exact: true })).toHaveAttribute('aria-invalid', 'true');
        await expect(page.getByLabel('Password', { exact: true })).toHaveValue('');

        // On to the page that was asked for.
        await signIn(page);
        await expect(page).toHaveURL(/admin\/orders$/);
        await expect(title(page, 'Orders')).toBeVisible();

        await page.getByRole('button', { name: 'Account: Ada Example' }).click();
        await page.getByRole('menuitem', { name: 'Sign out' }).click();
        await expect(page).toHaveURL(/admin\/login$/);
        await page.goto('admin/orders');
        await expect(page).toHaveURL(/admin\/login$/);
    });
}

test('making an account leads to the page that asks to verify the address', async ({ page }) => {
    await page.goto('admin/login');
    await page.getByRole('link', { name: 'Create account' }).click();
    await page.getByLabel('Name', { exact: true }).fill('Zainab Bello');
    await page.getByLabel('Email', { exact: true }).fill(`zainab-${Date.now()}@example.com`);
    await page.getByLabel('Password', { exact: true }).fill('a password for the demo');
    await page.getByRole('button', { name: 'Show password' }).click();
    await expect(page.getByLabel('Password', { exact: true })).toHaveAttribute('type', 'text');
    await page.getByRole('button', { name: 'Create account' }).click();
    await expect(page).toHaveURL(/admin\/email-verification$/);
    await expect(page.getByText('Open the link we sent to')).toBeVisible();
});

const screens = ['admin/login', 'admin/register', 'admin/password-reset', 'admin', 'admin/orders', 'admin/orders/returned', 'admin/settings/billing', 'admin/profile', 'admin/nowhere', 'staff/today', 'staff/handover', 'staff/login'];

for (const theme of ['light', 'dark'] as const) {
    test(`every screen fits and can be used by everyone in ${theme}`, async ({ page, inside, browser }) => {
        test.slow();
        const guest = await (await browser.newContext({ baseURL: url, colorScheme: theme })).newPage();
        await inside.emulateMedia({ colorScheme: theme });

        for (const path of screens) {
            const visitor = /login|register|password-reset/.test(path) ? guest : page;

            for (const viewport of [{ width: 320, height: 700 }, { width: 1440, height: 900 }]) {
                await visitor.setViewportSize(viewport);
                await visitor.goto(path);
                expect.soft(await visitor.evaluate(() => document.documentElement.scrollWidth - innerWidth), `${path} at ${viewport.width}`).toBeLessThanOrEqual(0);
                const { violations } = await new AxeBuilder({ page: visitor }).analyze();
                expect.soft(violations.map(({ id, nodes }) => `${id}: ${nodes[0]!.html}`), `${path} at ${viewport.width}`).toEqual([]);
            }
        }

        await guest.context().close();
    });
}

test('links within the panel change the page without reloading it', async ({ inside: page }) => {
    await page.goto('admin');
    await mark(page);

    await menu(page).getByRole('link', { name: 'Orders' }).click();
    await expect(title(page, 'Orders')).toBeVisible();
    await expect(page).toHaveTitle('Orders · Acme Clinic');
    await expect(menu(page).locator('[aria-current="page"]')).toHaveText(/Orders/);
    expect(await stayed(page)).toBe(true);

    // Also a button on the page, and back again.
    await page.getByRole('link', { name: 'Returned' }).first().click();
    await expect(title(page, 'Returned orders')).toBeVisible();
    await page.goBack();
    await expect(title(page, 'Orders')).toBeVisible();
    expect(await stayed(page)).toBe(true);

    // The gallery isn't part of the panel.
    await menu(page).getByRole('link', { name: 'Gallery' }).click();
    await expect(page).toHaveURL(`${url}/`);
    expect(await stayed(page)).toBe(false);
});

test('a link with a modifier key or a new tab is left to the browser', async ({ inside: page, context }) => {
    await page.goto('admin');
    // A new tab, in which the browser itself asks for the page. How soon the page is there says nothing about Duo.
    const opened = context.waitForEvent('page');
    const asked = context.waitForEvent('request', (request) => request.isNavigationRequest() && request.url().endsWith('/admin/orders'));
    await menu(page).getByRole('link', { name: 'Orders' }).click({ modifiers: ['ControlOrMeta'] });
    await Promise.all([opened, asked]);
    await expect(page).toHaveURL(/admin$/);
});

test('a folded group stays folded', async ({ inside: page }) => {
    await page.goto('admin');
    const fold = menu(page).getByRole('button', { name: 'More' });
    await fold.click();
    await expect(fold).toHaveAttribute('aria-expanded', 'false');
    await expect(menu(page).getByRole('link', { name: 'Gallery' })).toBeHidden();

    await page.reload();
    await expect(fold).toHaveAttribute('aria-expanded', 'false');
    await menu(page).getByRole('link', { name: 'Orders' }).click();
    await expect(title(page, 'Orders')).toBeVisible();
    await expect(fold).toHaveAttribute('aria-expanded', 'false');

    // Where you are is never hidden.
    await page.goto('admin/settings/billing');
    await expect(menu(page).getByRole('link', { name: 'Settings' })).toBeVisible();
});

test('the menu shrinks to icons, or goes away, or is at the top', async ({ inside: page }) => {
    await page.goto('admin');
    const button = page.getByRole('button', { name: 'Main menu' });
    await button.click();
    await expect.poll(() => page.locator('.duo-nav').evaluate((nav) => nav.getBoundingClientRect().width)).toBeLessThan(90);
    await expect(menu(page).getByRole('link', { name: 'Orders' })).toBeVisible();

    await page.goto('staff/today');
    const top = page.locator('.duo-top-nav');
    await expect(top.locator('[aria-current="page"]')).toHaveText('Today');
    await top.getByRole('link', { name: 'Shifts' }).click();
    await expect(title(page, 'Shifts')).toBeVisible();

    // Too narrow for the top: the same links are in the drawer.
    await page.setViewportSize(PHONE);
    await expect(top).toBeHidden();
    await button.click();
    await page.locator('.duo-nav').getByRole('link', { name: 'Today' }).click();
    await expect(title(page, 'Today')).toBeVisible();
});

test('a phone has a drawer and a bar at the bottom', async ({ inside: page }) => {
    await page.setViewportSize(PHONE);
    await page.goto('admin');
    const drawer = page.locator('.duo-nav');
    await expect(drawer).not.toBeInViewport();

    await page.getByRole('button', { name: 'Main menu' }).click();
    await expect(drawer).toBeInViewport();
    await drawer.getByRole('link', { name: 'Orders' }).click();
    await expect(title(page, 'Orders')).toBeVisible();
    await expect(drawer).not.toBeInViewport();

    const bar = page.locator('.duo-bottom-bar');
    await expect(bar.locator('[aria-current="page"]')).toHaveText(/Orders/);
    await bar.getByRole('link', { name: 'Dashboard' }).click();
    await expect(title(page, 'Dashboard')).toBeVisible();
    await expect(bar.locator('[aria-current="page"]')).toHaveText(/Dashboard/);
});

test('a click that fails says so, and keeps what was typed', async ({ inside: page }) => {
    await page.goto('admin/orders');
    await page.getByLabel('New order').fill('Order 1003');

    await page.getByRole('button', { name: 'Fail' }).click();
    await expect(page.locator('.duo-snackbar')).toContainText('went wrong');
    await expect(page.locator('iframe')).toHaveCount(0);
    await expect(page.getByLabel('New order')).toHaveValue('Order 1003');

    await mark(page);
    await page.getByRole('button', { name: 'Expire' }).click();
    await page.getByRole('button', { name: 'Reload' }).click();
    await expect.poll(() => stayed(page)).toBe(false);
});

test('a panel on your own computer works without a network', async ({ inside: page }) => {
    await page.addInitScript(() => Object.defineProperty(navigator, 'onLine', { get: () => false }));
    await page.goto('admin');
    await mark(page);
    await page.evaluate(() => window.dispatchEvent(new Event('offline')));

    await menu(page).getByRole('link', { name: 'Orders' }).click();
    await expect(title(page, 'Orders')).toBeVisible();
    expect(await stayed(page)).toBe(true);
    await expect(page.locator('.duo-snackbar')).toHaveCount(0);
});

test('without a connection nothing is lost', async ({ inside: page, context }) => {
    await page.goto('admin/orders');
    await page.getByLabel('New order').fill('Order 1003');
    await context.setOffline(true);
    await expect(page.locator('.duo-snackbar')).toContainText('offline');

    await menu(page).getByRole('link', { name: 'Dashboard' }).click();
    await page.getByRole('button', { name: 'Add', exact: true }).click();
    await expect(title(page, 'Orders')).toBeVisible();
    await expect(page.getByLabel('New order')).toHaveValue('Order 1003');

    await context.setOffline(false);
    await expect(page.locator('.duo-snackbar').last()).toContainText('back');
    await page.getByRole('button', { name: 'Add', exact: true }).click();
    await expect(page.getByText('Order 1003')).toBeVisible();
});

test('a compact panel is denser with a mouse, but not on a phone', async ({ inside: page }) => {
    const height = (selector: string) => page.locator(selector).first().evaluate((element) => element.getBoundingClientRect().height);

    await page.goto('admin');
    const [roomy, bar] = [await height('.duo-nav-item'), await height('.duo-topbar')];
    await page.goto('staff/today');
    expect(await height('.duo-topbar')).toBeLessThan(bar);
    // A page inside the focus layout has its space around it once, not twice.
    await page.goto('staff/handover');
    await expect(page.locator('main .duo-page')).toHaveCSS('padding', '0px');
    await page.emulateMedia({ media: 'print' });
    await expect(page.locator('.duo-focus-bar').getByRole('link')).toBeHidden();
    await page.emulateMedia({ media: 'screen' });
    await page.goto('staff/today');
    await page.setViewportSize(PHONE);
    await page.getByRole('button', { name: 'Main menu' }).click();
    expect(await height('.duo-nav-item')).toBe(roomy);
});

test('a tap before the script has loaded still counts', async ({ inside: page }) => {
    let send = (): void => {};
    const tapped = new Promise<void>((done) => { send = done; });
    await page.route('**/duo.js*', async (route) => { await tapped; await route.continue(); });
    await page.goto('admin/orders', { waitUntil: 'commit' });
    await page.getByRole('button', { name: 'Account: Ada Example' }).click();
    expect(await page.evaluate(() => 'Duo' in window)).toBe(false);
    send();
    await expect(page.getByRole('menuitem', { name: 'Sign out' })).toBeVisible();
});

test('a panel without dark mode ignores what someone chose elsewhere', async ({ page }) => {
    await page.route('**/staff/login', async (route) => {
        const response = await route.fetch();
        await route.fulfill({ response, body: (await response.text()).replace('data-duo-theme="system"', 'data-duo-theme="light" data-duo-forced') });
    });
    await page.addInitScript(() => localStorage.setItem('duo-theme', 'dark'));
    await page.goto('staff/login');
    await expect(page.locator('html')).toHaveAttribute('data-duo-theme', 'light');
    await page.goto('admin/login');
    await expect(page.locator('html')).toHaveAttribute('data-duo-theme', 'dark');
});

test('a script that waits for something on the page is only downloaded then', async ({ inside: page }) => {
    const asked: string[] = [];
    await page.route('**/waits-*.js', (route) => { asked.push(new URL(route.request().url()).pathname); return route.fulfill({ contentType: 'text/javascript', body: '' }); });
    await page.route('**/admin', async (route) => {
        const response = await route.fetch();
        await route.fulfill({ response, body: (await response.text()).replace('</head>', '<meta name="duo-script" content="/waits-a.js" data-when=".duo-stat"><meta name="duo-script" content="/waits-b.js" data-when=".nothing"></head>') });
    });
    await page.goto('admin');
    await expect.poll(() => asked).toEqual(['/waits-a.js']);
});

test('a form on a page of the panel', async ({ inside: page }) => {
    const name = `Dr ${Math.random().toString(36).slice(2, 8)}`;
    await page.goto('admin/new-doctor', { waitUntil: 'networkidle' });
    await expect(page.getByRole('textbox', { name: 'Name' })).toBeFocused();
    await page.getByRole('button', { name: 'Add doctor' }).click();
    await expect(page.getByRole('textbox', { name: 'Name' })).toHaveAttribute('aria-invalid', 'true');

    await page.getByRole('textbox', { name: 'Name' }).fill(name);
    await page.getByRole('textbox', { name: 'What they treat' }).fill('Ears');
    await page.getByRole('button', { name: 'Add doctor' }).click();
    await expect(page).toHaveURL(/admin\/orders$/);
});
