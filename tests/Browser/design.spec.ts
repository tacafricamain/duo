import { expect, test, type Locator, type Page } from '@playwright/test';

// The rules in section 5 of ROADMAP.md that can be seen.
// The colours are the ones in the table there, so a change to the look has to be made in both places.

test.use({ baseURL: 'http://127.0.0.1:8200', viewport: { width: 1280, height: 800 }, colorScheme: 'light' });
test.describe.configure({ mode: 'parallel' });

const css = (locator: Locator, property: string, pseudo?: string): Promise<string> =>
    locator.evaluate((element, [name, part]) => getComputedStyle(element, part ?? undefined).getPropertyValue(name!), [property, pseudo] as const);

const BACKGROUND = 'rgb(248, 250, 253)';
const SHEET = 'rgb(255, 255, 255)';
const PRIMARY = 'rgb(11, 87, 208)';
const ACTIVE = 'rgb(194, 231, 255)';
const TEXT_MUTED = 'rgb(68, 71, 70)';
const HAIRLINE = 'rgb(196, 199, 197)';
const NONE = 'rgba(0, 0, 0, 0)';

const button = (page: Page, name: string): Locator => page.getByRole('button', { name, exact: true });

test('1. the bar and the navigation are one surface, and content is a sheet with a 28px corner', async ({ page }) => {
    await page.goto('examples/clients');

    for (const part of ['.duo-topbar', '.duo-nav', 'body']) await expect(page.locator(part)).toHaveCSS('background-color', BACKGROUND);
    for (const part of ['.duo-topbar', '.duo-nav']) {
        await expect(page.locator(part)).toHaveCSS('border-width', '0px');
        await expect(page.locator(part)).toHaveCSS('box-shadow', 'none');
    }
    await expect(page.locator('main')).toHaveCSS('background-color', SHEET);
    await expect(page.locator('main')).toHaveCSS('border-top-left-radius', '28px');
    await expect(page.locator('main')).toHaveCSS('border-top-right-radius', '0px');
});

test('2. the current page is a full pill, and section names are in sentence case', async ({ page }) => {
    await page.goto('examples/clients');

    const current = page.locator('.duo-nav-item[aria-current="page"]');
    await expect(current).toHaveText('Clients');
    await expect(current).toHaveCSS('background-color', ACTIVE);
    expect(parseFloat(await css(current, 'border-top-left-radius'))).toBeGreaterThan(24);
    await expect(page.locator('.duo-nav-label').first()).toHaveCSS('text-transform', 'none');
});

test('3. lists and tables have hairlines between rows and no frame', async ({ page }) => {
    await page.goto('examples/clients');
    await expect(page.locator('main .duo-list')).toHaveCSS('border-width', '0px');
    await expect(page.locator('main .duo-list-row').first()).toHaveCSS('border-bottom', `1px solid ${HAIRLINE}`);
    await expect(page.locator('main .duo-list-row').last()).toHaveCSS('border-bottom-width', '0px');

    await page.goto('gallery/containers');
    await expect(page.locator('.duo-table')).toHaveCSS('border-width', '0px');
    await expect(page.locator('.duo-table tbody tr').first().locator('td').first()).toHaveCSS('border-bottom', `1px solid ${HAIRLINE}`);
    await expect(page.locator('.duo-table tbody tr').last().locator('td').first()).toHaveCSS('border-bottom-width', '0px');
});

test('4. fields are tinted with the brand colour, never grey, and the underline shows focus', async ({ page }) => {
    for (const [color, strongest] of [['#0b57d0', 2], ['#146c2e', 1], ['#b3261e', 0]] as const) {
        await page.goto(`gallery/fields?color=${encodeURIComponent(color)}`);
        const box = page.locator('.duo-control').first();
        const channels = (await css(box, 'background-color')).match(/\d+/g)!.map(Number);
        expect(channels.indexOf(Math.max(...channels)), `${color} gives ${channels}`).toBe(strongest);
    }

    await page.goto('gallery/fields');
    const box = page.locator('.duo-control').first();
    await expect(box).toHaveCSS('border-top-left-radius', '8px');
    await expect(box).toHaveCSS('border-bottom-left-radius', '0px');
    await expect(box).toHaveCSS('box-shadow', `${TEXT_MUTED} 0px -1px 0px 0px inset`);
    await page.getByLabel('Full name').focus();
    await expect(box).toHaveCSS('box-shadow', `${PRIMARY} 0px -2px 0px 0px inset`);
});

