# Salla · سلة — Handover guide

This guide is for whoever puts Salla on the live server and looks after it.

---

## للمالك باختصار

- **حسابك:** الموقع الحقيقي بيبلش بدون أي حسابات تجريبية. حساب الأدمن تبعك بتعمله بأمر واحد وبكلمة سر بتختارها إنت (الخطوة ٦ تحت).
- **الشغل اليومي:** كله من لوحة التحكم `/admin`:
  - الطلبات وتحريك حالاتها.
  - المنتجات والسلال والكروت.
  - العملاء.
  - المشتركين بالنشرة البريدية.
  - الأفكار الذكية.
- **كل ليلة:** النظام بياخد نسخة احتياطية من قاعدة البيانات، إذا انضبطت المهمة بالخطوة ٨.
- **إذا صار خطأ:** الزائر بيشوف صفحة أنيقة بلغته، وتفاصيل الخطأ بتنحفظ بملف السجل (`storage/logs`)، وما بتظهر لحدا.
- **لا تشارك أبداً:**
  - ملف `.env`.
  - مفاتيح Stripe.
  - كلمة سر الأدمن.

---

## 1. Server requirements

| | |
|---|---|
| PHP | 8.2 or newer, with: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `bcmath`, `curl`, `zip` |
| Database | MySQL 8 (or MariaDB 10.6+) |
| Web server | Nginx or Apache, document root = the `public/` folder only |
| HTTPS | Required (secure cookies and Stripe both need it) |
| Cron | One line, every minute (step 7) |
| Composer | 2.x |

The pages are drawn by React (`resources/react`). Build them **on your own machine** with Node 22.22+ before uploading:

```bash
npm install
npm run build      # writes public/build
```

Upload `public/build` with the rest. The server itself needs no Node. The CSS, fonts and libraries (three.js, Leaflet, Chart.js, QR) are served from `public/` as they are. Only the map tiles come from OpenStreetMap over the internet.

Every page is React: the shop, the customer's account, login / sign-up / forgot password, the recipient's card and address pages, and the admin dashboard (`resources/react/admin`, loaded only when an admin opens it). Laravel serves one shell page (`resources/views/spa.blade.php`) and the JSON API. What stays on the server on purpose: the error pages (404, 500, 503… must work even when the app or the database is down), the e-mails, the CSV export, the payment and Google redirects, robots.txt and sitemap.xml.

## 2. Upload the code

Upload everything **except** these:
- `.env`
- `vendor/`
- `storage/logs/*`
- `storage/framework/sessions/*`
- `tests/` (optional to upload)

Then, on the server:

```bash
composer install --no-dev --optimize-autoloader
```

## 3. Settings

```bash
cp .env.production.example .env
php artisan key:generate
```

Fill in `.env`. Every line is explained in the file itself. The important ones:

| Setting | What to put |
|---|---|
| `APP_URL`, `PUBLIC_URL` | `https://your-domain.jo`. The QR codes printed on the wrapping point here. |
| `APP_DEBUG` | `false`, always. `true` shows code and passwords to visitors when an error happens. |
| `DB_*` | The live database and a user that can only reach it. |
| `MAIL_*` | A real SMTP account: password codes, "we have your order" (cash: when placed, card: when paid), the packed-gift photo, thank-yous, the recipient's choice and reminders all go through it. All but the password code are sent after the page has answered (PHP-FPM), so nobody waits for the mail server; a failed e-mail is only written to the log. |
| `SESSION_DOMAIN`, `SANCTUM_STATEFUL_DOMAINS` | Your domain. Without these, logging in and the basket stop working. |
| `TRUSTED_PROXIES` | `*` if Cloudflare or the hosting panel sits in front of the site. Leave it empty if nothing is in front. |
| `STRIPE_*` | Live keys from the Stripe dashboard (step 9). Left empty, the site only offers cash on delivery. |
| `GOOGLE_*` | Optional: "Sign in with Google". |
| `GEMINI_API_KEY` | Optional. The AI card designer and gift assistant fall back to their own rules without it. |

## 4. Database

