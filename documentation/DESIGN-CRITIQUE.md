# Salla — Design & UX critique (round 12)

**Date:** 6 December 2026 · **Build reviewed:** local test copy (`salla-test`, port 8020), after QA-REPORT row 90
**Method:** every customer flow was walked in the browser at 1440×860 and 375×812, in English and Arabic, as a guest, as the test customer and as the test admin. No orders were placed and no emails were triggered. Findings marked *(code-checked)* were confirmed in the source, not only on screen.
**Purpose:** input for design hand-off. Each finding has an ID, a severity, where it is, what is wrong, why it matters, what to do, and how to know it is done.

---

## 1. Summary

Salla's best ideas are rare and worth protecting:
- the builder, where the basket fills live as you add pieces;
- the moment the card "becomes a QR code" and offers a voice message;
- "Let them choose", where the recipient picks the address and day;
- the gift-box page the recipient opens;
- occasion reminders.

The calm maison identity holds on most pages.

The problems are not about taste. They are about **promise vs. delivery** and **friction at the moment of commitment**:

1. **One page is broken.** *My occasions* lost its layout in the React move (F01).
2. **The homepage over-explains.** Four separate "how it works" sequences in one scroll (F04). On phones the two scroll stories end with no button at all (F05).
3. **Promises the pages don't keep.**
   - The homepage sells the voice message, but the card step never mentions it until after you save (F08).
   - Ready-made photos show baskets that are not what you get (F06).
   - "For your love" returns get-well baskets (F07).
   - The company section has no way to contact anyone (F09).
4. **The commitment wall.** After building a whole gift, a guest is sent to a login page at the last step (F03).
5. **Consistency debt** in prices, status labels, floating elements and accessibility names (F10–F17).

### Scorecard (1–5)

| Area | Score | Note |
|---|---|---|
| Visual identity (calm, maison) | 4 | Strong on home, builder, PDP and 404. Login and corporate drift darker and busier. |
| Homepage storytelling | 3 | Beautiful pieces, but too many of them say the same thing. |
| Builder flow (basket → products → card) | 4.5 | The best part of the site. Live preview, capacity bar, clear next step. |
| Card & voice | 3.5 | A great feature, but it's hidden: discovered only after "Done". |
| Checkout | 3.5 | Rich and thoughtful, but blocked for guests. |
| Ready-made | 2.5 | Photo and contents mismatch, and the recipient filter is off-target. |
| Account (orders, occasions, profile) | 2.5 | Occasions is broken. Status wording is ambiguous. |
| Recipient pages (card / gift) | 4.5 | Delightful. Mobile-first and on brand. |
| Admin | 3.5 | Clear actions per row, but no overdue signal and contradictory AI text. |
| Arabic / RTL | 4 | Mirrors well. Small spacing issues in meta lines. |
| Accessibility | 3 | Several controls have no meaningful name. |

---

## 2. What to keep (do not "fix" these)

- **K1 Live basket preview in the builder** (`/baskets`, `/products`, `/cards`): pieces appear inside the basket image, with a "Basket space 2 / 9" bar and a running total. This is the product's signature moment.
- **K2 "Your card is now a QR code"** dialog, with the "Add your voice to it · Free" row right under it.
- **K3 "Let them choose"** in checkout, plus "Send again to" saved recipients.
- **K4 The recipient's gift-box page** (`/card/{token}`): tap to open, quick thank-you replies, "Send a gift back".
- **K5 "Customers also added — based on real orders"** on product pages.
- **K6 Admin orders:** one primary action per row ("Send out", "Start preparing", "Confirm").
- **K7 The 404 page:** calm, on brand, with two clear ways back.
- **K8 The new hero** (rows 88–90): full-bleed photo, one line, two links.

---

## 3. Findings

Severity:
- **P0** = broken or untrue, fix first.
- **P1** = hurts conversion or trust.
- **P2** = consistency and polish.
- **P3** = nice to have.

Effort: **S** < ½ day · **M** ½–2 days · **L** > 2 days.