test('5. labels are above fields, with small helper text below', async ({ page }) => {
    await page.goto('gallery/fields');

    const field = page.locator('.duo-field').first();
    const [label, box, hint] = await Promise.all(['label', '.duo-control', '.duo-field-hint'].map((part) => field.locator(part).boundingBox()));
    expect(label!.y + label!.height).toBeLessThanOrEqual(box!.y);
    expect(box!.y + box!.height).toBeLessThanOrEqual(hint!.y);
    await expect(field.locator('.duo-field-hint')).toHaveCSS('color', TEXT_MUTED);
    await expect(field.locator('.duo-field-hint')).toHaveCSS('font-size', '13px');
    await expect(field.locator('label')).toHaveCSS('text-transform', 'none');
});

test('6. dialogs are white with 28px corners, a large title and the actions at the bottom right', async ({ page }) => {
    await page.goto('gallery/overlays');
    await button(page, 'New client').click();

    const dialog = page.getByRole('dialog', { name: 'New client' });
    await expect(dialog).toHaveCSS('background-color', SHEET);
    await expect(dialog).toHaveCSS('border-top-left-radius', '28px');
    await expect(dialog.locator('.duo-dialog-title')).toHaveCSS('font-size', '24px');
    await expect(dialog.locator('.duo-dialog-title')).toHaveCSS('font-weight', '400');
    await expect(dialog.locator('.duo-dialog-head')).toHaveCSS('border-bottom-width', '0px');

    // It rises while it opens, so measure once it stands still.
    await dialog.evaluate((element) => Promise.all(element.getAnimations().map((animation) => animation.finished)));
    const [box, save] = [await dialog.boundingBox(), await dialog.getByRole('button', { name: 'Save client' }).boundingBox()];
    expect(box!.x + box!.width - save!.x - save!.width).toBeLessThanOrEqual(26);
    expect(box!.y + box!.height - save!.y - save!.height).toBeLessThanOrEqual(26);
    await expect(dialog.getByRole('button', { name: 'Cancel' })).toHaveCSS('background-color', NONE);
    await expect(dialog.getByRole('button', { name: 'Save client' })).toHaveCSS('background-color', PRIMARY);
});

test('7. buttons are pills in five kinds', async ({ page }) => {
    await page.goto('gallery/buttons');

    const kinds = { 'Add client': PRIMARY, Tonal: ACTIVE, Outlined: NONE, Text: NONE, Delete: 'rgb(179, 38, 30)' };
    for (const [name, color] of Object.entries(kinds)) {
        const one = button(page, name).first();
        await expect(one).toHaveCSS('background-color', color);
        expect(parseFloat(await css(one, 'border-top-left-radius'))).toBeGreaterThanOrEqual(20);
    }
    await expect(button(page, 'Outlined')).toHaveCSS('border-top-width', '1px');
});

test('8. a few options are chips or a segmented button', async ({ page }) => {
    await page.goto('gallery/choices');

    await expect(page.locator('.duo-segment', { hasText: 'Online' })).toHaveCSS('background-color', ACTIVE);
    await page.locator('.duo-segment', { hasText: 'In person' }).click();
    await expect(page.locator('.duo-segment', { hasText: 'In person' })).toHaveCSS('background-color', ACTIVE);
    await expect(page.locator('.duo-segment', { hasText: 'Online' })).toHaveCSS('background-color', NONE);
    await expect(page.locator('.duo-chip', { hasText: 'Active' })).toHaveCSS('background-color', ACTIVE);
});

test('9. tabs have a 3px rounded underline', async ({ page }) => {
    await page.goto('gallery/containers');

    const tab = page.getByRole('tab', { name: 'Summary' });
    expect(await css(tab, 'border-bottom-width', '::after')).toBe('3px');
    expect(await css(tab, 'border-bottom-color', '::after')).toBe(PRIMARY);
    expect(await css(tab, 'border-top-left-radius', '::after')).toBe('3px');
});

test('10. a side sheet comes from the right, or from the left in right-to-left languages', async ({ page }) => {
    for (const [dir, side] of [['ltr', 'right'], ['rtl', 'left']]) {
        await page.goto(`gallery/overlays?dir=${dir}`);
        await button(page, 'Notifications').click();
        const sheet = page.getByRole('dialog', { name: 'Notifications' });
        await expect(sheet).toHaveCSS('translate', 'none');
        await expect.poll(async () => { const box = await sheet.boundingBox(); return side === 'right' ? 1280 - box!.x - box!.width : box!.x; }).toBe(0);
        expect((await sheet.boundingBox())!.height).toBe(800);
    }
});

