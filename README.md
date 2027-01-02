# Salla · سلة — build-your-own gift baskets

Graduation project (Orange Coding Academy). A Laravel 12 platform where customers build a gift basket from scratch — basket → products → hand-written QR greeting card → delivery anywhere in Jordan — plus an admin dashboard with real analytics and AI insights. English + Arabic (RTL).

## Watch it

[![Play the tour of Salla](documentation/salla-tour.jpg)](https://github.com/remamahmoud66/Masterpiece/releases/tag/v1.0)

A five-minute tour of the whole site: building a gift, the recipient's link, the card that speaks, and the dashboard (`salla-tour.mp4`, demo data).

## Run it

Needs PHP 8.2+, Composer, Node 20+ and MySQL/MariaDB (XAMPP is fine). Create an empty database named `salla` first.

```powershell
composer install
npm install
copy .env.example .env          # then check the DB_ lines
php artisan key:generate
php artisan migrate:fresh --seed   # creates all tables + realistic demo data (only for this project!)
php artisan storage:link
npm run build                    # builds the React app into public/build
php artisan serve
```

Open http://127.0.0.1:8000. While changing the React code, `npm run dev` rebuilds instantly.

**Tests**

```powershell
php artisan test   # Laravel: API, orders, security (in-memory database, e-mails never sent)
npm test           # React: helpers, card rendering, components (Vitest + jsdom)
npm run lint       # oxlint
npm run e2e        # Playwright: the real site in a browser (desktop + phone), on its own database salla_e2e
```

`npm run e2e` starts its own server on port 8040 and reseeds the `salla_e2e` database each run (it refuses any other database name); e-mail goes to the `array` mailer, so nothing is sent. The first time: `npx playwright install chromium` and create an empty `salla_e2e` database. `.github/workflows/ci.yml` runs every check above (plus Pint, Prettier, `composer audit`, `npm audit`) on each push once the project is on GitHub.

**Form rules** live in `app/Http/Requests/` (`Admin/…`, `Shop/…`): a form with more than two fields gets its own FormRequest; one- or two-field checks stay inline in the controller.

**Putting it on a live server?** Follow `documentation/HANDOVER.md`: on production the seed adds the catalogue only (no demo accounts), and the owner creates their own admin with `php artisan salla:make-admin`.

| Demo account (test machine only) | Email | Password |
|---|---|---|
| Admin | admin@salla.jo | Salla@2026 |
| Customer | customer@salla.jo | Salla@2026 |

## Architecture (MVC + REST API)

- **Frontend: React** (`resources/react`, built by Vite). Every page address (`routes/web.php`, `routes/auth.php`, `routes/admin.php`) returns the same shell, `resources/views/spa.blade.php` (`SpaController`); React Router draws the page. The shop's pages and the admin dashboard are loaded on demand (`lazy`), so the first visit downloads only what it needs. Only e-mails and error pages are still Blade.
- **Data & actions** go through the JSON API: `routes/api.php` (shop, cart, orders, favorites, profile, AI) and `routes/api_admin.php` (admin CRUD, stats, insights, two-step sign-in). React calls it with `fetch` (`resources/react/lib/api.js`) using the same session cookie + CSRF token (Laravel Sanctum, SPA mode).
- **Business logic** lives in `app/Services`: `CartService` (server-side prices, capacity, stock), `OrderService` (transaction + row locks), `StripeService`, `GeminiService`, `GiftAssistantService`, `CardDesignerService`, `AdminInsightsService`.
- **Security**: role middleware `admin`, suspended users logged out everywhere, all prices (basket, products, ready-made gift, card) checked again inside the order transaction, validation on every request, own-order checks (404), throttled login/OTP/AI, hashed reset codes with expiry + try limit, uploaded images validated, a Content-Security-Policy with a per-page nonce (`SecurityHeaders`), and optional **two-step sign-in** (authenticator app codes) for the team at `/admin/security`. A lost phone: `php artisan salla:two-factor-off email`.
- Database diagram: `documentation/database-erd.html`.

## How the code is written (read this before changing anything)

**Where things go**

| You want to change… | Look in |
|---|---|
| A page of the shop | `resources/react/pages/<Page>.jsx` (account pages in `pages/account/`, sign-in in `pages/auth/`) |
| A piece used on several pages | `resources/react/components/` — e.g. `Pager` (20 items a page, shop and admin), `Skeleton` (grey block while loading), `Field`, `Money` |
| The admin dashboard | `resources/react/admin/` — `Crud.jsx` is the shared list + form for products, baskets, ready-made and cards; `parts.jsx` holds the admin's small pieces (status badge, page frame, empty/loading rows) |
| Talking to the server | `resources/react/lib/api.js` (`api()`, `t()` for translations) |
| What the server answers | `routes/api.php`, `routes/api_admin.php` → `app/Http/Controllers/Api/…` |
| A business rule (prices, stock, orders, payments) | `app/Services/` — controllers stay thin and call these |
| A text in Arabic | `lang/ar.json` (the English sentence is the key) |

**Styles (`public/css/`)**

- `salla.css` is the base for every page (colours, buttons, forms, and small shared helpers like `.text-accent`, `.small-note`, `.span-all`). `maison.css` is the shop's look on top of it. Each page adds its own file (`account.css`, `checkout.css`, …, loaded with `usePageStyle('account')`), the admin uses `admin.css`, and `dark.css` holds the dark theme.
- No inline `style={{…}}` for fixed looks: give the element a class that says what it is (`order-title`, `form-buttons`) and write it in the page's CSS file. Inline styles are only for values that come from data (a bar's width, a card's ink colour).
- One rule per selector: change the rule that exists instead of adding a second one at the end of the file.
- Comments say *why* something is the way it is, never *when* or *who asked* — the history is in git and in `documentation/QA-REPORT.md`.

**Code style**

- PHP follows `pint.json` (run `vendor/bin/pint`). JavaScript is laid out by Prettier (`.prettierrc.json`: 2 spaces, single quotes, 120 characters a line — run `npm run format`, or `npm run format:check` to only check) and checked by oxlint (`npm run lint`). Format before you commit, so a diff shows only real changes.
- Names say what a thing is, in plain English: `usePaged`, `refundDue()`, `CartService::setBasket()`.
- Tests are named after the feature they guard (`tests/Feature/CardPaymentTest.php`, `OrderGuardsTest.php`) and each test name is a sentence about the behaviour (`test_a_hidden_card_design_cannot_be_ordered`).

**Before you call a change done**: `php artisan config:clear && php artisan test`, `npm test`, `npm run format:check`, `npm run lint`, `npm run build`, then look at the page in Arabic and English, light and dark, on a phone width.

## The gift experience

- **Ready-made baskets** — `/ready-made` lists them by occasion; each has its own page with every piece inside (photo, name, price) and the saving.
- **The home page** — a calm morning photograph with one line of words, then a basket that fills piece by piece as you scroll, beside three short steps; the atelier writes a card in front of you; then the ready-made shelf. While you build your own gift, the summary box shows a drawn basket where each added piece drops in.
- **Voice message** — on the card step the sender records up to 60 s (browser MediaRecorder → `POST /api/cart/voice`). It plays when the recipient opens the card.
- **Opening the gift** — the QR page (`/card/{token}`) is a gift box: tap → the lid flies off, confetti, the card rises, the voice plays.
- **Thank-you reply** — the recipient replies from the same page (`POST /api/card/{token}/thanks`); the sender gets an email and sees it on the order page.
- **"Let them choose"** — at checkout the sender can give only the recipient's name and number. They get a private link (`/gift/{token}`) to pin the address and pick the day; the admin cannot start preparing before that.
- **Photo before it leaves** — the admin uploads a photo of the wrapped basket; the customer gets it by email and on the order page.
- **Occasions calendar** — `/occasions`: customers save family dates; `php artisan salla:remind-occasions` (scheduled daily at 09:00, see `routes/console.php`) emails a reminder with gift ideas. Run the scheduler with `php artisan schedule:work`, or try it now with `php artisan salla:remind-occasions --dry`.
- **Card drawings** — 21 animated drawings (plane, car, graduation, baby, rings, music, new home, football, cake, flowers…). If the customer names something we can draw, that drawing is always used.
## Photos

Product, basket and ready-made photos are free photos from [Unsplash](https://unsplash.com/license) (two per item), listed in `database/seeders/photos.php` and stored in `public/images/photos` as light WebP files in three sizes (`-sm.webp` 600px for grids, `-xs.webp` 360px that phones pick through `srcset`). To download them again: `php database/download-photos.php`. Greeting cards are original SVG designs. Admins can replace any photo from the dashboard.

## Optional keys (`.env`) — the site works without them

| Feature | Keys | Without the key |
|---|---|---|
| AI (assistant, card designer, admin insights) | `GEMINI_API_KEY` (+ optional `GEMINI_MODEL`, default `gemini-3.5-flash-lite`; busy/retired models fall back automatically) | smart rules give the same features |
| Google login | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | button shows "not set up yet" |
| Card payment | `STRIPE_KEY`, `STRIPE_SECRET` (test keys), optional `STRIPE_WEBHOOK_SECRET` | cash on delivery only |
| Real emails (reset code) | `MAIL_MAILER=smtp` + Gmail app password | code is written to `storage/logs/laravel.log` |
| Shop phone in the footer | `SALLA_PHONE` (e.g. `+962 7X XXX XXXX`) | the footer shows only the email and hours |

After editing `.env` run `php artisan config:clear`.

## Scanning the QR from a phone during the demo

The QR opens `PUBLIC_URL/card/{token}` and the "let them choose" WhatsApp message carries `PUBLIC_URL/gift/{token}`. With `PUBLIC_URL=auto` (the default in `.env.example`) the site finds the laptop's Wi-Fi address by itself each time it starts, so nothing changes when the network does (`App\Support\PublicUrl`; with no network it falls back to `APP_URL`). You can also write an address (`PUBLIC_URL=http://<laptop-IP>:8000`) or leave it empty on the live server to use `APP_URL`. Put the laptop and phone on the same Wi-Fi, run `php artisan serve` with `SERVER_HOST=0.0.0.0` (it prints the phone address), and allow PHP through the Windows firewall the first time. If the room's Wi-Fi keeps devices apart, use the phone's hotspot. Do not run `php artisan config:cache` locally: it would freeze the detected address.

## Stripe webhook (required on the live site)

Orders are also re-checked with Stripe whenever the order page is opened, so payments are never lost. For instant updates add a webhook in Stripe → Developers → Webhooks pointing to `https://your-domain/api/stripe/webhook` (events: `checkout.session.completed`, `checkout.session.async_payment_succeeded`, `checkout.session.expired`) and put its signing secret in `STRIPE_WEBHOOK_SECRET`. With `APP_ENV=production`, card payment stays off until this secret is set.

Card safety: a Stripe payment page closes by itself after one hour; cancelling an order, switching it to cash or paying again closes the old page first, so a cancelled order cannot be paid. A card order is prepared only after it is paid, and the admin's refund button sends the money back to the card through Stripe.

## Demo data

`php artisan db:seed` adds the demo customers, the demo admin and invented orders only when `SALLA_DEMO_DATA=true` (the default for `APP_ENV=local`/`testing`), and never when `APP_ENV=production`. A staging server must ask for it on purpose. Locally you can use `stripe listen --forward-to 127.0.0.1:8000/api/stripe/webhook`.
