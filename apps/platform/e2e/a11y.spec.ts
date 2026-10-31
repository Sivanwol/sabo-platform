import { AxeBuilder } from '@axe-core/playwright';
import { expect, test } from '@playwright/test';

const WCAG_TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'] as const;

/** Guest routes that always exist. CMS slug is optional when none is published. */
const ALWAYS = [
    '/',
    '/shaliach',
    '/esek',
    '/accessibility',
    '/login',
    '/register/shaliach',
    '/register/esek',
] as const;

async function axeScan(page: import('@playwright/test').Page, path: string) {
    await page.goto(path, { waitUntil: 'networkidle' });

    const results = await new AxeBuilder({ page })
        .withTags([...WCAG_TAGS])
        // Third-party toolbar markup is outside our control.
        .exclude('._access-icon, ._access-menu, ._access')
        .analyze();

    expect(results.violations, JSON.stringify(results.violations, null, 2)).toEqual([]);
}

for (const path of ALWAYS) {
    test(`axe WCAG AA: ${path}`, async ({ page }) => {
        await axeScan(page, path);
    });
}

test('axe WCAG AA: first published CMS page when available', async ({ page, request }) => {
    // Soft discovery: any non-reserved guest path that returns 200 with content article.
    const candidates = ['/terms', '/privacy', '/cookies'];
    let found: string | null = null;

    for (const path of candidates) {
        const res = await request.get(path);
        if (res.ok()) {
            found = path;
            break;
        }
    }

    test.skip(!found, 'no guest content-like page available');
    await axeScan(page, found!);
});
