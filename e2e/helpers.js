import { readFileSync } from 'node:fs';
import { expect } from '@playwright/test';

// The demo accounts come from the seeder, so the tests never hold a password of their own.
const seeder = readFileSync(new URL('../database/seeders/UserSeeder.php', import.meta.url), 'utf8');
const DEMO_PASSWORD = seeder.match(/'password' => '([^']+)'/)[1];

export const ADMIN = 'admin@salla.jo';
export const CUSTOMER = 'customer@salla.jo';

// Signed-in browsers saved once by auth.setup.js: the site allows only a few log-ins a minute, so the tests reuse them.
export const AS_ADMIN = 'e2e/.auth/admin.json';
export const AS_CUSTOMER = 'e2e/.auth/customer.json';

export async function logIn(page, email) {
  await page.goto('/login');
  await page.getByRole('textbox', { name: 'Email' }).fill(email);
  await page.getByRole('textbox', { name: 'Password' }).fill(DEMO_PASSWORD);
  await page.getByRole('button', { name: 'Log in' }).click();
  await expect(page).not.toHaveURL(/\/login/);
}

// Starts a test with an empty cart, the way a shopper's own page would ask for it.
export async function emptyCart(page) {
  await page.goto('/');
  const status = await page.evaluate(async () => {
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const response = await fetch('/api/cart', {
      method: 'DELETE',
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token },
    });
    return response.status;
  });
  expect(status).toBe(200);
}

// Every page the tests open must load without a script error or a server error.
// (A refused form answers 4xx on purpose, and the browser logs that as a failed resource: that line is not a problem.)
export function watchForErrors(page) {
  const problems = [];
  page.on('pageerror', (e) => problems.push(`script error: ${e.message}`));
  page.on('console', (m) => {
    if (
      m.type() === 'error' &&
      !/Failed to load resource: the server responded with a status of 4\d\d/.test(m.text())
    ) {
      problems.push(`console: ${m.text()}`);
    }
  });
  page.on('response', (r) => r.status() >= 500 && problems.push(`${r.status()} ${r.url()}`));
  return problems;
}
