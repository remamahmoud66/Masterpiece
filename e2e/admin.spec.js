import { test, expect } from '@playwright/test';
import { AS_ADMIN, AS_CUSTOMER, watchForErrors } from './helpers.js';

test('a visitor is sent to sign in', async ({ page }) => {
  await page.goto('/admin');
  await expect(page).toHaveURL(/\/login\?back=%2Fadmin/);
});

test.describe('as a customer', () => {
  test.use({ storageState: AS_CUSTOMER });

  test('a customer is refused', async ({ page }) => {
    await page.goto('/admin');
    await expect(page.getByRole('heading', { level: 1 })).toContainText('This door is');
  });
});

test.describe('as the admin', () => {
  test.use({ storageState: AS_ADMIN });

  test('every admin page opens without an error', async ({ page }) => {
    const problems = watchForErrors(page);
    for (const path of [
      '/admin',
      '/admin/orders',
      '/admin/insights',
      '/admin/products',
      '/admin/baskets',
      '/admin/ready-made',
      '/admin/cards',
      '/admin/categories',
      '/admin/customers',
      '/admin/subscribers',
      '/admin/security',
    ]) {
      await page.goto(path);
      await expect(page.getByRole('heading', { level: 1 }), path).toBeVisible();
    }
    expect(problems).toEqual([]);
  });

  test('scrolling over a number that was just typed scrolls the form, it does not change the number', async ({
    page,
  }) => {
    await page.setViewportSize({ width: 1280, height: 600 });
    await page.goto('/admin/products');
    await page.getByRole('button', { name: /New product/ }).click();
    const form = page.getByRole('dialog', { name: 'New product' });
    for (const [name, value] of [
      ['Price (JOD)', '6.5'],
      ['Stock', '10'],
    ]) {
      const field = form.getByRole('spinbutton', { name });
      await field.fill(value);
      await field.hover();
      const before = (await field.boundingBox()).y;
      await page.mouse.wheel(0, 120);
      await expect.poll(async () => (await field.boundingBox()).y).toBeLessThan(before);
      await expect(field).toHaveValue(value);
      await page.mouse.wheel(0, -400);
      await expect(field).toHaveValue(value);
    }
  });

  test('the admin adds a product, it shows in the shop, then removes it', async ({ page }) => {
    const problems = watchForErrors(page);
    const name = `Test Honey Jar ${Date.now()}`;
    await page.goto('/admin/products');
    await page.getByRole('button', { name: /New product/ }).click();

    const form = page.getByRole('dialog', { name: 'New product' });
    await form.getByRole('button', { name: 'Save' }).click(); // empty: the server names the missing fields
    await expect(form).toContainText(/required/i);

    await form.getByRole('textbox', { name: 'Name (English)' }).fill(name);
    await form.getByRole('textbox', { name: 'Name (Arabic)' }).fill('مرطبان عسل تجريبي');
    await form.getByRole('combobox', { name: 'Category' }).selectOption({ label: 'Sweets' });
    await form.getByRole('spinbutton', { name: 'Price (JOD)' }).fill('3.5');
    await form.getByRole('spinbutton', { name: 'Stock' }).fill('7');
    await form.getByRole('button', { name: 'Save' }).click();
    await expect(form).toBeHidden();
    await expect(page.getByRole('row', { name: new RegExp(name) })).toContainText('3.50 JOD');

    await page.goto('/products');
    await page
      .getByRole('textbox', { name: 'Search products…' })
      .or(page.getByRole('searchbox', { name: 'Search products…' }))
      .fill('Test Honey Jar');
    await expect(page.locator('main article a.item-name', { hasText: name })).toBeVisible();

    await page.goto('/admin/products');
    page.once('dialog', (dialog) => dialog.accept());
    await page.getByRole('button', { name: `Delete — ${name}` }).click();
    await expect(page.getByRole('row', { name: new RegExp(name) })).toHaveCount(0);

    expect(problems).toEqual([]);
  });
});
