import { test, expect } from '@playwright/test';
import { watchForErrors } from './helpers.js';

// A visitor who is not signed in.

test('every public page opens without an error', async ({ page }) => {
  const problems = watchForErrors(page);
  for (const path of [
    '/',
    '/baskets',
    '/products',
    '/ready-made',
    '/cards',
    '/login',
    '/register',
    '/forgot-password',
  ]) {
    const response = await page.goto(path);
    expect(response.status(), path).toBe(200);
    await expect(page.locator('h1').first(), path).toBeVisible();
  }
  expect(problems).toEqual([]);
});

test('an unknown address shows the not-found page', async ({ page }) => {
  const response = await page.goto('/no-such-page');
  expect(response.status()).toBe(404);
  await expect(page.locator('h1')).toBeVisible();
});

test('the shop switches to Arabic, right to left, and back', async ({ page }) => {
  await page.goto('/products');
  await page.getByRole('link', { name: 'العربية' }).first().click();
  await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  await expect(page.locator('html')).toHaveAttribute('lang', 'ar');
  await expect(page.getByRole('link', { name: 'English' }).first()).toBeVisible();

  await page.getByRole('link', { name: 'English' }).first().click();
  await expect(page.locator('html')).toHaveAttribute('dir', 'ltr');
});

test('dark mode is remembered after a reload', async ({ page }) => {
  await page.goto('/');
  await page.getByRole('button', { name: 'Dark mode' }).click();
  await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark');
  await page.reload();
  await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark');
  await page.getByRole('button', { name: 'Light mode' }).click();
  await expect(page.locator('html')).not.toHaveAttribute('data-theme', 'dark');
});

test('searching the products narrows the list', async ({ page }) => {
  await page.goto('/products');
  const cards = page.locator('main article');
  await expect(cards.first()).toBeVisible();
  const all = await cards.count();
  await page
    .getByRole('searchbox', { name: 'Search products…' })
    .or(page.getByRole('textbox', { name: 'Search products…' }))
    .fill('croissant');
  await expect.poll(() => cards.count()).toBeLessThan(all);
  const names = await page.locator('main article a.item-name').allTextContents();
  expect(names.length).toBeGreaterThan(0);
  for (const name of names) {
    expect(name.toLowerCase()).toContain('croissant');
  }
});

test('a visitor is asked to sign in before checkout, with the way back kept', async ({ page }) => {
  await page.goto('/checkout');
  await expect(page).toHaveURL(/\/login\?back=%2Fcheckout/);
});

test('security researchers can find how to report a problem (security.txt)', async ({ request }) => {
  const response = await request.get('/.well-known/security.txt');
  expect(response.status()).toBe(200);
  const text = await response.text();
  expect(text).toMatch(/^Contact: mailto:/m);
  expect(new Date(text.match(/^Expires: (.+)$/m)[1]).getTime()).toBeGreaterThan(Date.now());
});
