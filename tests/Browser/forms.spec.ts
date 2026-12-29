import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Locator, type Page } from '@playwright/test';

// The forms in workbench/app/Livewire, as people fill them in. None of them is in a panel.

test.use({ baseURL: 'http://127.0.0.1:8200', viewport: { width: 1280, height: 800 } });
test.describe.configure({ mode: 'parallel' });

const button = (page: Page | Locator, name: string | RegExp): Locator => page.getByRole('button', { name, exact: true });
const field = (page: Page | Locator, name: string): Locator => page.getByRole('textbox', { name });
const tab = (page: Page, name: string | RegExp): Locator => page.getByRole('tab', { name });
const unique = (name: string): string => `${name} ${Math.random().toString(36).slice(2, 8)}`;

/** Every request that Livewire makes from here on. */
function updates(page: Page): string[] {
    const list: string[] = [];
    page.on('request', (request) => request.method() === 'POST' && request.url().includes('update') && list.push(request.postData() ?? ''));

    return list;
}

const open = (page: Page, path: string) => page.goto(path, { waitUntil: 'networkidle' });

test('a long form with tabs, conditions and relationships is saved', async ({ page }) => {
    const name = unique('Kemi');
    await open(page, 'forms/client');

    await field(page, 'Name').first().fill(name);
    await page.locator('.duo-chip', { hasText: 'A company' }).click();
    await field(page, 'Company').fill('Kemi & Daughters');
    await page.getByRole('checkbox', { name: 'Yoruba' }).check();

    await tab(page, 'Contact').click();
    await field(page, 'Email').fill(`${name.replace(' ', '.')}@example.com`);
    await field(page, 'Phone').pressSequentially('08035550100');
    await expect(field(page, 'Phone')).toHaveValue('0803 555 0100');
    await field(page, 'Street').fill('Allen Avenue 4');
    await field(page, 'City').fill('Ikeja');
    await page.getByRole('radio', { name: 'Yes' }).check();

    await tab(page, 'Care').click();
    await button(page, /^Doctor/).click();
    await page.keyboard.type('chukwu');
    await page.getByRole('option', { name: 'Dr Ifeoma Chukwu' }).click();
    await page.getByRole('checkbox', { name: 'Walking' }).check();
    await button(page, /^Tags/).click();
    await page.getByRole('option', { name: 'Urgent' }).click();
    await page.getByRole('option', { name: 'New' }).click();
    await page.keyboard.press('Escape');
    await page.getByRole('spinbutton', { name: 'Balance' }).or(field(page, 'Balance')).fill('2500.50');

    await tab(page, 'Notes').click();
    await field(page, 'Notes').fill('Comes in on Tuesdays.');
    await field(page, 'Warning').fill('Allergic to penicillin');
    await button(page, 'Save client').click();
    await expect(page.locator('.duo-snackbar')).toContainText(`Saved ${name}`);
    await expect(page.getByRole('heading', { level: 1 })).toHaveText(name);

    // Everything again, from the database.
    const id = await page.evaluate(async () => {
        const wire = window.Livewire!.find(document.querySelector('main [wire\\:id]')!.getAttribute('wire:id')!)!;
        return (wire.get('data') as { id?: number }).id;
    });
    expect(id).toBeUndefined(); // The form only has its own fields.
    await expect(tab(page, 'Notes')).toHaveAttribute('aria-selected', 'true');
    await expect(field(page, 'Warning')).toHaveValue('Allergic to penicillin');
    await tab(page, 'Care').click();
    await expect(button(page, /^Doctor/)).toContainText('Dr Ifeoma Chukwu');
    await expect(button(page, /^Tags/)).toContainText('Urgent');
    await expect(page.getByRole('checkbox', { name: 'Walking' })).toBeChecked();
    await expect(field(page, 'Balance')).toHaveValue(/^2500\.50?$/);
});

