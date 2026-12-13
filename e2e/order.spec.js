import { test, expect } from '@playwright/test';
import { AS_CUSTOMER, emptyCart, watchForErrors } from './helpers.js';

test.use({ storageState: AS_CUSTOMER });
test.beforeEach(({ page }) => emptyCart(page));

// A customer builds a gift, orders it with cash on delivery, then cancels it. Runs on the test database only.

const BASKET = 'Kraft Gift Box'; // 2.50 JOD
const PRODUCT = "Za'atar & Olive Oil Croissant"; // 2.25 JOD

async function buildGift(page) {
  await page.goto('/baskets');
  await page.getByRole('button', { name: `Select — ${BASKET}` }).click();
  await expect(page.getByRole('button', { name: `Selected — ${BASKET}` })).toBeVisible();
  await page.getByRole('link', { name: 'Next: fill it' }).click();
  await expect(page).toHaveURL(/\/products/);
  await page.getByRole('button', { name: `Add — ${PRODUCT}` }).click();
  await expect(page.getByRole('button', { name: `Remove — ${PRODUCT}` })).toBeVisible();
}

test('a customer orders a gift and cancels it; the totals add up', async ({ page }) => {
  const problems = watchForErrors(page);
  await buildGift(page);

  await page.getByRole('link', { name: 'Next: the card' }).click();
  await expect(page).toHaveURL(/\/cards/);
  await page.getByRole('link', { name: 'Skip the card' }).click();
  await expect(page).toHaveURL(/\/checkout/);

  // basket 2.50 + croissant 2.25 + delivery 2 = 6.75
  await expect(page.getByRole('complementary').filter({ hasText: 'Place order' })).toContainText(/Total\s*6\.75 JOD/);

  await page.getByRole('radio', { name: /Let them choose/ }).check();
  await page.getByRole('textbox', { name: 'Full name' }).fill('Sara Haddad');
  await page.getByRole('textbox', { name: 'Phone number' }).fill('0791112223');
  await page.getByRole('button', { name: 'Continue' }).click();
  await expect(page.getByRole('radio', { name: /Cash on delivery/ })).toBeChecked();
  await page.getByRole('button', { name: 'Place order' }).click();

  await expect(page).toHaveURL(/\/orders\/SL-[0-9]{6}-[A-Z0-9]{4}\/thank-you/);
  const reference = page.url().match(/SL-[0-9]{6}-[A-Z0-9]{4}/)[0];

  await page.goto(`/my-basket/${reference}`);
  await expect(page.getByText(reference).first()).toBeVisible();
  await expect(page.locator('main')).toContainText('6.75');
  page.once('dialog', (dialog) => dialog.accept());
  await page.getByRole('button', { name: 'Cancel order' }).click();
  await expect(page.getByText('This order was cancelled.')).toBeVisible();

  expect(problems).toEqual([]);
});

test('a wrong phone number is refused next to the field', async ({ page }) => {
  await buildGift(page);
  await page.goto('/checkout');
  await page.getByRole('radio', { name: /Let them choose/ }).check();
  await page.getByRole('textbox', { name: 'Full name' }).fill('Sara Haddad');
  await page.getByRole('textbox', { name: 'Phone number' }).fill('12345');
  await page.getByRole('button', { name: 'Continue' }).click();
  await expect(page.getByText(/0791234567/).first()).toBeVisible();
  await expect(page.getByRole('button', { name: 'Place order' })).toBeVisible();
});

test('a basket never takes more pieces than it holds', async ({ page }) => {
  await buildGift(page);
  const more = page.getByRole('button', { name: `More — ${PRODUCT}` }).first();
  for (let i = 0; i < 4; i++) await more.click(); // the Kraft box holds 4
  await expect(page.getByRole('status').filter({ hasText: /^\d+$/ }).first()).toHaveText('4');
});
