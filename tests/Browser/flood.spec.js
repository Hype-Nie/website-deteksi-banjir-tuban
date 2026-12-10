import { test, expect } from '@playwright/test';

const ROUTES = ['/', '/perbandingan', '/data-sampel', '/analisis', '/metodologi'];
// Exclude legal typographic signs (© ® ™) required by OpenStreetMap attribution.
const EMOJI_RE = /(?!\u00A9|\u00AE|\u2122)\p{Extended_Pictographic}/u;

test('map filters, method switch, disagreement points, dataset and CSV export', async ({ page }) => {
    const errors = [];
    page.on('pageerror', (err) => errors.push(err.message));

    await page.goto('/');
    await expect(page.locator('#visible-count')).toHaveText('7.062', { timeout: 15000 });
    await expect(page.locator('#count-sedang')).toHaveText('1.901');

    // Switch to Fuzzy C-Means and verify live count tween & sliding thumb update
    await page.getByRole('button', { name: 'Fuzzy C-Means', exact: true }).click();
    await expect(page.locator('#count-sedang')).toHaveText('1.919');
    await expect(page.locator('#count-rendah')).toHaveText('2.715');

    // Toggle basemap layer cleanly
    const osmBtn = page.getByRole('button', { name: 'Jalan OSM', exact: true });
    await osmBtn.click();
    await expect(osmBtn).toHaveAttribute('aria-pressed', 'true');

    // Collapsible filter drawer toggle works smoothly on desktop
    await expect(page.locator('#filter-sheet')).not.toHaveClass(/is-collapsed/);
    await page.locator('#filter-toggle').click();
    await expect(page.locator('#filter-sheet')).toHaveClass(/is-collapsed/);
    await page.locator('#filter-toggle').click();
    await expect(page.locator('#filter-sheet')).not.toHaveClass(/is-collapsed/);

    // Instant point search opens dedicated RIGHT floating inspector; Escape closes it
    await page.locator('#map-search').fill('Sawah');
    const firstHit = page.locator('#search-results .search-hit').first();
    await expect(firstHit).toBeVisible();
    await firstHit.click();
    await expect(page.locator('#point-detail')).toHaveClass(/has-point/);
    await expect(page.locator('#point-detail')).toContainText('Rincian koordinat');
    await page.keyboard.press('Escape');
    await expect(page.locator('#point-detail')).not.toHaveClass(/has-point/);

    // Transition-only filter (678 exact points) updates filter badge count
    await page.locator('#transition-only').check();
    await expect(page.locator('#visible-count')).toHaveText('678');
    await expect(page.locator('#filter-badge-count')).toHaveText('1');

    // Reset all filters -> back to 7.062 and hides badge
    await page.locator('#reset-filters').click();
    await expect(page.locator('#visible-count')).toHaveText('7.062');
    await expect(page.locator('#filter-badge-count')).toBeHidden();

    // Disagreement-only filter (18 exact points)
    await page.locator('#disagree-only').check();
    await expect(page.locator('#visible-count')).toHaveText('18');

    // Uncheck all risk tiers via neutral label rows -> honest empty state
    for (const tier of ['Tinggi', 'Sedang', 'Rendah']) {
        await page.locator(`.tier-check[data-tier="${tier}"]`).click();
    }
    await expect(page.locator('#visible-count')).toHaveText('0');
    await expect(page.locator('#map-loading')).toBeVisible();
    await expect(page.locator('#map-loading')).toContainText('Tidak ada titik yang cocok');

    // Dataset empty state
    await page.goto('/data-sampel?q=tidak-ada-titik-ini');
    await expect(page.getByRole('heading', { name: 'Tidak ada titik yang cocok' })).toBeVisible();

    // Dataset disagreement filter + dismissible filter chip + CSV download + jump to point on map
    await page.goto('/data-sampel?disagree=1');
    await expect(page.getByRole('link', { name: 'Hapus filter Beda model' })).toBeVisible();
    const downloadPromise = page.waitForEvent('download');
    await page.getByRole('link', { name: 'Unduh hasil filter' }).click();
    expect((await downloadPromise).suggestedFilename()).toBe('kerawanan-banjir-tuban.csv');

    await page.getByRole('link', { name: /Lihat titik/ }).first().click();
    await expect(page.locator('#point-detail')).toHaveClass(/has-point/, { timeout: 15000 });
    await expect(page.locator('#point-detail')).toContainText('Derajat keanggotaan FCM');
    await expect(page.locator('#copy-coords')).toBeVisible();

    // Clear selected point returns to honest empty dossier
    await page.locator('#clear-point').click();
    await expect(page.locator('#point-detail')).not.toHaveClass(/has-point/);

    // Interactive k=2..6 benchmark row syncs readout
    await page.goto('/perbandingan');
    await page.locator('tr[data-k="5"]').click();
    await expect(page.locator('#k-readout [data-r="k"]')).toHaveText('k = 5');
    await expect(page.locator('#k-readout [data-r="km_dbi"]')).toHaveText('0,7600');

    expect(errors).toEqual([]);
});