test('typing in a live field only draws what depends on it', async ({ page }) => {
    await open(page, 'forms/client');
    const answer = page.waitForResponse((response) => response.request().method() === 'POST');
    // Written on the elements by hand. Drawing one again would remove it.
    await page.evaluate(() => document.querySelectorAll('.duo-field').forEach((element) => element.setAttribute('data-untouched', '')));
    const drawn = page.evaluate(() => new Promise<string[]>((done) => {
        const names: string[] = [];
        window.Livewire!.hook('morph.updating', ({ el }: { el: Element }) => { if (el.matches?.('.duo-field')) names.push(el.querySelector('label, legend')!.textContent!.trim()); });
        setTimeout(() => done(names), 1500);
    }));

    await field(page, 'Name').first().pressSequentially('Bola Ade');
    await expect(page.getByText('We will call them Bola.')).toBeVisible();
    await expect(field(page, 'Nickname')).toHaveValue('Bola');

    const { components } = await (await answer).json() as { components: { effects: { html?: string } }[] };
    expect(components[0]!.effects.html).toBeUndefined();
    expect([...new Set(await drawn)].filter((label) => !/^(Name|Nickname)/.test(label))).toEqual([]);
    await expect(page.locator('.duo-field:not([data-untouched])')).toHaveCount(0);
    await expect(field(page, 'Name').first()).toBeFocused();
});

test('conditions work without asking the server', async ({ page }) => {
    await open(page, 'forms/client');
    const sent = updates(page);
    const company = field(page, 'Company');

    await expect(company).toBeHidden();
    await expect(page.getByLabel('Date of birth', { exact: false }).first()).toBeVisible();
    await page.locator('.duo-chip', { hasText: 'A company' }).click();
    await expect(company).toBeVisible();
    await expect(company).toHaveAttribute('aria-required', 'true');
    await expect(page.locator('.duo-field', { has: company })).not.toContainText('(optional)');
    await expect(page.getByText('Date of birth')).toBeHidden();
    await page.locator('.duo-chip', { hasText: 'A person' }).click();
    await expect(company).toBeHidden();
    expect(sent).toEqual([]);

    // Off until there is a doctor.
    await tab(page, 'Care').click();
    await expect(page.getByLabel('First visit', { exact: false }).first()).toBeDisabled();
    await button(page, /^Doctor/).click();
    await page.getByRole('option').first().click();
    await expect(page.getByLabel('First visit', { exact: false }).first()).toBeEnabled();
});

test('a mistake in a closed tab opens it and gets the focus', async ({ page }) => {
    await open(page, 'forms/client');
    await tab(page, 'Notes').click();
    await button(page, 'Save client').click();

    await expect(tab(page, /Person/)).toHaveAttribute('aria-selected', 'true');
    await expect(field(page, 'Name').first()).toBeFocused();
    await expect(field(page, 'Name').first()).toHaveAttribute('aria-invalid', 'true');
    await expect(tab(page, /Person/).locator('.duo-mistakes')).toBeVisible();

    // The next one is in a section that is closed, in another tab.
    await field(page, 'Name').first().fill('Tobi');
    await tab(page, /Contact/).click();
    await field(page, 'Street').fill('Broad Street 1');
    await page.locator('summary', { hasText: 'Address' }).click();
    await expect(field(page, 'City')).toBeHidden();
    await tab(page, 'Notes').click();
    await button(page, 'Save client').click();
    await expect(field(page, 'City')).toBeFocused();
    await expect(tab(page, /Person/).locator('.duo-mistakes')).toHaveCount(0);
});

test('a field can be checked as soon as someone leaves it', async ({ page }) => {
    await open(page, 'forms/client');
    await tab(page, 'Contact').click();
    await field(page, 'Email').fill('ngozi@example.com');
    await field(page, 'Phone').focus();
    await expect(field(page, 'Email')).toHaveAttribute('aria-invalid', 'true');
    await expect(page.getByText(/already been taken/)).toBeVisible();
    await expect(field(page, 'Phone')).toBeFocused();
});

test('the open tab is in the address', async ({ page }) => {
    await open(page, 'forms/client/1');
    await tab(page, 'Care').click();
    await expect(page).toHaveURL(/\?tab=care$/);
    await page.reload({ waitUntil: 'networkidle' });
    await expect(tab(page, 'Care')).toHaveAttribute('aria-selected', 'true');
    await expect(button(page, /^Doctor/)).toContainText('Dr Musa Bello');
});

test('the server looks for options while someone types', async ({ page }) => {
    await open(page, 'forms/client');
    await tab(page, 'Care').click();
    await expect(page.locator('main')).not.toContainText('Dr Funmi');
    await button(page, /^Doctor/).click();
    // Other tests add doctors.
    await expect(page.getByRole('option', { name: 'Dr Zainab Ibrahim' })).toBeVisible();
    expect(await page.getByRole('option').count()).toBeGreaterThan(4);
    await page.keyboard.type('zai');
    await expect(page.getByRole('option')).toHaveCount(1);
    await page.keyboard.press('Enter');
    await expect(button(page, /^Doctor/)).toContainText('Dr Zainab Ibrahim');

    // Someone who doesn't work there any more isn't offered.
    await button(page, /^Doctor/).click();
    await page.keyboard.type('gone');
    await expect(page.locator('.duo-options')).toContainText('No matches');
});

