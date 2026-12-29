import { expect, test } from '@playwright/test';

// Takes a picture of every page, and compares it with the one taken before. The pictures aren't in the repository:
// fonts look different on every system, and CI makes its own from the main branch.
//
//   npm run test:screenshots -- --update-snapshots    before your change
//   npm run test:screenshots                          after it

test.use({ baseURL: 'http://127.0.0.1:8200' });
test.describe.configure({ mode: 'parallel' });

const pages = ['', 'gallery/buttons', 'gallery/status', 'gallery/fields', 'gallery/choices', 'gallery/pickers', 'gallery/containers', 'gallery/overlays', 'gallery/icons', 'gallery/live', 'forms/fields', 'forms/client', 'forms/wizard', 'actions/every', 'examples/clients', 'examples/client', 'examples/focus', 'examples/sign-in'];

for (const path of pages) {
    for (const theme of ['light', 'dark']) {
        test(`${path || 'home'} in ${theme}`, async ({ page }) => {
            for (const width of [320, 768, 1440]) {
                await page.setViewportSize({ width, height: 900 });
                await page.goto(`${path}?theme=${theme}`, { waitUntil: 'networkidle' });
                await expect.soft(page).toHaveScreenshot(`${path.replace('/', '-') || 'home'}-${theme}-${width}.png`, { fullPage: true });
            }
        });
    }
}
