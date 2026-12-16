# MASTER PROMPT — MaRadha Christmas Party: Landing Page + Guest Reservation & Gate Check-in System

> Paste this whole file into Claude Code (VS Code) as your first message, or save it in the project root as `CLAUDE.md`.
> Before you start, fill in every `TODO` in **Section 2** with the details from the event reel/poster.

---

## 0. Your role & how to work

You are a senior Laravel engineer and UI designer. Build a production-quality, secure, mobile-first web app for a Christmas party at **MaRadha Colombo** (luxury boutique hotel, Marine Drive, Colombo 03, rooftop venue "Sky Yard", 9th floor, ocean + skyline view). Tagline of the hotel: *"The City Talks. The Ocean Listens."*

Rules for how you work:
- Work in the **phases in Section 10**. At the end of each phase: run migrations/tests, summarise what you built, list the files you changed, and **stop and wait for my "continue"**.
- Ask me before adding any paid service or changing the stack.
- Never hard-code secrets. Everything configurable goes in `.env` or `config/event.php` or the admin Settings page.
- Write clean, commented code following Laravel conventions (Form Requests, Services, Policies, Events/Listeners, Queued Mail).
- After each phase, update `README.md` (setup, env vars, test accounts, how to run the queue).

---

## 1. Tech stack (fixed)

- **Laravel 12** (or latest stable), **PHP 8.2+**, **MySQL 8**
- Blade + **Tailwind CSS** + **Alpine.js**, built with **Vite**
- Auth for staff: Laravel Breeze (Blade) — **staff only** (admin, gatekeeper). Guests do NOT get passwords; they are verified by email OTP.
- Packages:
  - `barryvdh/laravel-dompdf` — PDF tickets
  - `simplesoftwareio/simple-qrcode` (or `endroid/qr-code`) — QR code on ticket
  - `spatie/laravel-permission` — roles (`super_admin`, `admin`, `gatekeeper`)
  - `spatie/laravel-activitylog` — audit trail
  - `maatwebsite/excel` or plain CSV streaming — exports
  - Chart.js (via npm) — admin charts
  - Pest — tests
- **WhatsApp: Meta WhatsApp Business Cloud API** (official, via Laravel `Http` client — no unofficial/web-scraping libraries) for **all OTPs** and ticket delivery. Details in **Section 4A**.
- Mail: SMTP via `.env` (use **Mailtrap** or Mailpit in development) — used as a **secondary** channel (ticket copy + fallback). All mail and WhatsApp sends **queued** (`QUEUE_CONNECTION=database`).
- Timezone: `Asia/Colombo`. Currency: `LKR`.

---

## 2. Event details (config/event.php + editable in Admin → Settings)

Create `config/event.php` that reads from `.env`, and a `settings` table so admin can override at runtime.

```
EVENT_NAME="TODO e.g. Christmas Night at Sky Yard"
EVENT_SUBTITLE="TODO"
EVENT_DATE="TODO 2026-12-XX"
EVENT_START_TIME="TODO 19:00"
EVENT_END_TIME="TODO 01:00"
EVENT_VENUE="Sky Yard Rooftop, Hotel MaRadha, 31 St. Kilda's Lane, Marine Drive, Colombo 03"
EVENT_DRESS_CODE="TODO (Sky Yard default is smart casual)"
EVENT_LINEUP="TODO DJs / bands / performers"
EVENT_CAPACITY=TODO
EVENT_CONTACT_PHONE="+94 11 255 0136"
EVENT_CONTACT_WHATSAPP="+94 70 654 3223"
EVENT_CONTACT_EMAIL="sales@maradha.lk"
EVENT_SOCIAL_FB="https://web.facebook.com/MaRadhaColombo"
EVENT_SOCIAL_IG="https://instagram.com/maradhacolombo"
EVENT_SOCIAL_TIKTOK="https://tiktok.com/@maradhacolombo"
EVENT_REEL_URL="https://www.facebook.com/reel/1710652520677892"
```