test('a wizard checks every step, and skips the ones that do not apply', async ({ page }) => {
    const name = unique('Sade');
    const status = page.locator('[data-duo-step-count]');
    await open(page, 'forms/wizard');
    await expect(status).toHaveText('Step 1 of 3');

    await button(page, 'Next').click();
    await expect(field(page, 'Name')).toBeFocused();
    await expect(page.getByText(/name field is required/i)).toBeVisible();
    await expect(status).toHaveText('Step 1 of 3');

    await field(page, 'Name').fill(name);
    await page.locator('.duo-segment', { hasText: 'A company' }).click();
    await expect(status).toHaveText('Step 1 of 4');
    await field(page, 'Name').press('Enter');
    await expect(status).toHaveText('Step 2 of 4');
    await field(page, 'Company').fill('Sade Ltd');
    await button(page, 'Next').click();

    await page.getByLabel('Doctor').selectOption('Dr Musa Bello');
    await button(page, 'Next').click();
    await expect(status).toHaveText('Step 4 of 4');
    const summary = page.locator('.duo-summary');
    await expect(summary).toContainText(name);
    await expect(summary).toContainText('Sade Ltd');
    await expect(summary).toContainText('A company');

    // Back to the first step from the summary. A step that was right before is checked again.
    await summary.getByRole('button', { name: /^Change/ }).first().click();
    await expect(status).toHaveText('Step 1 of 4');
    await field(page, 'Name').fill('');
    await button(page, /Check/).click();
    await expect(field(page, 'Name')).toHaveAttribute('aria-invalid', 'true');
    await expect(status).toHaveText('Step 1 of 4');
    await field(page, 'Name').fill(`${name} II`);
    await button(page, /Check/).click();
    await expect(summary).toContainText(`${name} II`);
    await button(page, 'Add client').click();
    await expect(page).toHaveURL(/forms\/client\/\d+$/);
    await expect(page.getByRole('heading', { level: 1 })).toHaveText(`${name} II`);
});

test('leaving a form with changes asks first', async ({ page }) => {
    await open(page, 'forms/client/1');
    const link = page.getByRole('link', { name: 'In steps instead' });
    const dialog = page.getByRole('dialog', { name: /leave/i });

    // Nothing changed, or changed back.
    await field(page, 'Nickname').fill('Goz');
    await field(page, 'Nickname').fill('Ngozi');
    await link.click();
    await expect(page).toHaveURL(/wizard/);
    await page.goBack();
    await expect(field(page, 'Nickname')).toHaveValue('Ngozi');

    await field(page, 'Nickname').fill('Goz');
    await link.click();
    await expect(dialog).toBeVisible();
    await button(dialog, 'Stay here').click();
    await expect(page).toHaveURL(/client\/1/);
    await expect(field(page, 'Nickname')).toHaveValue('Goz');

    await link.click();
    await button(dialog, 'Leave').click();
    await expect(page).toHaveURL(/wizard/);
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('New client');
});

test('the back button asks too', async ({ page }) => {
    await open(page, 'forms/wizard');
    await page.evaluate(() => window.Livewire!.navigate('/forms/client/1'));
    await expect(field(page, 'Nickname')).toHaveValue('Ngozi');
    await page.waitForLoadState('networkidle');
    await field(page, 'Nickname').fill('Goz');
    await page.goBack();
    const dialog = page.getByRole('dialog', { name: /leave/i });
    await expect(dialog).toBeVisible();
    await expect(page).toHaveURL(/client\/1/);
    await button(dialog, 'Stay here').click();
    await expect(field(page, 'Nickname')).toHaveValue('Goz');
});

test('closing the browser tab asks as well, but not after saving', async ({ page }) => {
    const asked: string[] = [];
    page.on('dialog', (dialog) => { asked.push(dialog.type()); void dialog.accept(); });
    await open(page, 'forms/client');
    await field(page, 'Name').first().fill(unique('Uche'));
    await page.reload();
    expect(asked).toEqual(['beforeunload']);

    await page.waitForLoadState('networkidle');
    await field(page, 'Name').first().fill(unique('Uche'));
    await tab(page, 'Contact').click();
    await field(page, 'City').fill('Aba');
    await button(page, 'Save client').click();
    await expect(page.locator('.duo-snackbar')).toContainText('Saved Uche');
    await page.reload();
    expect(asked).toHaveLength(1);
});