```bash
php artisan migrate --force
php artisan db:seed --force
```

On a production server the seed adds **only the catalogue**:
- the baskets and products
- the ready-made gifts
- the card designs

It adds **no** demo customers, **no** demo admin and **no** invented orders. This is enforced and tested (`ReleaseReadinessTest`).

## 5. Files and caches

```bash
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Run the three cache commands again after every change to `.env` or to the code.

## 6. Your admin account

```bash
php artisan salla:make-admin owner@your-domain.jo
```

It asks for the password twice and never shows it. The password needs at least 10 characters, with letters and numbers. To reset a forgotten admin password, run the same command again with the same e-mail.

## 7. The scheduler (one cron line)

```cron
* * * * * cd /path/to/salla && php artisan schedule:run >> /dev/null 2>&1
```

It runs:

| Task | When | What it does |
|---|---|---|
| `salla:release-unpaid` | every 15 min | Cancels card orders that were never paid and puts their stock back. It asks Stripe once more first. |
| `salla:remind-occasions` | daily 09:00 Amman | E-mails customers before the occasions they saved. |
| `salla:clean-temp` | hourly | Deletes drawings and voice notes from baskets that were never ordered. |

## 8. Backups

Ask the hosting company for daily database backups, or add a second cron line:

```cron
0 3 * * * mysqldump -u salla -p'DB_PASSWORD' salla | gzip > /backups/salla-$(date +\%F).sql.gz
```

Back up the `storage/app/public` folder as well. It holds the uploaded photos, card drawings and voice notes.

## 9. Stripe (card payments)

1. In the Stripe dashboard, add a webhook endpoint: `https://your-domain.jo/api/stripe/webhook`.
2. Choose these three events:
   - `checkout.session.completed`
   - `checkout.session.async_payment_succeeded`
   - `checkout.session.expired`
3. Copy its signing secret into `STRIPE_WEBHOOK_SECRET`.

The site checks that signature on every call and refuses anything unsigned.

Before going live, place one order with the **test** keys and Stripe's test card `4242 4242 4242 4242`. Then switch to the live keys.

## 10. Google sign-in (optional)

In the Google Cloud console, create an OAuth client with this redirect address: `https://your-domain.jo/auth/google/callback`.

## 11. Updating the site later

```bash
php artisan down
# upload the new code
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan up
```

While the site is down, visitors see a calm "we are rearranging the house" page in their language.

---

## What protects the shop

These are each covered by an automated test:

- **Prices and orders**
  - Prices, stock and basket capacity are recalculated on the server.
  - Orders are placed inside a database transaction with locked stock rows, so two people can't buy the last piece.
- **Access**
  - Customers only ever see their own orders. Anything else returns "not found".
  - The admin area requires the admin role.
  - A suspended account is logged out everywhere.
  - After signing in, a customer is never sent to an admin page.
- **Rate limits**
  - Login, registration, password codes, AI, uploads, the card thank-you and the gift address are all limited.
  - Reset codes are hashed, expire, and allow 5 tries.
- **What customers send**
  - Uploaded photos and voice notes are type-checked.
  - Card drawings must really be PNG.
  - AI drawings are rebuilt shape by shape.
  - Card colours must be real `#hex` colours.
  - The card thank-you can be sent only once per card.
- **The admin's CSV export:** an e-mail that starts with `=`, `+`, `-` or `@` cannot run as a spreadsheet formula.
- **Headers, privacy and search**
  - Security headers are sent: no framing, no type sniffing, a strict referrer policy, permissions limited to microphone and location, and HSTS on HTTPS.
  - Private pages (account, checkout, admin, the QR and recipient links) are hidden from search engines.
  - `/robots.txt` and `/sitemap.xml` are generated.
- **Errors:** the error pages (403, 404, 419, 429, 500, 503) never show code.

## Running the tests

```bash
php artisan config:clear
php artisan test
```

> **Never run the tests on the live server or after `config:cache`.** The tests rebuild their database from scratch. A guard in `tests/TestCase.php` refuses to start unless they use the in-memory test database, but keep the rule anyway.
