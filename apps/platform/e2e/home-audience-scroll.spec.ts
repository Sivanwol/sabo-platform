import { expect, test } from '@playwright/test';

const SCROLL_TOLERANCE_PX = 8;

async function sectionTop(page: import('@playwright/test').Page) {
    return page.locator('#prices').evaluate((el) => el.getBoundingClientRect().top);
}

/**
 * Bring the control into view, snapshot #prices top, activate it, then assert
 * the section did not jump from content above reflowing.
 */
async function toggleAudienceAndAssertAnchored(
    page: import('@playwright/test').Page,
    name: string,
    nextCompareName: string,
) {
    const prices = page.locator('#prices');
    const button = prices.getByRole('button', { name });
    await expect(button).toBeVisible();
    await button.evaluate((el) => {
        el.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    });
    const before = await sectionTop(page);

    // Programmatic click still fires React onClick; pair with pointerdown so the
    // page's scroll-anchor arming sees the pre-focus layout.
    await button.dispatchEvent('pointerdown');
    await button.evaluate((el: HTMLButtonElement) => {
        el.click();
    });

    await expect(
        prices.getByRole('button', { name: nextCompareName }),
    ).toBeVisible({ timeout: 5000 });

    await expect
        .poll(async () => Math.abs((await sectionTop(page)) - before))
        .toBeLessThanOrEqual(SCROLL_TOLERANCE_PX);
}

test('pricing section stays anchored when toggling audience', async ({ page }) => {
    await page.goto('/', { waitUntil: 'networkidle' });

    const prices = page.locator('#prices');
    await prices.evaluate((el) => {
        el.scrollIntoView({ block: 'start', inline: 'nearest' });
    });
    await expect
        .poll(async () => Math.abs(await sectionTop(page)))
        .toBeLessThan(64);

    // none → customer (chips → compare-courier)
    await toggleAudienceAndAssertAnchored(
        page,
        'אני לקוח',
        'לבדיקה מנויים לשליחים',
    );
    // customer → courier
    await toggleAudienceAndAssertAnchored(
        page,
        'לבדיקה מנויים לשליחים',
        'לבדיקה מנויים ללקוחות',
    );
    // courier → customer
    await toggleAudienceAndAssertAnchored(
        page,
        'לבדיקה מנויים ללקוחות',
        'לבדיקה מנויים לשליחים',
    );
});