test('small helpers in fields', async ({ page, context }) => {
    await context.grantPermissions(['clipboard-read', 'clipboard-write']);
    await open(page, 'forms/fields');

    await button(page, 'Copy: Link to share').click();
    await expect(page.locator('.duo-snackbar')).toHaveText(/Copied/);
    expect(await page.evaluate(() => navigator.clipboard.readText())).toBe('https://example.com/invite/7');

    await field(page, 'Subject').fill('Hé 👋');
    await expect(page.locator('.duo-field', { has: field(page, 'Subject') }).locator('.duo-field-count')).toHaveText('4 / 40');

    const days = page.getByRole('group', { name: 'Days' });
    await button(days, 'Select all').click();
    await expect(days.getByRole('checkbox', { checked: true })).toHaveCount(3); // Thursday can't be chosen
    await button(days, 'Clear all').click();
    await expect(days.getByRole('checkbox', { checked: true })).toHaveCount(0);
});

test('a long list of checkboxes can be searched', async ({ page }) => {
    await open(page, 'forms/client');
    const languages = page.getByRole('group', { name: 'Languages' });
    const search = languages.getByRole('searchbox');
    await search.fill('E');
    await expect(languages.getByRole('checkbox')).toHaveCount(2); // English and French
    await search.press('Enter');
    await expect(field(page, 'Name').first()).not.toHaveAttribute('aria-invalid', 'true');
    await button(languages, 'Select all').click();
    await search.fill('');
    await expect(languages.getByRole('checkbox', { checked: true })).toHaveCount(2);
    await search.fill('xyz');
    await expect(languages.getByRole('status')).toHaveText('No matches');
});

test('dates that are off cannot be picked, and times come in steps', async ({ page }) => {
    await open(page, 'forms/fields');
    await button(page, /^Day:/).click();
    await expect(page.locator('[data-date="2026-03-17"]')).toBeDisabled();
    await expect(page.locator('[data-date="2026-03-19"]')).toBeEnabled();
    await page.keyboard.press('Escape');
    await button(page, /^Time:/).click();
    await page.locator('[data-time="09:45"]').click();
    await expect(page.getByLabel('Time', { exact: false }).first()).toHaveValue('09:45');
    await button(page, 'Check').click();
    await expect(field(page, 'Subject')).toBeFocused();
});

for (const theme of ['light', 'dark']) {
    test(`every tab, step and mistake can be used by everyone in ${theme}`, async ({ page }) => {
        const check = async (what: string): Promise<void> => {
            const { violations } = await new AxeBuilder({ page }).include('main').analyze();
            expect(violations.map((violation) => [violation.id, violation.nodes.map((node) => `${node.target} ${node.failureSummary}`)]), what).toEqual([]);
        };

        await open(page, `forms/client?theme=${theme}`);
        await button(page, 'Save client').click();
        await expect(field(page, 'Name').first()).toBeFocused();
        await check('Person, with a mistake');

        for (const name of [/Contact/, /Care/, /Notes/]) {
            await tab(page, name).click();
            await check(String(name));
        }

        await open(page, `forms/wizard?theme=${theme}`);
        await field(page, 'Name').fill('Ada');
        await button(page, 'Next').click();
        await page.getByLabel('Doctor').selectOption({ index: 1 });
        await check('The second step');
        await button(page, 'Next').click();
        await expect(page.locator('.duo-summary')).toBeVisible();
        await check('The summary');
    });
}

test('tabs and steps work with only a keyboard', async ({ page }) => {
    await open(page, 'forms/client');
    await tab(page, /Person/).focus();
    await page.keyboard.press('ArrowRight');
    await expect(tab(page, /Contact/)).toBeFocused();
    await page.keyboard.press('Tab');
    await page.keyboard.type('ada@example.com');
    await expect(field(page, 'Email')).toHaveValue('ada@example.com');

    await open(page, 'forms/wizard');
    await field(page, 'Name').press('Enter');
    await expect(field(page, 'Name')).toHaveAttribute('aria-invalid', 'true');
    await page.keyboard.type('Ada');
    await page.keyboard.press('Enter');
    await expect(page.locator('[data-duo-step-count]')).toHaveText('Step 2 of 3');
    await page.keyboard.press('Tab');
    await expect(page.getByLabel('Doctor')).toBeFocused();
});
