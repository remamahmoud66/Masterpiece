import { test, expect } from '@playwright/test';

// The opening bow (maison.css "maison-veil"): nothing shows under it, and the page behind it wakes up after it lifts.
const veilColor = (page) => page.locator('#maison-veil').evaluate((el) => getComputedStyle(el).backgroundColor);
// Once the bow has lifted the film is asked for, and it plays. The browser on GitHub cannot play MP4 at all, so there
// only the first half is checked.
async function filmPlays(page) {
  await expect(page.locator('.film-video')).toHaveAttribute('preload', 'auto');
  const canPlay = await page.evaluate(() =>
    document.createElement('video').canPlayType('video/mp4; codecs="avc1.42E01E"'),
  );
  if (canPlay) await page.waitForFunction(() => document.querySelector('.film-video')?.currentTime > 0);
}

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
  // toHaveCSS waits: a page's own stylesheet can arrive a moment after the page is drawn
  const white = 'rgb(255, 255, 255)';
  await page.goto('/');
  await expect(page.locator('.theme-switch').first()).toHaveCSS('color', white);
  await page.goto('/products');
  await expect(page.locator('.theme-switch').first()).not.toHaveCSS('color', white);

  for (const theme of ['light', 'dark']) {
    await page.evaluate((value) => localStorage.setItem('salla.theme', value), theme);
    await page.goto('/login');
    const ground = await page.locator('body').evaluate((el) => getComputedStyle(el).backgroundColor);
    await expect(page.locator('.auth-art')).toHaveCSS('background-color', ground);
    await expect(page.locator('.auth-art .logo-bow')).not.toHaveCSS('color', ground);
  }
});
