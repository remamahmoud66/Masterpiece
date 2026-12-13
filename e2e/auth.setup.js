import { test as setup } from '@playwright/test';
import { logIn, ADMIN, CUSTOMER, AS_ADMIN, AS_CUSTOMER } from './helpers.js';

// Log in once per account and keep the browser's cookies for the other tests.
setup('sign in the admin', async ({ page }) => {
  await logIn(page, ADMIN);
  await page.context().storageState({ path: AS_ADMIN });
});

setup('sign in the customer', async ({ page }) => {
  await logIn(page, CUSTOMER);
  await page.context().storageState({ path: AS_CUSTOMER });
});