### P0 — broken or untrue

#### F01 · My occasions page has no layout · P0 · S *(code-checked)* · ✅ **Fixed** (QA-REPORT row 91)
- **Where:** `/occasions`. Component `resources/react/pages/account/Occasions.jsx`.
- **What:** The page renders as unstyled text: the list, dates, buttons and the "Add a date" form all run together in one column. The classes `occ-layout`, `occ-list`, `occ`, `occ-date`, `soon`, `hot`, `occ-actions`, `occ-form`, `row2` and `occ-intro` have **no CSS anywhere** in `public/css`. Their styles lived in an inline `<style>` in the old Blade view (`C:\xampp\salla-archive\blade-fallback\views\account\occasions.blade.php`, lines 7–29) and were not carried over in the React conversion. A scan of every archived Blade view found this is the only page affected.
- **Why:** This is a retention feature that brings people back before birthdays. Right now it looks broken.
- **Do:** Move the archived rules into `public/css/account.css`. Adjust them to the current tokens: `--line`, `--accent`, the serif font. Keep the two-column layout (list + sticky form) and the ≤900px stack.
- **Done when:** `/occasions` shows date tiles, "In 2 days" highlighting and a styled form, in EN and AR, at 1440 and 375.

#### F02 · Placeholder phone number shown to customers · P0 · S *(code-checked)* · ✅ **Fixed** (QA-REPORT row 92; the real number still needs `SALLA_PHONE` in `.env`)
- **Where:** the footer "Contact" column on every page. Value from `config/salla.php` line 41: `'+962 79 000 0000'`.
- **What:** A fake number is shown as the shop's phone.
- **Why:** A customer who calls gets nothing. That is a trust and credibility failure, especially for a gifting business.
- **Do:** Put the real number in config, or hide the phone line until there is one. Check `hello@salla.jo` is a real, monitored inbox.
- **Done when:** the footer shows a real number or no number.

### P1 — conversion and trust

#### F03 · Guests hit a login wall at the last step · P1 · M–L
- **Where:** `/cards` → "Next: delivery" → redirected to `/login?back=/checkout`.
- **What:** A guest can choose a basket, fill it and write a card, then gets sent to a login page with no warning. The cart survives, but the moment feels like a trap.
- **Why:** This is the highest-intent moment in the funnel. Many gift buyers are one-off buyers.
- **Do (pick one with the owner):**
  - **(a) Guest checkout.** Name, phone and email inside checkout step 1, with an optional "save my details" at the end.
  - **(b) Inline account creation inside checkout.** Email + password fields in the Recipient step instead of a separate page.
  - **(c) Minimum:** announce it early. Show "You'll sign in at delivery so you can follow your order" under the stepper on step 1, and title the login page "One step before delivery" when `back=/checkout`.
- **Done when:** a guest can reach the delivery form without leaving the checkout layout, or is told in advance.

#### F04 · The homepage explains "how it works" four times · P1 · M
- **Where:** `/`. The page is ~8,400px tall at 1440 wide.
- **What:** The same story is told four times:
  1. **Piece by piece** (MorningBasket): choose basket → fill → we bring it.
  2. **The atelier**: choose card → write → QR + voice.
  3. **Every layer, your choice** (BuildYourOwn): six categories with hotspots.
  4. **The 01–04 strip** (HowItWorks): pick the basket → fill it → write the card → we deliver.
- **Why:** Repetition reads as filler and pushes Ready-made and Corporate (revenue) far down. Hermès-level calm comes from saying a thing **once**.
- **Do:** Keep **Piece by piece** and **The atelier**: they are the story, and each shows something the other doesn't. Remove the **01–04 strip**: its four steps are now covered by those two sections. Either:
  - shorten **Every layer** to a single row of six category links, or
  - move it to `/products` as the page intro.

  Target height ≤ ~6,000px.
- **Done when:** each step of the process is told once on the page.

