import AxeBuilder from '@axe-core/playwright';
import { expect, type Locator, type Page } from '@playwright/test';
import { test, url } from './signed-in';

// Resources: a list, and pages to add, look at and change a record. See workbench/app/Admin/Resources.

const LAPTOP = { width: 1280, height: 900 };
const PHONE = { width: 375, height: 760 };

test.use({ baseURL: url, viewport: LAPTOP, colorScheme: 'light' });
test.describe.configure({ mode: 'parallel' });

const button = (page: Page | Locator, name: string | RegExp): Locator => page.getByRole('button', { name, exact: true });
const link = (page: Page | Locator, name: string | RegExp): Locator => page.getByRole('link', { name, exact: true });
const field = (page: Page | Locator, name: string | RegExp): Locator => page.getByRole('textbox', { name });
const title = (page: Page, text: string): Locator => page.getByRole('heading', { level: 1, name: text });
const dialog = (page: Page, name: string | RegExp): Locator => page.getByRole('dialog', { name }).or(page.getByRole('alertdialog', { name }));
const messages = (page: Page): Locator => page.locator('.duo-snackbar');
const row = (page: Page, name: string): Locator => page.locator('[data-duo-key]:visible', { hasText: name }).first();
const search = (page: Page): Locator => page.getByRole('searchbox');
const unique = (name: string): string => `${name} ${Math.random().toString(36).slice(2, 8)}`;
const open = (page: Page, path: string) => page.goto(path, { waitUntil: 'networkidle' });

for (const [device, viewport] of [['laptop', LAPTOP], ['phone', PHONE]] as const) {
    test(`adding, finding, changing and deleting a record on a ${device}`, async ({ inside: page }) => {
        const name = unique('Amina');
        await page.setViewportSize(viewport);
        await open(page, 'admin/patients');
        await link(page, 'New patient').click();

        // The cursor is in the first field, and a mistake is said beside the field.
        await expect(title(page, 'New patient')).toBeVisible();
        await expect(field(page, 'Name')).toBeFocused();
        await button(page, 'Create').click();
        await expect(field(page, 'Name')).toHaveAttribute('aria-invalid', 'true');
        await field(page, 'Name').fill(name);
        await field(page, /^Phone/).fill('0803 111 2222');
        await button(page, 'Create').click();

        // On to the page of the new record.
        await expect(page).toHaveURL(/admin\/patients\/\d+(\/edit)?$/);
        await expect(messages(page)).toContainText('Patient created');
        await expect(page.getByRole('heading', { level: 1 })).toContainText(name);

        // Back to the list, over the path at the top.
        await link(page.getByRole('navigation', { name: 'Breadcrumbs' }), 'Patients').click();
        await search(page).fill(name);
        await expect(row(page, name)).toBeVisible();
        await expect(page.locator('.duo-pagination')).toContainText('1–1 of 1');

        // The whole row leads to the record.
        await row(page, name).locator('.duo-row-link:visible').first().click();
        await expect(title(page, name)).toBeVisible();
        await link(page.locator('.duo-page-header, .duo-heading').first(), 'Edit').click();
        await field(page, /^Phone/).fill('0803 333 4444');
        await button(page, 'Save').click();
        await expect(messages(page)).toContainText('Changes saved');
        await page.reload();
        await expect(field(page, /^Phone/)).toHaveValue('0803 333 4444');

        await button(page, 'Delete').click();
        await button(dialog(page, /Delete/), 'Delete').click();
        await expect(page).toHaveURL(/admin\/patients(\?|$)/);
        await expect(messages(page)).toContainText('Patient deleted');
        await search(page).fill(name);
        await expect(page.getByText('Nothing found')).toBeVisible();
    });
}

test('adding several records one after the other', async ({ inside: page }) => {
    const [first, second] = [unique('Bisi'), unique('Chuka')];
    await open(page, 'admin/patients/create');
    await field(page, 'Name').fill(first);
    await button(page, 'Create and start another').click();

    await expect(messages(page)).toContainText('Patient created');
    await expect(field(page, 'Name')).toHaveValue('');
    await field(page, 'Name').fill(second);
    await button(page, 'Create').click();
    await expect(page.getByRole('heading', { level: 1 })).toContainText(second);
});

test('a page that shows a record can be read, and not changed', async ({ inside: page }) => {
    await open(page, 'admin/patients/1');
    await expect(title(page, 'Ngozi Okafor')).toBeVisible();

    // Nothing asks to be typed in.
    expect(await page.evaluate(() => document.activeElement?.tagName)).toBe('BODY');
    await expect(field(page, /^Name/)).toHaveAttribute('readonly', 'readonly');
    await expect(page.getByRole('combobox', { name: /^Kind/ }).or(page.getByRole('button', { name: /^Kind/ })).first()).toBeDisabled();
    expect(await page.locator('.is-view .duo-control').evaluateAll((all) => all.filter((control) => getComputedStyle(control).opacity !== '1').length)).toBe(0);
    await expect(button(page, 'Save')).toHaveCount(0);

    // The pages about this record are beside it.
    await page.locator('.duo-sub-nav, [aria-label="Pages"], nav').getByRole('link', { name: 'Edit', exact: true }).first().click();
    await expect(title(page, 'Edit Ngozi Okafor')).toBeVisible();
});