test('prediction post-interaction validation, range warning, real model inference and reset', async ({ page }) => {
    const errors = [];
    page.on('pageerror', (err) => errors.push(err.message));

    await page.goto('/analisis');

    // Before interaction: aria-invalid="false" and no visible field errors
    await expect(page.locator('#input-rainfall')).toHaveAttribute('aria-invalid', 'false');
    await expect(page.locator('#error-rainfall')).toBeHidden();

    // Empty submit activates validation and moves focus to first invalid field
    await page.locator('#predict-submit').click();
    await expect(page.locator('#input-rainfall')).toHaveAttribute('aria-invalid', 'true');
    await expect(page.locator('#prediction-error')).toBeVisible();

    // Out-of-range value triggers advisory note
    await page.locator('#input-rainfall').fill('4000');
    await expect(page.locator('#range-warning')).toBeVisible();

    // Fill exact notebook example and submit
    await page.locator('#example-input').click();
    await expect(page.locator('#range-warning')).toBeHidden();
    await page.locator('#predict-submit').click();

    await expect(page.locator('#prediction-output')).toContainText('Hasil analisis titik', { timeout: 15000 });
    await expect(page.locator('#prediction-output .risk-badge')).toHaveCount(2);
    await expect(page.locator('#prediction-output .risk-badge').first()).toContainText('Tinggi');
    await expect(page.locator('#prediction-output')).toContainText('Proyeksi PC1 / PC2');

    // Reset clears form and restores empty output panel
    await page.locator('#reset-form').click();
    await expect(page.locator('#prediction-output')).toContainText('Hasil analisis belum dibuat');
    await expect(page.locator('#input-rainfall')).toHaveAttribute('aria-invalid', 'false');

    // Quick preset for real Tuban transition zone sample runs real model inference
    await page.locator('[data-preset="transisi"]').click();
    await page.locator('#predict-submit').click();
    await expect(page.locator('#prediction-output')).toContainText('Zona transisi', { timeout: 15000 });

    expect(errors).toEqual([]);
});

test('theme toggle, mobile popover nav, zero overflow across breakpoints, no gradients/emojis/em-dash', async ({ page }) => {
    const errors = [];
    page.on('pageerror', (err) => errors.push(err.message));

    // Check gradients, emojis, and em dashes across all routes
    await page.setViewportSize({ width: 1440, height: 900 });
    for (const path of ROUTES) {
        await page.goto(path);
        const audit = await page.evaluate(() => {
            const text = document.body.innerText;
            const gradients = [];
            for (const sheet of document.styleSheets) {
                try {
                    for (const rule of sheet.cssRules) {
                        const css = rule.cssText || '';
                        if (/(linear|radial|conic)-gradient\(/i.test(css)) {
                            gradients.push(css.slice(0, 80));
                        }
                    }
                } catch {
                    // External Google Fonts stylesheet
                }
            }
            return {
                hasEmDash: text.includes('\u2014'),
                gradients,
                text,
            };
        });
        expect(audit.hasEmDash, `Em dash found on ${path}`).toBe(false);
        expect(audit.gradients, `Gradient found on ${path}`).toEqual([]);
        expect(EMOJI_RE.test(audit.text), `Emoji found on ${path}`).toBe(false);
    }

    // Light <-> Dark toggle updates meta color-scheme and real background color
    await page.goto('/perbandingan');
    const lightBg = await page.evaluate(() => getComputedStyle(document.documentElement).backgroundColor);
    await page.locator('#theme-toggle').click();
    const darkMeta = await page.locator('meta[name="color-scheme"]').getAttribute('content');
    expect(darkMeta).toBe('dark');
    const darkBg = await page.evaluate(() => getComputedStyle(document.documentElement).backgroundColor);
    expect(darkBg).not.toBe(lightBg);

    // Responsive overflow check in dark mode at 390px and 768px, and light mode at 1440px, 1024px, 390px
    for (const width of [1440, 1024, 768, 390]) {
        await page.setViewportSize({ width, height: 844 });
        for (const path of ROUTES) {
            await page.goto(path);
            const overflow = await page.evaluate(
                () => document.documentElement.scrollWidth > window.innerWidth + 1,
            );
            expect(overflow, `Horizontal overflow on ${path} at ${width}px`).toBe(false);
        }
    }

    // Toggle back to system light
    await page.locator('#theme-toggle').click();
    expect(await page.locator('meta[name="color-scheme"]').getAttribute('content')).toBe('light dark');

    // Mobile popover navigation ("Menu" button) + collapsed filter drawer by default + keyboard Escape
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/');
    await expect(page.locator('#filter-sheet')).toHaveClass(/is-collapsed/);
    const menuBtn = page.getByRole('button', { name: 'Menu' });
    await expect(menuBtn).toBeVisible();
    const box = await menuBtn.boundingBox();
    expect(box.height).toBeGreaterThanOrEqual(44);

    await menuBtn.click();
    const compLink = page.locator('#site-menu').getByRole('link', { name: 'Perbandingan model' });
    await expect(compLink).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(compLink).toBeHidden();

    await menuBtn.click();
    await compLink.click();
    await expect(page.getByRole('heading', { name: 'Perbandingan K-Means dan Fuzzy C-Means' })).toBeVisible();

    expect(errors).toEqual([]);
});