#### F05 · On phones, the two scroll stories end with no button · P1 · S *(code-checked)*
- **Where:** `/` at ≤900px. The Piece-by-piece and Atelier sections.
- **What:** `public/css/home.css` hides `.spin-cta` at ≤900px. Both sections use it, so after ~2.5 screens of scrolling there is no "Fill your basket" or "Start your gift" on mobile. The phone also shows only the lit step, so the button was the only way forward.
- **Why:** Most gift traffic is mobile. A story with no next step leaks users.
- **Do:** Show the button on mobile, full width, under the lit step. Keep it clear of the floating "Your gift" pill (see F10).
- **Done when:** both sections have a visible button at 375×812.

#### F06 · Ready-made photos do not show what you buy · P1 · M (needs photos)
- **Where:** `/ready-made/fresh-start`; the same check is needed for all 12 ready-mades.
- **What:** The photo shows a **wicker basket** of grapes, peaches and pears. "What's inside" lists a **Pine Crate** with pomegranate juice, lemon & mint, citrus, red apples and baby's breath. No juice and no crate appear in the photo.
- **Why:** In gifting, the photo is the promise. A mismatch means disappointed recipients, refund requests and lost trust. It also breaks the house rule of no false claims.
- **Do:**
  - Audit each ready-made: does the main photo show the same vessel and the main items?
  - Where not, reshoot, use a composed render from the product cut-outs, or caption the photo "Styled photo — see what's inside".
  - Show the vessel thumbnail first in "What's inside" (it already is) and make it larger.
- **Done when:** every ready-made either matches its photo or carries the caption.

#### F07 · "Who is it for?" filter gives off-target results; active state unclear · P1 · S–M
- **Where:** `/ready-made?for=partner`.
- **What:**
  - "For your love" returns **Fresh Start** and **Gentle Recovery** (get-well baskets) and a breakfast basket. The catalogue has only three occasions (Get well soon, Coffee, Breakfast), so romantic or birthday intents have nothing fitting.
  - After choosing "For your love", **"Anyone" keeps its red underline**, so two options look selected.
- **Why:** Wrong results feel careless at an emotional moment.
- **Do:**
  - Fix the active style so only the chosen chip is highlighted.
  - Review the recipient tags on each ready-made.
  - Hide recipient options with no suitable baskets, or show "No ready-made for this yet — build your own →".
- **Done when:** each recipient filter shows only plausible baskets, and one chip is active at a time.

#### F08 · The voice message is sold on the homepage but hidden in the flow · P1 · S
- **Where:** `/cards` intro; the card editor dialog; product and ready-made "Add a handwritten QR card" rows.
- **What:**
  - The homepage says *"Sealed as a QR, with your voice."*
  - The card step intro says only *"They scan it and read your words."*
  - The editor dialog has no voice option.
  - Voice appears only **after** "Done", in the QR dialog, and in the sidebar once a card exists.
  - Product pages and ready-made pages also say only "read your words".
- **Why:** The most distinctive feature is invisible until after the decision, and the homepage feels like it over-promised.
- **Do:**
  - Add "…and hear your voice" to the `/cards` intro and to the PDP/ready-made service rows.
  - Add a small "🎙 Add your voice next — free" note under "Done" in the editor dialog.
  - Optionally show a mic chip on each card tile.
- **Done when:** a user reading only the card step knows voice is possible before saving a card.

#### F09 · The company section has no way to act, and its numbers are unverified · P1 · S
- **Where:** `/#corporate`. Component `resources/react/pages/home/Corporate.jsx` *(code-checked)*.
- **What:**
  - The section offers "one brief, dozens of baskets" but has **no button, link or contact**.
  - The stats "20+ baskets per order", "48h to deliver" and "12 cities covered" are hard-coded.
- **Why:** B2B is the highest-value order, and there is no path to it. Unverified numbers break the "no false claims" rule.
- **Do:**
  - Add "Plan a company order →". This could be a `mailto:` with a subject, a WhatsApp link, or a short form.
  - Ask the owner to confirm each number, or replace them with confirmed facts (e.g. "Your logo on every wrap").
- **Done when:** there is one clear action, and every number is confirmed.

