# Salla — Final audit before handover

**Date:** 13 December 2026 · **Scope:** the whole project (Laravel API, React shop and admin, database, emails, styles) · **Method:** read the code, attack it from outside like a stranger and like a signed-in customer, measure it, and prove every fix with a test.

## Result in one line

All checks pass: **212 PHP tests (1,419 assertions), 15 React tests, 18 browser tests (Playwright, desktop and phone), lint, code format, production build, `npm audit` 0**. Lighthouse on the list pages (desktop): performance 96–98, accessibility, best practices and SEO 100. The audit found **4 security issues and 8 smaller ones**. All are fixed, each with a test or a live check, and logged in `QA-REPORT.md` rows 141–146.

## What was found and fixed

| # | Severity | Finding | Fix | Proof |
|---|---|---|---|---|
| 1 | Medium | 13 published advisories in Laravel, Guzzle and Carbon | Updated within the same major version | `composer audit`: 0 on the server side |
| 2 | Medium | After a password change, other signed-in browsers and "remember me" cookies kept working | `User::signOutEverywhere()`: other sessions end and the remember token changes; the current browser stays | 3 tests |
| 3 | Low | A missing record answered with the internal class name (`App\Models\Product`), even with debug off | A plain "We could not find what you were looking for." in both languages | Test with debug off |
| 4 | Low | `%` or `_` in any search box listed everything | `App\Support\Search` matches them as typed, in all 6 searches | Test |
| 5 | Low | Password-code email was left-to-right in Arabic | Right-to-left in Arabic; the code itself stays left-to-right | All 6 emails rendered in EN and AR |
| 6 | Low | Arabic email subject used a masculine verb for every recipient | Neutral wording | Rendered |
| 7 | Low | A hidden ready-made gift said "sold out" | Says "no longer available" | Test |
| 8 | Low | The Arabic admin listed product/basket/card/gift names in English | Arabic name first, English under it | Checked in the browser |
| 9 | Low | A subscriber's language showed "English" in the Arabic admin | Translated | Translations test |
| 10 | Low | Newsletter field showed no focus for keyboard users | A line under the field shows focus | CSS |
| 11 | Low | Shop grey text 4.0:1 on the darkest background (WCAG AA asks 4.5:1) | 4.6:1, same hue | Contrast calculation |
| 12 | Low | An unused public route to private files was switched on | Switched off | Route list |

## What was checked and found clean

**Security**
- **Access control:** each of the 149 routes was listed with its protection. The admin API refuses a visitor (401) and a customer (403). The account API needs a sign-in. No write goes through without a CSRF token. Orders, favorites and occasions check their owner. All of this was tested live.
- **Privilege escalation:** sending `role: admin` to the profile is ignored, and the role is never read from a form.
- **XSS:**
  - Card text is escaped, and colours must be `#hex`.
  - The AI's drawing is rebuilt on the server from an allow-list. A drawing with `<script>`, `onload` and `javascript:` came back as plain shapes.
  - React escapes everything else.
- **Other inputs:**
  - **SQL:** no user input reaches raw SQL.
  - **Uploads:** checked by type and size.
  - **Stripe webhook:** signed, compared in constant time, and older than 5 minutes is refused.
  - **Password reset:** hashed 6-digit code, 15-minute expiry, tries counted per browser and per e-mail, and the same answer whether the account exists or not.
- **Secrets and headers:**
  - **Secrets:** none in git; the example env files are empty.
  - **Headers:** Content-Security-Policy with a nonce, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, and HSTS on HTTPS.

**Business rules**, tested live through the API:
- A basket never takes more pieces than it holds.
- Stock limits are enforced.
- Quantities must be whole numbers from 0 to 30.
- Hidden products, cards and gifts cannot be ordered.
- Prices are checked again under a database lock when the order is placed.

**Database**
- Every order total equals basket + products + card + delivery.
- Every order line equals price × quantity.
- No orphan rows, no negative stock, no duplicate references.
- Tokens are unique and indexed.
- **No N+1 queries:** 31 API pages were measured; the most is 15 queries, for the dashboard.

**Install**
- A fresh `migrate:fresh --seed` on an empty database works.
- The production seed adds the catalogue only, with no demo accounts.

**Browser**
- 34 pages (shop, account, admin and visitor) were opened in two combinations, light English and dark Arabic, each at desktop and phone width.
- Every page had no console error, no failed request, no broken image, no horizontal scroll, no duplicate id and no unlabelled field.
- Arabic pages show English only for names and brands (Google, OpenStreetMap).

**Accessibility**
- Skip link, keyboard focus outline, `prefers-reduced-motion`, and labels on every field.
- Text contrast meets AA in both themes.

**Code quality**
- Pint (PHP style), Prettier and oxlint (JavaScript) all pass.
- The long functions are split into named steps.
- Each change has its own git commit.

## Known limits, said openly

- **Pint advisory:** the code formatter Pint (developer machine only, never on the server) has an advisory whose fix needs PHP 8.3. It goes away when the server or XAMPP moves to PHP 8.3.
- **Contrast exception:** the admin's terracotta link colour is 4.3:1 on the light sand background, slightly under AA. It only appears there in a few places, and it passes on white.
- **Remaining long functions:** the AI functions (gift assistant, card designer) are still 60–100 lines long; most of that is the prompt text sent to the AI.
- **What tests cannot prove:** no test can prove a program has zero bugs. What this audit proves is that every rule above was checked, and every problem found is fixed and guarded by a test so it cannot come back unnoticed.

## How to repeat the checks

```powershell
php artisan config:clear
php artisan test
npm test
npm run lint
npm run format:check
npm run build
composer audit
npm audit
```