test('11. icons are drawn from one set and are hidden from screen readers', async ({ page }) => {
    await page.goto('gallery/icons');

    expect(await page.locator('main svg').count()).toBeGreaterThan(190);
    expect(await page.locator('svg.duo-icon:not([viewBox="0 -960 960 960"])').count()).toBe(0);
    expect(await page.locator('svg:not([aria-hidden="true"])').count()).toBe(0);
});

test('12. the focus layout keeps Close, the title and Save in view', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 400 });
    await page.goto('examples/focus');
    await page.mouse.wheel(0, 2000);
    await expect.poll(() => page.evaluate(() => scrollY)).toBeGreaterThan(100);

    for (const part of [page.getByRole('link', { name: 'Close' }), page.getByRole('heading', { name: 'New assessment' }), button(page, 'Save assessment')]) await expect(part).toBeInViewport();
});

test('13. an empty list has a picture, one line and the next thing to do', async ({ page }) => {
    await page.goto('gallery/status');

    const empty = page.locator('.duo-empty', { hasText: 'No clients yet' });
    await expect(empty.locator('svg').first()).toBeVisible();
    await expect(empty.getByRole('button', { name: 'Add client' })).toBeVisible();
});

test('15. raised surfaces have a hairline, or a soft shadow when it is switched on', async ({ page }) => {
    await page.goto('gallery/overlays');
    await button(page, 'Actions for Ngozi').click();
    const menu = page.getByRole('menu', { name: 'Actions for Ngozi' });

    await expect(menu).toHaveCSS('box-shadow', `${HAIRLINE} 0px 0px 0px 1px`);
    await page.evaluate(() => document.documentElement.setAttribute('data-duo-shadows', ''));
    expect(await css(menu, 'box-shadow')).toContain('24px');
});

test('text is Google Sans, 14px, and page titles are large and regular', async ({ page }) => {
    await page.goto('examples/clients', { waitUntil: 'networkidle' });

    await expect(page.locator('body')).toHaveCSS('font-size', '14px');
    await expect(page.locator('h1')).toHaveCSS('font-size', '36px');
    await expect(page.locator('h1')).toHaveCSS('font-weight', '400');
    expect(await page.evaluate(() => [...document.fonts].some((font) => font.family.includes('Google Sans') && font.status === 'loaded'))).toBe(true);
});

test('dark uses its own colours, for the page or for one part of it', async ({ page }) => {
    await page.goto('gallery/fields?theme=dark');
    await expect(page.locator('body')).toHaveCSS('background-color', 'rgb(27, 27, 27)');
    await expect(page.locator('main')).toHaveCSS('background-color', 'rgb(19, 19, 20)');
    await expect(button(page, 'Save client')).toHaveCSS('background-color', 'rgb(168, 199, 250)');

    await page.goto('gallery/fields?theme=light');
    await page.locator('form').evaluate((form) => form.setAttribute('data-duo-theme', 'dark'));
    await expect(page.locator('main')).toHaveCSS('background-color', SHEET);
    await expect(page.locator('form')).toHaveCSS('background-color', 'rgb(19, 19, 20)');
});

test('an app chooses one colour and its own CSS wins over ours', async ({ page }) => {
    await page.goto('gallery/buttons?color=%237c3aed');
    await expect(button(page, 'Add client').first()).toHaveCSS('background-color', 'rgb(124, 58, 237)');

    await page.goto('./');
    await expect(page.getByTestId('hidden')).toHaveCSS('position', 'absolute');
    await expect(page.getByTestId('override')).toHaveCSS('position', 'static');
});

test("works next to Tailwind: above its reset, below its utilities", async ({ page }) => {
    // What Tailwind 4 puts on the page, cut down to the parts that could clash.
    await page.route('**/gallery/buttons', async (route) => {
        const response = await route.fetch();
        const tailwind = `<style>@layer theme, base, components, utilities;
            @layer base { *, ::before, ::after { margin: 0; padding: 0; border: 0 solid; } button { font: inherit; border-radius: 0; background-color: transparent; } svg { display: block; } }
            @layer utilities { .px-10 { padding-inline: 2.5rem; } .bg-black { background-color: #000; } }</style>`;
        await route.fulfill({ response, body: (await response.text()).replace('</head>', `${tailwind}</head>`) });
    });
    await page.goto('gallery/buttons');

    const one = button(page, 'Tonal');
    await expect(one).toHaveCSS('padding-left', '24px');
    await expect(one).toHaveCSS('background-color', ACTIVE);
    await one.evaluate((element) => element.classList.add('px-10', 'bg-black'));
    await expect(one).toHaveCSS('padding-left', '40px');
    await expect(one).toHaveCSS('background-color', 'rgb(0, 0, 0)');
});

