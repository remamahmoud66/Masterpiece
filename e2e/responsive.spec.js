import { test, expect } from '@playwright/test';
import { AS_CUSTOMER } from './helpers.js';

// Runs on a phone screen (Pixel 7): nothing may be wider than the screen.

const wider = (page) =>
  page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);

test('shop pages fit a phone screen in English and Arabic', async ({ page }) => {
  for (const lang of ['en', 'ar']) {
    await page.goto(`/?lang=${lang}`);
    for (const path of ['/', '/baskets', '/products', '/ready-made', '/cards', '/login', '/register']) {
      await page.goto(path);
      await expect(page.locator('h1').first()).toBeVisible();
      expect(await wider(page), `${lang} ${path}`).toBeLessThanOrEqual(0);
    }
  }
});

test.describe('signed in', () => {
  test.use({ storageState: AS_CUSTOMER });

  test('account pages fit a phone screen', async ({ page }) => {
    for (const path of ['/my-basket', '/favorites', '/occasions', '/profile', '/checkout']) {
      await page.goto(path);
      await expect(page.locator('main')).toBeVisible();
      expect(await wider(page), path).toBeLessThanOrEqual(0);
    }
  });
});