test('tabs narrow the list, and are in the address', async ({ inside: page }) => {
    const name = unique('Acme');
    await open(page, 'admin/patients/create');
    await field(page, 'Name').fill(name);
    await page.getByLabel('Kind').selectOption('company');
    await field(page, /^Company/).fill('Acme');
    await button(page, 'Create').click();
    await expect(page.getByRole('heading', { level: 1 })).toContainText(name);

    await open(page, 'admin/patients');
    await button(page, /^Companies/).click();
    await expect(page).toHaveURL(/tab=companies/);
    await expect(row(page, name)).toBeVisible();
    await expect(page.locator('[data-duo-key]', { hasText: 'Ngozi Okafor' })).toHaveCount(0);
    await page.reload();
    await expect(button(page, /^Companies/)).toHaveAttribute('aria-current', 'true');
});

test('previous and next follow the list', async ({ inside: page }) => {
    const shared = unique('Row');

    for (const letter of ['A', 'B']) {
        await open(page, 'admin/patients/create');
        await field(page, 'Name').fill(`${letter} ${shared}`);
        await button(page, 'Create').click();
        await expect(messages(page)).toContainText('Patient created');
    }

    await open(page, 'admin/patients');
    await search(page).fill(shared);
    await expect(page.locator('.duo-pagination')).toContainText('1–2 of 2');
    await row(page, `A ${shared}`).locator('.duo-row-link:visible').first().click();
    await expect(title(page, `A ${shared}`)).toBeVisible();
    await link(page, 'Next patient').click();
    await expect(title(page, `B ${shared}`)).toBeVisible();
    await expect(button(page, 'Next patient')).toBeDisabled();
});

test('a resource inside another', async ({ inside: page }) => {
    const name = unique('Dele');
    await open(page, 'admin/doctors');
    await row(page, 'Dr Ifeoma Chukwu').locator('.duo-row-link:visible').first().click();
    await expect(title(page, 'Edit Dr Ifeoma Chukwu')).toBeVisible();
    await page.locator('main').getByRole('link', { name: 'Patients', exact: true }).click();
    await expect(page).toHaveURL(/admin\/doctors\/3\/patients$/);
    await expect(page.getByText('Ngozi Okafor')).toHaveCount(0);

    await link(page, 'New patient').first().click();
    await field(page, 'Name').fill(name);
    await button(page, 'Create').click();
    await expect(messages(page)).toContainText('Patient created');

    // It belongs to this doctor, who can't be deleted any more.
    await open(page, 'admin/doctors/3/patients');
    await expect(row(page, name)).toBeVisible();
    await open(page, 'admin/doctors/3/edit');
    await expect(title(page, 'Edit Dr Ifeoma Chukwu')).toBeVisible();
    await expect(button(page, 'Delete')).toHaveCount(0);
});

test('a resource with one page uses dialogs', async ({ inside: page }) => {
    const name = unique('Resting');
    await open(page, 'admin/programs');
    await button(page, 'New program').click();
    await field(dialog(page, 'New program'), 'Name').fill(name);
    await button(dialog(page, 'New program'), 'Create').click();
    await expect(dialog(page, 'New program')).toHaveCount(0);
    await expect(row(page, name)).toBeVisible();

    await row(page, name).locator('.duo-row-link:visible').first().click();
    await field(dialog(page, /^Edit/), 'Name').fill(`${name} well`);
    await button(dialog(page, /^Edit/), 'Save').click();
    await expect(row(page, `${name} well`)).toBeVisible();
    await expect(page).toHaveURL(/admin\/programs$/);
});

for (const theme of ['light', 'dark'] as const) {
    test(`every page of a resource fits and can be used by everyone in ${theme}`, async ({ inside: page }) => {
        test.slow();
        await page.emulateMedia({ colorScheme: theme });

        for (const path of ['admin/patients', 'admin/patients/create', 'admin/patients/1', 'admin/patients/1/edit', 'admin/doctors/2/patients', 'admin/programs']) {
            for (const viewport of [{ width: 320, height: 700 }, { width: 1440, height: 900 }]) {
                await page.setViewportSize(viewport);
                await page.goto(path);
                expect.soft(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth), `${path} at ${viewport.width}`).toBeLessThanOrEqual(0);
                const { violations } = await new AxeBuilder({ page }).analyze();
                expect.soft(violations.map(({ id, nodes }) => `${id}: ${nodes[0]!.html}`), `${path} at ${viewport.width}`).toEqual([]);
            }
        }
    });
}