#### F10 · Floating elements cover content on every page · P1 · S–M
- **Where:** site-wide:
  - bottom-left: the gift assistant bow, plus the "Need ideas? Tell me your budget" chip;
  - bottom-right: the "Your gift · 2 · 16.25 JOD" pill.
- **What:**
  - On desktop, the chip sits over page content: the 01–04 step labels, the ready-made row, the corporate stats.
  - On phones, the bow and the cart pill take both bottom corners and cover card text and the (missing) buttons.
- **Why:** Constant overlays fight the calm identity and hide content and actions.
- **Do:**
  - Show the "Need ideas?" chip once per session, then collapse it to the bow only.
  - Hide the assistant on `/checkout`, the auth pages and `/admin`.
  - On phones, give the page `padding-bottom` equal to the floating bar height so nothing ends up underneath.
- **Done when:** no text or button is covered at 1440 and 375.

### P2 — consistency and polish

#### F11 · Prices are written four different ways · P2 · S
- **Where:** cards, ready-made, PDP, tab titles.
- **Examples:**
  - "32 JOD" and "19.25 JOD" (same list);
  - a crossed-out price of "21" next to "19.25 JOD" (no decimals, no currency);
  - "21.50";
  - browser tab title "Butter Croissant Duo · **2.500** JOD" (three decimals) while the page says 2.50.
- **Do:** Use one formatter everywhere, including server-built `<title>`s and the crossed-out price. Either always show 2 decimals, or 0 decimals for whole JOD and 2 otherwise. Always include the currency on the old price, or set it smaller and greyed.
- **Done when:** all prices on a page follow the same rule.

#### F12 · Order status words and colours mislead; overdue orders are not flagged · P2 · M
- **Where:** `/my-basket`, `/admin/orders`, the dashboard.
- **What:**
  - **"Being prepared"** is shown in red/pink, the colour of an error.
  - **"Received"** is ambiguous: did the shop receive the order, or the recipient the basket?
  - In the test data, orders due **2 Dec** and **4 Dec** were still "Being prepared" on 6 Dec with no warning in the admin.
- **Do:**
  - Rename "Received" → "Order received" (customer side) / "New" (admin).
  - Give in-progress states neutral or warm colours, and keep red for "Late" and "Cancelled".
  - Add a **"Late"** badge and a filter in admin when the delivery date is past and the order isn't delivered.
- **Done when:** the status meaning is unambiguous, and late orders are visible at a glance.

#### F13 · Builder step 1 on phones: filters fill the first screen · P2 · M
- **Where:** `/baskets` at 375×812.
- **What:** The stepper, title, category chips, the "How many pieces? From/To" steppers and Sort all come before the first basket, which starts near the bottom of the screen.
- **Do:** On ≤760px, collapse the filters into one "Filter & sort" button that opens a sheet. Keep the category chips as a single scroll row.
- **Done when:** at least one basket card is fully visible on load at 375×812.

#### F14 · Arabic meta lines are run together · P2 · S
- **Where:** the builder basket cards in AR, e.g. "سلال قش·صغير·طبيعي".
- **Do:** In RTL, put a space either side of the "·" separator (or use " · " in both languages).
- **Done when:** the meta reads "سلال قش · صغير · طبيعي".

#### F15 · Controls without meaningful names (accessibility) · P2 · S
- **Card editor:**
  - the four ink buttons are all named "Ink color" — name each colour;
  - the three pen-size buttons are named only "Pen size" — say "Fine / Medium / Bold";
  - the message box is named by its placeholder ("For you. Just because.") instead of its visible label "Your message".
- **Login:**
  - the "Remember me" checkbox is announced as "on";
  - the logo link has no name;
  - the language switch shows only "ع".
- **Do:** Link the labels with `htmlFor`/`id` or add `aria-label`, and use `aria-pressed` on the selected ink and size buttons.
- **Done when:** each control is announced with its purpose and state.

