import { expect, test } from '@playwright/test';

test('sign in, and add, find, change and delete a client', async ({ page, isMobile }, { project }) => {
    const problems: string[] = [];
    page.on('console', (message) => message.type() === 'error' && problems.push(message.text()));
    page.on('pageerror', (error) => problems.push(String(error)));
    page.on('response', (response) => response.status() >= 400 && problems.push(`${response.status()} ${response.url()}`));

    const name = `Ngozi Okafor, ${project.name}`;
    const row = page.locator('[data-duo-key]').filter({ hasText: name });
    const message = page.locator('.duo-snackbar').last();
    const dialog = page.locator('dialog[open]');

    await page.goto('/admin');
    await page.getByLabel('Email').fill('ada@example.com');
    await page.getByLabel('Password', { exact: true }).fill(process.env.QUICK_START_PASSWORD!);
    await page.getByRole('button', { name: 'Sign in' }).click();
    await expect(page).toHaveURL(/\/admin$/);

    // The menu is in a drawer on a phone.
    if (isMobile) await page.getByRole('button', { name: /menu|navigation/i }).first().click();
    await page.getByRole('link', { name: 'Clients' }).filter({ visible: true }).first().click();
    await expect(page.getByRole('heading', { name: 'Clients', level: 1 })).toBeVisible();

    // Add one. What is wrong is said beside the field.
    await page.getByRole('link', { name: 'New client' }).filter({ visible: true }).first().click();
    await expect(page).toHaveURL(/\/clients\/create$/);
    await page.getByLabel('Email').fill(`${project.name}@example.com`);
    await page.getByLabel('Name').evaluate((field) => field.removeAttribute('required'));
    await page.getByRole('button', { name: 'Create', exact: true }).click();
    await expect(page.getByText('The name field is required.')).toBeVisible();
    await page.getByLabel('Name').fill(name);
    await page.getByRole('button', { name: 'Create', exact: true }).click();
    await expect(message).toContainText('Client created');
    await expect(page).toHaveURL(/\/clients(\?.*)?$/);
    await expect(row).toBeVisible();

    // Find it.
    await page.getByRole('searchbox').first().fill('nobody');
    await expect(row).toHaveCount(0);
    await page.getByRole('searchbox').first().fill(name.toLowerCase());
    await expect(row).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);

    // Change it.
    await row.getByText(name).first().click();
    await expect(page).toHaveURL(/\/clients\/\d+\/edit$/);
    await expect(page.getByLabel('Email')).toHaveValue(`${project.name}@example.com`);
    await page.getByLabel('Email').fill(`new-${project.name}@example.com`);
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    await expect(message).toContainText('Changes saved');
    await page.reload();
    await expect(page.getByLabel('Email')).toHaveValue(`new-${project.name}@example.com`);

    // Delete it, and bring it back.
    await page.getByRole('button', { name: 'Delete' }).filter({ visible: true }).first().click();
    await dialog.getByRole('button', { name: 'Delete' }).click();
    await expect(page).toHaveURL(/\/clients(\?.*)?$/);
    await expect(row).toHaveCount(0);
    await page.getByRole('button', { name: 'Undo' }).click();
    await expect(row).toBeVisible();
    await page.reload();
    await expect(row).toBeVisible();

    expect(problems).toEqual([]);
});