**Ticket types** (seed these; admin can edit) — `TODO` fill real names/prices:
| Type | Price (LKR) | Includes | Max per booking | Quota |
|---|---|---|---|---|
| Early Bird | TODO | TODO | 6 | TODO |
| Standard | TODO | TODO | 6 | TODO |
| VIP / Table | TODO | TODO | 10 | TODO |

---

## 3. Landing page (public, `/`)

### Design direction
Luxury rooftop Christmas — **not** a cartoon Santa page. Match the MaRadha luxury-hotel feel:
- Palette: midnight navy `#0B1426`, deep emerald `#0F3D2E`, champagne gold `#C9A45C`, festive red accent `#9E1B32`, warm ivory `#F7F1E3`.
- Fonts (Google): **Cormorant Garamond** / **Playfair Display** for headings, **Inter** for body.
- Effects: subtle falling-snow / gold-sparkle canvas over the hero, soft bokeh city lights, parallax background, fade/slide-in on scroll. Respect `prefers-reduced-motion`. Keep Lighthouse performance ≥ 85 on mobile (lazy-load images, WebP, `srcset`).

### Sections (in order)
1. **Sticky nav** — MaRadha logo, links (Event, Lineup, Gallery, Tickets, FAQ, Contact), gold "Reserve Now" button.
2. **Hero** — full-screen slideshow background of past party/rooftop photos with dark gradient overlay; event name, date, venue; **live countdown timer** to event start; two CTAs: "Reserve Your Spot" (primary) and "Watch the Reel" (opens reel link). "Tickets left" badge (reads remaining capacity live).
3. **About the night** — short story copy + 3–4 highlight cards (Ocean-view rooftop, DJ/live music, Festive food & cocktails, Midnight surprise — adjust to real details).
4. **Lineup** — performer cards from DB (admin-managed).
5. **Past events gallery** — masonry grid + lightbox (Alpine), images from `gallery_images` table (admin uploads). Caption "Moments from past nights at MaRadha".
6. **Tickets** — ticket-type cards from DB with price, perks, "Sold out" state, Reserve button per type.
7. **Venue** — address, embedded Google Map (St. Kilda's Lane, Colombo 03), parking/dress-code notes.
8. **FAQ** — accordion (admin-managed).
9. **Footer** — contact phone/WhatsApp/email, socials, terms & refund policy link.

### Images
Download these to `public/images/maradha/` (convert to WebP, resize to max 1920px) and use them as hero/section backgrounds and seed data for the gallery. (These are from maradha.lk — confirm with me that we have the hotel's permission.)
```
https://maradha.lk/wp-content/uploads/2026/06/PGP_4867.jpg
https://maradha.lk/wp-content/uploads/2026/11/Maradha-pool.jpeg
https://maradha.lk/wp-content/uploads/2026/06/ATQ05755.jpg
https://maradha.lk/wp-content/uploads/2026/06/ATQ06318-Edit.jpg
https://maradha.lk/wp-content/uploads/2026/07/ATQ06171-1.webp
https://maradha.lk/wp-content/uploads/2026/07/ATQ05811.webp
https://maradha.lk/wp-content/uploads/2026/07/391A9754-copy-e1783423931847.webp
https://maradha.lk/wp-content/uploads/2026/06/Logo-new-Transparent.png
https://maradha.lk/wp-content/uploads/2026/06/HOTEL-Mardha-logos-white-1-1.png
https://maradha.lk/wp-content/uploads/2026/09/cropped-cropped-maradha-fav-1-270x270.png
```
I will also put **past party photos and reel screenshots** into `public/images/past-events/` — seed every image in that folder into `gallery_images` and prefer them for the hero slideshow. If a download fails, use a tasteful dark-gradient placeholder and tell me.

---

## 4. Guest reservation flow

Use a clean multi-step wizard (`/reserve`) with a progress bar: **WhatsApp number → Verify OTP → Details → Payment → Ticket**. State is tracked by a `reservation` record + signed session token, so a refresh does not lose progress.

### Step 1 — WhatsApp number
- Guest enters their **WhatsApp mobile number** (+ optionally chooses ticket type & quantity if they came from a ticket card).
- Country-code selector defaulting to **+94 (Sri Lanka)**, but allow foreign numbers (tourists). Normalise and store in **E.164** format (e.g. `+94771234567`) using `propaganistas/laravel-phone` (libphonenumber). Accept `0771234567`, `771234567`, `+94 77 123 4567` etc.
- Helper text: "We'll send a 6-digit code to this number on WhatsApp."
- Validate, check capacity is available, create/find `guest` by **phone**, create OTP, dispatch WhatsApp send job.

### Step 2 — WhatsApp OTP verification
- 6-digit numeric OTP, **stored hashed** (`Hash::make`), expires in **10 min**, max **5 wrong attempts** then lock 15 min, **resend allowed after 60 s** (countdown on the button), max 5 sends/hour per number and per IP (Laravel RateLimiter).
- Sent using an approved WhatsApp **Authentication template** with a **copy-code button** (see 4A).
- OTP input: 6 separate boxes, auto-advance, paste support, `autocomplete="one-time-code"`.
- Show "Didn't get it?" options: Resend on WhatsApp (after 60 s), **Change number**, and — only if `OTP_EMAIL_FALLBACK=true` — "Send code by email instead" (asks for email, same OTP rules).
- If the WhatsApp API returns an error (e.g. number is not on WhatsApp), show a friendly message and offer the email fallback / change number.
- On success mark `guest.phone_verified_at`.

### Step 3 — Guest details
- Full name, **email** (required — ticket copy is also emailed), verified WhatsApp number shown read-only, NIC/Passport (optional, configurable), ticket type, quantity, names of additional guests (optional), special requests, opt-in checkbox "Send me event updates on WhatsApp", accept T&C checkbox.
- Show order summary with total. **Hold** the seats for 15 min (`reservations.hold_expires_at`); a scheduled command releases expired holds.

### Step 4 — Payment (MOCK for now, swappable later)
- Create `app/Contracts/PaymentGateway.php` interface (`createPayment`, `handleCallback`, `verify`, `refund`) and `app/Payments/MockGateway.php`. Bind via `config/payment.php` → `PAYMENT_DRIVER=mock`. Leave a stub `PayHereGateway.php` with TODOs so we can plug in PayHere / other Sri Lankan gateway later.
- Mock checkout page that looks like a real gateway: card number, expiry, CVV, name, amount, MaRadha branding, "Test mode" ribbon.
  - Card `4242 4242 4242 4242` → success
  - Card `4000 0000 0000 0002` → declined
  - Any other → success
- Show processing spinner (2 s), then redirect to success/failed page. Store a `payments` row with gateway ref, status (`pending|paid|failed|refunded`), amount, raw payload JSON.
- Payment success must be idempotent (double-submit / refresh safe), wrapped in a DB transaction with row locking on capacity.

### Step 5 — Ticket
On `PaymentSucceeded` event:
- Generate unique **reference number**, e.g. `MRX26-7KQ4-P9ZD` (uppercase, no ambiguous chars 0/O/1/I), plus a random `ticket_token` (UUID) for the QR.
- QR code encodes a signed URL / token (never personal data).
- PDF ticket (DomPDF): designed like a premium event pass — logo, event name, date/time, venue, guest name, ticket type, quantity (admits N), reference number big, QR, T&C, "Show this at the gate".
- Success page: animated confirmation, ticket preview, **Download PDF** button (signed URL, valid until event end), "Add to Google Calendar" link.
- **WhatsApp ticket message** (queued): approved Utility template "ticket_confirmation" with the **PDF as a document header**, guest name, event date, reference number, and a URL button to the signed download link.
- **Queued email** with PDF attached + download link (secondary copy).
- Guest can re-access their ticket at `/my-ticket` by entering WhatsApp number → WhatsApp OTP → list of their tickets.

---

## 4A. WhatsApp integration (Meta WhatsApp Business Cloud API)

Build it as a swappable channel so we can change provider later:
- `app/Contracts/MessageChannel.php` → `sendOtp(string $phoneE164, string $code, string $purpose)`, `sendTicket(Ticket $ticket)`, `sendTemplate(...)`.
- Drivers: `WhatsAppCloudChannel` (production), `LogChannel` (local dev — writes the message + OTP to `storage/logs/whatsapp.log` and shows it in a dev-only toast so I can test without Meta), `EmailChannel` (fallback). Optional stub: `TwilioWhatsAppChannel` with TODOs.
- Select with `config/messaging.php` → `OTP_CHANNEL=whatsapp|log|email`.

`.env`:
```
OTP_CHANNEL=log                 # use whatsapp in production
OTP_EMAIL_FALLBACK=true
WHATSAPP_API_VERSION=v21.0      # keep configurable, Meta bumps versions
WHATSAPP_PHONE_NUMBER_ID=
WHATSAPP_BUSINESS_ACCOUNT_ID=
WHATSAPP_ACCESS_TOKEN=          # permanent System User token, never commit
WHATSAPP_APP_SECRET=            # to verify webhook signatures
WHATSAPP_WEBHOOK_VERIFY_TOKEN=
WHATSAPP_TPL_OTP=maradha_otp            # Authentication template
WHATSAPP_TPL_GATE_OTP=maradha_gate_otp  # Authentication template
WHATSAPP_TPL_TICKET=ticket_confirmation # Utility template, document header
WHATSAPP_TPL_REMINDER=event_reminder    # Utility template
WHATSAPP_TPL_LANG=en
```

Requirements:
- Send via `POST https://graph.facebook.com/{version}/{phone_number_id}/messages` with Bearer token, using **template messages only** for business-initiated messages (OTP, ticket, reminders) — free-form text is not allowed outside the 24-hour window.
- OTP templates use the **Authentication** category with the code in the body parameter and the copy-code (OTP) button parameter.
- Ticket PDF: upload to the Media endpoint (or use a short-lived signed public URL) and send as the template's document header with filename `MaRadha-Ticket-{REF}.pdf`.
- **Webhook** `POST /webhooks/whatsapp` (+ `GET` verification handshake with verify token). Verify `X-Hub-Signature-256` using the app secret. Record message statuses `sent → delivered → read → failed` into `whatsapp_messages`. Exclude the route from CSRF.
- Jobs: retry 3 times with backoff on 5xx/timeouts; do **not** retry on permanent errors (invalid number / not on WhatsApp / template paused) — mark failed and trigger email fallback if enabled.
- Never log the access token or plain OTP in production.
- In README, write a step-by-step **Meta setup guide**: create Meta Business + developer app, add WhatsApp product, register/verify the business phone number, create a System User + permanent token, submit the 4 templates above (give me the exact template text to submit), set the webhook URL, and note that Meta charges per message (authentication/utility pricing for Sri Lanka) — show where to check current rates.
- Admin → Settings: show WhatsApp connection status (test-send button to a number), template names, and toggle OTP channel / email fallback.

---

## 5. Gate check-in (gatekeeper interface)

Route group `/gate`, role `gatekeeper` or `admin`. Mobile-first, big buttons, dark high-contrast UI (works on a phone at night).

Flow:
1. Gatekeeper enters **reference number** (input auto-uppercase, auto-dash) **or scans QR** with phone camera (use `html5-qrcode` npm package).
2. System shows ticket card: guest name, partially masked WhatsApp number (`+94 77 *** **67`), ticket type, admits N, already checked-in count, **payment status** badge, event-date check.
   - Block with clear red screen if: not paid, cancelled/refunded, wrong event, fully checked in already (show who checked in and when).
3. Gatekeeper taps **"Send OTP to guest"** → 6-digit OTP sent to the guest's **WhatsApp** using the `maradha_gate_otp` template (same hashing/attempt rules, **5-min expiry**, resend after 30 s). Gate screen shows live delivery status from the webhook (Sent ✓ / Delivered ✓✓ / Read 🔵 / Failed). If failed or the guest has no phone signal, gatekeeper can tap "Send by email instead" (if fallback enabled) or escalate to override.
4. Guest tells the code → gatekeeper enters it → if correct and payment = paid → big **green "ALLOW ENTRY"** screen + success sound; record `checkins` row (ticket, gatekeeper, gate name, timestamp, count admitted, IP/device).
5. Group tickets: allow admitting 1..remaining people per check-in.
6. Fallback: **Manual override** (only `admin` role, or gatekeeper with admin PIN) with mandatory reason — logged and highlighted in admin.
7. Gatekeeper screen shows live counters: checked in / total sold, and last 10 check-ins at this gate.

---

## 6. Admin panel (`/admin`)

Roles: `super_admin` (everything + manage staff), `admin` (everything except staff/roles), `gatekeeper` (gate only).
Sidebar layout, same brand palette, responsive.

1. **Dashboard** — cards: total reservations, paid tickets, people admitted, revenue (LKR), remaining capacity, pending holds, failed payments, OTPs sent today. Charts: sales per day, revenue by ticket type, check-ins per 15 min on event night (live auto-refresh every 15 s). Funnel: emails entered → OTP verified → details → paid.
2. **Reservations** — table with search (ref, name, email, phone), filters (status, ticket type, date, checked-in yes/no), pagination; detail page with full **timeline** (WhatsApp OTP sent/delivered/verified, payment attempts, ticket sent on WhatsApp + email, check-ins, admin actions). Actions: resend ticket on WhatsApp, resend ticket email, download PDF, cancel, mark refunded, edit guest details, add internal note.
3. **Manual / complimentary booking** — admin creates booking for walk-in/VIP, payment method `cash|bank|complimentary`, ticket issued instantly.
4. **Ticket types** — CRUD, price, quota, sale start/end, active toggle, sort order.
5. **Check-in monitor** — live list of check-ins, per-gate stats, override log, search a ticket.
6. **Payments** — list, status, gateway refs, raw payload viewer, export.
7. **Guests** — list, booking history, block/unblock email.
8. **Content** — gallery images (upload/reorder/delete, auto WebP resize), lineup, FAQs, hero text, event settings (Section 2 fields), sales open/close toggle, maintenance banner.
9. **Promo codes** (optional, flag-guarded) — % or fixed, usage limit, expiry.
10. **Staff** — create admins/gatekeepers, reset passwords, assign gate name, deactivate.
11. **Logs** — activity/audit log (spatie), **WhatsApp message log** (template, number masked, status sent/delivered/read/failed, error code, timestamps; filter by status; retry failed), email log (sent/failed), OTP log (no codes shown — channel, sent/verified/failed/locked). Dashboard card: WhatsApp delivery rate today + failed count.
12. **Exports** — CSV/Excel of reservations, guests, check-ins, payments; printable guest list PDF for the door as backup.

---

## 7. Database (migrations + models + factories + seeders)

Suggested tables (adjust if you have a better design, explain why):
- `users` (staff) + spatie role tables, `gate_name`, `is_active`
- `guests` — id, name, phone_e164 (unique, indexed), phone_verified_at, email, email_verified_at, nic, whatsapp_opt_in, is_blocked, timestamps
- `otp_codes` — id, guest_id, destination (phone or email), channel (`whatsapp|email|log`), purpose (`reservation|my_ticket|gate_checkin`), code_hash, attempts, expires_at, consumed_at, whatsapp_message_id (nullable), ip, timestamps
- `whatsapp_messages` — id, guest_id, phone_e164, template, purpose, related_type/related_id (morph: otp/ticket), wamid (Meta message id, indexed), status (`queued|sent|delivered|read|failed`), error_code, error_message, payload JSON, sent_at, delivered_at, read_at, failed_at
- `ticket_types` — name, slug, description, price, quota, max_per_booking, sale_starts_at, sale_ends_at, is_active, sort
- `reservations` — guest_id, ticket_type_id, quantity, unit_price, discount, total, status (`draft|held|pending_payment|paid|cancelled|refunded|expired`), hold_expires_at, special_requests, additional_guests JSON, promo_code_id, source (`online|manual`), created_by
- `payments` — reservation_id, gateway, gateway_ref, amount, currency, status, method, payload JSON, paid_at
- `tickets` — reservation_id, reference (unique, indexed), token (uuid, unique), admits, checked_in_count, status, pdf_path, emailed_at
- `checkins` — ticket_id, user_id (gatekeeper), gate_name, people_count, method (`otp|override`), override_reason, ip, user_agent, created_at
- `gallery_images`, `lineup_artists`, `faqs`, `settings` (key/value), `promo_codes`, `email_logs`, `activity_log`

Seeders: super admin `admin@maradha.test / password`, gatekeeper `gate@maradha.test / password`, ticket types, FAQs, gallery from images folder, 30 demo reservations in mixed statuses.

---

## 8. Security & quality requirements

- CSRF on all forms, Form Request validation, mass-assignment protection.
- Rate limits: OTP send/verify, reference lookup at gate (prevent brute-forcing refs), login.
- OTPs hashed, single-use, purpose-scoped; never logged in plain text (except the `log` channel in local).
- WhatsApp webhook: signature verified, idempotent (same wamid/status processed once), throttled. Rate-limit OTP sends per phone number to protect against SMS/WhatsApp pumping costs; block obviously invalid numbers before calling Meta.
- Signed, expiring URLs for ticket download; policies so guests only see their own tickets.
- Capacity checks inside DB transactions with `lockForUpdate()` — no overselling.
- All money stored as integers (cents) or `decimal(10,2)`; never floats.
- Scheduled commands (`routes/console.php`): release expired holds every minute, prune old OTPs daily.
- Friendly error pages (404/419/429/500) in brand style.
- Pest feature tests at minimum for: WhatsApp OTP send (use `Http::fake()` for Meta API) / verify / lockout / email fallback on failure, webhook signature + status updates, phone normalisation, full reservation → mock payment → ticket issued + email queued, capacity can't be oversold, gate check-in happy path, unpaid ticket blocked, double check-in blocked, override requires admin.

---

## 9. Messages

**WhatsApp (primary — Meta-approved templates):**
1. `maradha_otp` — reservation / my-ticket OTP (Authentication)
2. `maradha_gate_otp` — "Your entry code for tonight" (Authentication)
3. `ticket_confirmation` — PDF ticket + reference + download button (Utility)
4. `event_reminder` — 1 day before + 3 hours before, only to opted-in guests (Utility) — toggle in settings

**Email (secondary, Blade templates, branded navy/gold):**
1. Ticket confirmation (PDF attached + download link) — always sent
2. OTP email — only when email fallback is used
3. Payment failed — retry link
4. Booking cancelled / refunded
5. Event reminder (copy of WhatsApp reminder)

---

## 10. Build phases (stop after each one)

1. **Setup** — new Laravel project, packages, Tailwind/Alpine/Vite, brand design tokens, `config/event.php`, `.env.example`, roles, staff auth, base layouts (public / admin / gate).
2. **Database** — all migrations, models, relationships, factories, seeders. Download & optimise images.
3. **Landing page** — all sections, animations, countdown, gallery lightbox, fully responsive.
4. **Messaging + reservation flow** — `MessageChannel` interface with `log` + WhatsApp Cloud + email drivers, webhook, `whatsapp_messages` log; then WhatsApp number → OTP → details → seat hold. (Build and test fully with `OTP_CHANNEL=log` first.)
5. **Mock payment + tickets** — gateway interface, mock checkout, ticket reference/QR/PDF, WhatsApp ticket + email, `/my-ticket`.
6. **Gate check-in** — ref/QR lookup, WhatsApp OTP to guest with live delivery status, allow/deny screens, override, live counters.
7. **Admin panel** — dashboard, reservations, content, staff, logs, exports.
8. **Hardening** — tests, rate limits, error pages, performance pass, README with full setup + deployment notes (cPanel/VPS, `php artisan queue:work`, cron for scheduler, storage:link).

Start with **Phase 1** now.
