# MaRadha Christmas and New Year parties

Landing pages, guest reservations and gate check-in for the two parties at MaRadha Colombo.

| | Guests | Admin |
|---|---|---|
| Christmas | `/` | `/admin` |
| New Year | `/new-year` | `/admin/new-year` |

The gate (`/gate`) is the same for both, and refuses a ticket on the wrong night.

**Progress:** all 8 phases are complete. Before going live, the site still needs a real payment provider and the event details that `php artisan site:check` lists. The full brief is in [docs/SPEC.md](docs/SPEC.md).

## Requirements

- PHP 8.3 or newer with `pdo_mysql`, `gd`, `mbstring`, `zip` and `exif`
- MySQL 8
- Composer 2, and Node 20.19+ or 22.12+

## Setup

Create two MySQL databases, `maradha_event` and `maradha_event_test` (used by the tests), then:

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan storage:link
php artisan migrate --seed
npm install
npm run build
```

With Laragon, choose **Menu > Apache > Reload** once and open <http://maradha_event.test>. Otherwise run `php artisan serve --port=8010` and open <http://localhost:8010>.

While changing CSS or JavaScript, keep `npm run dev` running.

## Test accounts

Created by `php artisan migrate --seed`, except when `APP_ENV=production`. The password for all of them is `password`.

| Email | Role | Can open |
|---|---|---|
| admin@maradha.test | Super admin | `/admin`, `/gate` |
| manager@maradha.test | Admin | `/admin`, `/gate` |
| gate@maradha.test | Gatekeeper | `/gate` |

Staff sign in at `/staff/login`. There is no registration page. To create an account from the server, such as the first super admin in production:

```sh
php artisan db:seed --class=RoleSeeder --force
php artisan staff:create --role=super_admin
```

## Demo data

Outside production, seeding also adds three sample ticket types (invented prices, labelled as samples) and 30 invented bookings in every status. Seeding again changes nothing except resetting the demo logins.

**Don't go live on a database that was seeded for development.** With `APP_ENV=production`, `php artisan db:seed --force` adds only the roles, the FAQs and your photos.

## Photos

1. Put past party photos and reel screenshots (JPEG, PNG or WebP) in `public/images/past-events/`.
2. Run `php artisan gallery:import`. They appear in the hero slideshow (the first six) and in the gallery. It makes fast WebP copies in three sizes, strips location data, and skips photos it already has.

Admins can also upload, describe, reorder and delete photos under **Content** in the admin panel. PHP's own limits must allow it: set `upload_max_filesize` to at least `16M`, and `post_max_size` to the most you upload at once, such as `128M`.

For the hotel's own photos, run `php artisan gallery:download-hotel` first. It asks you to confirm that the hotel has given permission.

## Queue and scheduler

WhatsApp messages and email are queued in the database. Keep a worker running, plus the scheduler, which gives back seats when a hold runs out and sends reminders:

```sh
php artisan queue:work --queue=otp,default   # codes go first
php artisan schedule:work   # in production, use cron: * * * * * php artisan schedule:run
```

With `OTP_CHANNEL=log`, codes don't need the worker.

## WhatsApp

**In development** (`OTP_CHANNEL=log`), nothing is sent. The code appears on the page and in `storage/logs/whatsapp.log`. This setting refuses to run when `APP_ENV=production`.

**In production**, follow [docs/WHATSAPP.md](docs/WHATSAPP.md). It covers the Meta account, the four templates to submit, the token, the webhook and error codes.

To run without WhatsApp, set `OTP_CHANNEL=email`.

## Payments

`PAYMENT_DRIVER=mock` opens a pretend checkout. No money moves, and it refuses to run when `APP_ENV=production`, so **online sales can't open until a real gateway is added**.

| Card | Result |
|---|---|
| `4242 4242 4242 4242` | Paid |
| `4000 0000 0000 0002` | Declined |
| Any other 12 to 19 digits | Paid |

To add PayHere, finish the TODOs in `app/Payments/PayHereGateway.php` and set `PAYMENT_DRIVER=payhere` with the `PAYHERE_*` values. For another provider, write a class that implements `App\Contracts\PaymentGateway` and list it in `config/payment.php`.

If money arrives but the seats have gone, or the booking was changed or already paid, the payment is refunded automatically. If that refund fails, the payment stays `paid` without a ticket and the error is logged.

## Tickets

A paid booking gets a reference (`MRX26-XXXX-XXXX`), a QR code holding a random token, and an A5 PDF. Both are sent by the queue: the PDF on WhatsApp, and always by email.

- The layout is `resources/views/tickets/pdf.blade.php`. PDFs are made on demand, so a design change applies to every ticket. `storage/fonts` must be writable.
- Download links work until the event ends, or for a day after it starts while `EVENT_END_TIME` is blank.
- `APP_URL` must be the real address before tickets are sold, because it is printed inside every QR code and link.
- Guests can get a ticket back at `/my-ticket` with their number and a code.

## Gate check-in

Gatekeepers sign in at `/staff/login` on their phone and land on `/gate`.

1. Scan the QR code, or type the 8 characters after `MRX26-`. A red screen means stop: not paid, cancelled, wrong day, or already used.
2. Send the guest a code. The screen shows when WhatsApp has sent, delivered and shown it. If it doesn't arrive, send it by email.
3. Enter the code the guest reads out and how many people are here. A green screen and a chime mean let them in.

If there is no code to be had, **Let in without a code** needs a reason and an admin: either signed in, or entering their PIN on the gatekeeper's phone. It never works for a ticket that is unpaid, cancelled or used.

Before the night:

- The site must be on **https**, or phones won't open the camera.
- Each admin sets their own gate PIN at `/staff/profile`. The demo admins use `246810`.
- A super admin creates gatekeepers under **Staff** in the admin panel.
- Print the guest list (**Reservations**, **Guest list for the door**) in case phones or the internet fail.
- Tickets only work from midnight on the event date until `EVENT_END_TIME`, or 24 hours after the start while that is blank. To practise earlier, set `GATE_ANY_DAY=true`. Production ignores it.
- The queue worker must be running, or codes aren't sent.

## Admin panel

`/admin` is for admins and super admins. Only super admins see **Staff**.

- **Reservations**: search, edit, resend, cancel and export. **Add booking** makes a ticket at once for cash, bank transfer or free guests, within the same seat limits.
- **Cancelling and refunding** stop the ticket and free its seats. They never move money: return it through the bank or gateway, then choose **Mark as refunded**.
- **Payments** warns when money arrived for a booking that isn't valid, so the guest can be refunded.
- **Settings** changes event details, closes online sales, shows a notice on the site, and tests the WhatsApp connection. A saved setting overrides `.env`. Clearing the field goes back to `.env`. Tokens are never shown or stored there.
- **Reminders** go to guests who asked for updates, one day and three hours before the start, by WhatsApp or email. Guests already inside are skipped.
- **Promo codes** are hidden until `BOOKING_PROMO_CODES=true`. Run `php artisan optimize` again after changing it in production.
- **Exports** and the printed guest list hold personal data. Each download is recorded in **Logs**.

## Environment variables

Everything is listed in `.env.example`. The groups specific to this app are:

| Variables | Purpose |
|---|---|
| `EVENT_*` | Event details. Leave a value blank until it is confirmed: the admin dashboard lists what is missing. |
| `OTP_*`, `WHATSAPP_*` | Messaging. `OTP_MAX_PER_IP_HOUR` limits codes per internet address: people sharing hotel Wi-Fi or a mobile network can share one address, so raise it if real guests get blocked. |
| `PAYMENT_DRIVER`, `PAYHERE_*` | Payment gateway. See Payments above. |
| `MAIL_*` | `log` by default. Use Mailpit or Mailtrap to see real mail in development. |

## Going live

Follow [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md): it covers VPS and cPanel, the queue worker, cron, backups, and checklists for launch and for the night. `php artisan site:check` lists what still has to be fixed.

## Tests and code style

The tests empty the `maradha_event_test` database. They refuse to start while the config is cached, because they would then empty the real one: run `php artisan optimize:clear` first.

```sh
php artisan test
vendor/bin/pint
```
