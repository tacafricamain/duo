import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';

// What only a browser can show about prototype 0.11. Phase 4 needs the same tests for the real thing.

test.use({ baseURL: 'http://127.0.0.1:8201' });

const top = (page: Page) => page.locator('dialog[open]').last();
const row = (page: Page, key: number) => page.locator(`[wire\\:key="row-${key}"]`);

test('three dialogs keep their text, and focus goes back to each opener', async ({ page }) => {
    await page.goto('/');
    await row(page, 5).getByRole('button', { name: 'Edit' }).click();
    await expect(top(page).getByLabel('Name', { exact: true })).toBeFocused();
    await page.keyboard.press('ControlOrMeta+a');
    await page.keyboard.type('Typed, not saved');

    const newDoctor = top(page).getByRole('button', { name: 'New doctor' });
    await newDoctor.focus();
    await page.keyboard.press('Enter');
    await expect(top(page).getByLabel("Doctor's name")).toBeFocused();
    await page.keyboard.type('Dr Playwright');

    const newSpeciality = top(page).getByRole('button', { name: 'New speciality' });
    await newSpeciality.focus();
    await page.keyboard.press('Enter');
    await expect(page.locator('dialog[open]')).toHaveCount(3);

    // An error keeps the dialog open and moves focus to the field.
    const speciality = top(page).getByLabel('Speciality');
    await top(page).getByRole('button', { name: 'Add speciality' }).click();
    await expect(top(page).getByText('The speciality field is required.')).toBeVisible();
    await expect(speciality).toBeFocused();

    await speciality.fill('Surgery');
    await page.keyboard.press('Enter');
    await expect(page.locator('dialog[open]')).toHaveCount(2);
    await expect(newSpeciality).toBeFocused();
    await expect(top(page).getByLabel("Doctor's name")).toHaveValue('Dr Playwright');
    await expect(top(page).getByLabel('Speciality').locator('option:checked')).toHaveText('Surgery');

    // Escape closes the top one only.
    await page.keyboard.press('Escape');
    await expect(page.locator('dialog')).toHaveCount(1);
    await expect(newDoctor).toBeFocused();
    await expect(top(page).getByLabel('Name', { exact: true })).toHaveValue('Typed, not saved');

    await top(page).getByRole('button', { name: 'Cancel' }).click();
    await expect(page.locator('dialog')).toHaveCount(0);
    await expect(row(page, 5).getByRole('button', { name: 'Edit' })).toBeFocused();
});

test('a double click opens one dialog', async ({ page }) => {
    await page.goto('/');
    await row(page, 5).getByRole('button', { name: 'Edit' }).dblclick();
    await expect(top(page)).toBeVisible();
    await page.waitForLoadState('networkidle');

    await expect(page.locator('dialog')).toHaveCount(1);
});

test('after deleting a row, focus goes to the heading', async ({ page }) => {
    const name = `Temporary ${Date.now()}`;
    await page.goto('/');
    await page.getByRole('button', { name: 'New client' }).click();
    await top(page).getByLabel('Name', { exact: true }).fill(name);
    await top(page).getByLabel('Status').selectOption('pending');
    await top(page).getByRole('button', { name: 'Create client' }).click();
    await expect(page.locator('dialog')).toHaveCount(0);

    await page.getByRole('searchbox').fill(name);
    await expect(page.locator('tbody tr')).toHaveCount(1);
    await page.locator('tbody').getByRole('button', { name: 'Delete' }).click();
    await top(page).getByRole('button', { name: 'Delete client' }).click();

    await expect(page.getByText('No clients match.')).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Clients' })).toBeFocused();
});

for (const path of ['/', '/by-hand', '/?theme=dark', '/?seed=fbc02d']) {
    test(`${path} has no accessibility violations, with a dialog open or closed`, async ({ page }) => {
        await page.goto(path);
        expect((await new AxeBuilder({ page }).analyze()).violations).toEqual([]);

        await page.getByRole('button', { name: 'Edit' }).first().click();
        await expect(top(page)).toBeVisible();
        expect((await new AxeBuilder({ page }).include('dialog').analyze()).violations).toEqual([]);
    });
}