test.describe('on a phone', () => {
    test.use({ viewport: { width: 375, height: 740 } });

    test('navigation is a bottom bar, and the rest is in a drawer', async ({ page }) => {
        await page.goto('examples/clients');

        await expect(page.locator('.duo-bottom-bar')).toBeInViewport();
        await expect(page.locator('.duo-nav')).not.toBeVisible();
        await button(page, 'Main menu').click();
        await expect(page.locator('.duo-nav')).toBeInViewport();
    });

    test('dialogs with a form fill the screen, and short questions do not', async ({ page }) => {
        await page.goto('gallery/overlays');
        await button(page, 'New client').click();
        const dialog = page.getByRole('dialog', { name: 'New client' });
        await expect.poll(async () => dialog.boundingBox()).toEqual({ x: 0, y: 0, width: 375, height: 740 });
        await expect(dialog.getByRole('button', { name: 'Save client' })).toBeInViewport();
        await page.keyboard.press('Escape');

        await button(page, 'Delete…').click();
        expect((await page.getByRole('dialog', { name: 'Delete this client?' }).boundingBox())!.height).toBeLessThan(400);
    });

    test('filters and the calendar come from the bottom', async ({ page }) => {
        await page.goto('gallery/overlays');
        await button(page, 'Filters').click();
        const sheet = page.getByRole('dialog', { name: 'Filters' });
        await expect.poll(async () => { const box = await sheet.boundingBox(); return box!.y + box!.height; }).toBe(740);
        expect((await sheet.boundingBox())!.height).toBeLessThan(400);

        await page.goto('gallery/pickers');
        await page.getByRole('button', { name: /^Date of birth/ }).click();
        const box = await page.locator('.duo-calendar').boundingBox();
        expect([box!.x, box!.width, box!.y + box!.height]).toEqual([0, 375, 740]);
    });

    test('the status in a list moves below the name', async ({ page }) => {
        await page.goto('examples/clients');
        const row = page.locator('.duo-list-row').first();
        const [text, status] = [await row.locator('.duo-list-text').boundingBox(), await row.locator('.duo-list-status').boundingBox()];
        expect(status!.y).toBeGreaterThanOrEqual(text!.y + text!.height);
        expect(status!.x).toBe(text!.x);
    });

    test('everything you tap is at least 48 pixels', async ({ page }) => {
        const small: string[] = [];

        for (const path of ['gallery/buttons', 'gallery/choices', 'gallery/fields', 'gallery/pickers', 'gallery/containers', 'examples/clients', 'examples/sign-in']) {
            await page.goto(path);
            small.push(...await page.evaluate(() => {
                const found: string[] = [];

                for (const element of document.querySelectorAll<HTMLElement>('button, a[href]:not(.duo-link, .duo-breadcrumbs a, .duo-row-link, p a, .duo-skip), label:has(input), input:not([type="hidden"], label input, .duo-control input, .duo-search input), select')) {
                    if (!element.checkVisibility({ visibilityProperty: true, opacityProperty: true }) || element.closest('.duo-chip > button, .duo-search')) continue;
                    const box = element.getBoundingClientRect();
                    const extra = getComputedStyle(element, '::before');
                    const grow = extra.content === 'none' ? [0, 0] : [parseFloat(extra.top), parseFloat(extra.left)];
                    const [height, width] = [box.height - 2 * (grow[0] || 0), box.width - 2 * (grow[1] || 0)];
                    if (height < 47.5 || width < 47.5) found.push(`${location.pathname} ${element.className || element.tagName} ${element.textContent!.trim().slice(0, 20)}: ${width.toFixed()}x${height.toFixed()}`);
                }

                return found;
            }));
        }

        expect(small).toEqual([]);
    });
});

test('contrast themes of Windows still show what is chosen, on and filled', async ({ browser }) => {
    const page = await browser.newPage({ forcedColors: 'active' });
    const background = (selector: string) => page.locator(selector).first().evaluate((element) => getComputedStyle(element).backgroundColor);

    await page.goto('http://127.0.0.1:8200/gallery/choices');
    const highlight = await background('.duo-switch:checked');
    expect(await background('.duo-switch:not(:checked)')).not.toBe(highlight);
    expect(await background('.duo-checkbox:checked')).toBe(highlight);
    expect(await background('.duo-segment:has(:checked)')).toBe(highlight);
    expect(await background('.duo-segment:not(:has(:checked))')).not.toBe(highlight);
    expect(await background('.duo-chip:has(:checked)')).toBe(highlight);
    expect(await background('.duo-nav-item[aria-current]')).toBe(highlight);

    await page.goto('http://127.0.0.1:8200/gallery/status');
    expect(await background('.duo-meter-track > div')).toBe(highlight);
    await page.close();
});
