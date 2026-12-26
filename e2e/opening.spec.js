import { test, expect } from '@playwright/test';

// The opening bow (maison.css "maison-veil"): nothing shows under it, and the page behind it wakes up after it lifts.
const veilColor = (page) => page.locator('#maison-veil').evaluate((el) => getComputedStyle(el).backgroundColor);
const filmPlays = (page) => page.waitForFunction(() => document.querySelector('.film-video')?.currentTime > 0);

test('the opening is solid on the first visit and on a refresh, then the film and the sections appear', async ({
  page,
}) => {
  await page.goto('/');
  const solid = await veilColor(page);
  expect(solid).toMatch(/^rgb\(/); // rgba(…) would let the half-loaded page show through

  for (const visit of ['first', 'refresh']) {
    if (visit === 'refresh') await page.reload();
    expect(await veilColor(page)).toBe(solid);
    await expect(page.locator('#maison-veil')).toBeHidden();
    await filmPlays(page);
    await expect(page.locator('#root main section').nth(3)).toBeAttached(); // cover, shelf, build your own, atelier
  }
});

test('coming back to the home page inside the shop, and with reduced motion, everything is there', async ({ page }) => {
  await page.goto('/products');
  await page.locator('header a[href="/"]').first().click();
  await expect(page.locator('#root main section').nth(3)).toBeAttached();
  await filmPlays(page);

  await page.emulateMedia({ reducedMotion: 'reduce' });
  await page.goto('/');
  await expect(page.locator('#maison-veil')).toBeHidden();
  await expect(page.locator('#root main section').nth(3)).toBeAttached();
});

test('the moon is white over the film and dark on the solid bar; the sign-in page has one ground', async ({ page }) => {
  const color = (selector, what) =>
    page
      .locator(selector)
      .first()
      .evaluate((el, name) => getComputedStyle(el)[name], what);

  await page.goto('/');
  expect(await color('.theme-switch', 'color')).toBe('rgb(255, 255, 255)');
  await page.goto('/products');
  expect(await color('.theme-switch', 'color')).not.toBe('rgb(255, 255, 255)');

  for (const theme of ['light', 'dark']) {
    await page.evaluate((value) => localStorage.setItem('salla.theme', value), theme);
    await page.goto('/login');
    await expect(page.locator('.auth-art')).toBeVisible();
    expect(await color('.auth-art', 'backgroundColor')).toBe(await color('body', 'backgroundColor'));
    expect(await color('.auth-art .logo-bow', 'color')).not.toBe(await color('body', 'backgroundColor'));
  }
});
