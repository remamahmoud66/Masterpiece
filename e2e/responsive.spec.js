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

test('the phone bar: menu and search, the name in the middle, account and bag', async ({ page }) => {
  for (const lang of ['en', 'ar']) {
    await page.goto(`/baskets?lang=${lang}`);
    const middle = await page.locator('.nav .brand').boundingBox();
    const width = page.viewportSize().width;
    expect(Math.abs(middle.x + middle.width / 2 - width / 2), `${lang}: the name is centred`).toBeLessThan(3);
    for (const [role, name] of [
      ['button', /Menu|القائمة/],
      ['link', /Search|بحث/],
      ['link', /Login|تسجيل الدخول|دخول/],
      ['link', /Your gift|هديتك/],
    ]) {
      await expect(page.locator('.nav').getByRole(role, { name }).last(), `${lang} ${name}`).toBeVisible();
    }
  }
  // the search icon opens the products with the box ready to type in
  await page.goto('/baskets?lang=en');
  await page.locator('.nav').getByRole('link', { name: 'Search…' }).click();
  await expect(page).toHaveURL(/\/products$/);
  await expect(page.getByRole('searchbox')).toBeFocused();
});

test('the open menu is readable over the home cover, in light and dark', async ({ page }) => {
  for (const theme of ['light', 'dark']) {
    await page.goto('/?lang=en');
    await page.evaluate((t) => localStorage.setItem('salla.theme', t), theme);
    await page.reload();
    await page.getByRole('button', { name: 'Menu' }).click();
    const link = page.locator('.nav-links').getByRole('link', { name: 'Baskets' });
    await expect(link).toBeVisible();
    // the words and the panel behind them must not be the same colour (they were white on white)
    const [ink, paper] = await link.evaluate((a) => [
      getComputedStyle(a).color,
      getComputedStyle(a.closest('.nav-links')).backgroundColor,
    ]);
    expect(ink, theme).not.toBe(paper);
    const light = (c) =>
      c
        .match(/\d+/g)
        .slice(0, 3)
        .reduce((s, n) => s + Number(n), 0) / 3;
    expect(Math.abs(light(ink) - light(paper)), theme).toBeGreaterThan(100);
    await page.keyboard.press('Escape');
    await expect(link).toBeHidden();
  }
});