#### F16 · Two filter styles on one page · P2 · S
- **Where:** `/ready-made`.
- **What:** "Who is it for?" uses italic serif words; Occasion and Budget use small uppercase chips. They look like two different products.
- **Do:** Use one filter style for all three rows. The uppercase chips match the builder.

#### F17 · Small, light text in "Every layer, your choice" · P2 · S
- **Where:** home, BuildYourOwn.
- **What:** The product lines under each category are ~11px light grey on off-white, which is hard to read.
- **Do:** At least 13–14px, and use `--ink-2` or darker (WCAG AA 4.5:1). If F04 removes or moves the section, apply this wherever it lands.

#### F18 · Hero photo is too small for a full-bleed cover · P2 · S (needs file)
- **Where:** `/` hero. The source `basket-morning.jpg` is 800×800 and is stretched to 1440+ wide, so it looks soft.
- **Do:** Get the original at ≥2400px wide and serve 2 sizes (`srcset`).
- **Note:** the photo is styled. Bread, muffin, grapes and butter are not catalogue items. Keep the copy generic ("Breakfast, coffee, a little sunshine"), as it is now.

#### F19 · AI insights contradict themselves · P2 · S
- **Where:** `/admin/insights`.
- **What:** The page says "Keep an eye on low stock for Ethiopian Single-Origin Beans…", then "Stock is fine.", while the table shows that product with **120 days left**.
- **Do:** Only pass products to the AI prompt when they are under the cover threshold. Drop "Stock is fine" when any low-stock line exists. Dedupe the advice lines.

#### F20 · Unconfirmed "by hand" claims · P2 · S
- **Where:** the footer ("packed by hand in Amman") and the home steps ("Wrapped by hand").
- **Do:** Confirm with the owner. If not literally true, change to "packed with care in Amman".

#### F21 · Product photos use different backgrounds · P3 · M (needs photos)
- **Where:** the `/products` grid and PDPs: some are on pure white (croissants), most on warm beige.
- **Do:** Normalise to the warm paper background, or set a background rule in the admin upload guide.

#### F22 · The login page breaks the calm look · P3 · S
- **Where:** `/login`, `/register`.
- **What:** A dark, busy six-photo collage, while the rest of the site uses one calm photograph.
- **Do:** Use one photograph (e.g. the hero breakfast basket, calmed as in row 90) on the paper background.

---

## 4. Cross-cutting rules for the hand-off

These come from the findings above, so new pages don't repeat them:

1. **One price formatter** for UI, titles and emails (F11).
2. **Every story section ends with an action, at every width** (F05, F09).
3. **A promise made on home must appear at the step where it happens** (F08).
4. **Photos show what is sold, or say they are styled** (F06, F18).
5. **Floating UI never covers content.** Reserve space for it, and hide it in focused flows (F10).
6. **Status colours:** red only for late, failed or cancelled (F12).
7. **Every control has a name and a state** (F15).
8. **When moving a page to React, move its inline styles too.** A grep check like the one used for F01 belongs in QA.

---

## 5. Suggested order of work

| Sprint | Findings | Why first |
|---|---|---|
| 1 (1–2 days) | F01, F02, F05, F08, F09, F11, F15 | Broken, untrue or invisible. All small. |
| 2 (3–5 days) | F03 (decision first), F04, F07, F10, F12 | Funnel and trust. Need one owner decision each. |
| 3 (ongoing) | F06, F13, F14, F16–F22 | Polish and photo work. |

---

## 6. Not covered (be aware)

- **Not opened:**
  - the mobile menu overlay (it opens, but the preview pane would not capture it);
  - `/register` and the forgot-password screens (only the login page was reviewed);
  - the thank-you page (it needs a real order, and no order was placed);
  - `/gift/{token}`;
  - admin Baskets, Ready-made, Greeting cards, Categories, Customers, Subscribers and Two-step sign-in.
- **Not pressed:** "Say thank you" and other actions that send real email; "Place order".
- **Not measured:** real-device performance, screen-reader passes (F15 is from the accessibility tree only), and tablet widths.
- The test server serves files one at a time, so first-paint delays seen locally were **not** treated as findings.
