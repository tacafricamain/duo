import { test as base, type Page } from '@playwright/test';

export const url = 'http://127.0.0.1:8200';

const PASSWORD = 'only-for-the-demo'; // See workbench/database/seeders.

type Kept = Awaited<ReturnType<import('@playwright/test').BrowserContext['storageState']>>;

export async function signIn(page: Page, password = PASSWORD): Promise<void> {
    await page.getByLabel('Email', { exact: true }).fill('ada@example.com');
    await page.getByLabel('Password', { exact: true }).fill(password);
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
}

/** `inside` is a page of someone who is signed in. That happens once for every worker, because only so many attempts are allowed in a minute. */
export const test = base.extend<{ inside: Page }, { session: Kept }>({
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
