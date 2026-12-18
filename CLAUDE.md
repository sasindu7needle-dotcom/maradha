# MaRadha parties

Landing page, guest reservations and gate check-in for two parties at MaRadha Colombo: Christmas on 24 December 2026 (`/`, `/admin`) and, since 2026-12-15, New Year on 31 December 2026 at 8 PM (`/new-year`, `/admin/new-year`).

The full brief is in `docs/SPEC.md`. Build it in the phases of its Section 10 and **stop after each phase** for the owner's "continue".

**Status: all 8 phases are complete. Since 2026-12-19 the real gateway is Sampath Paycorp (`PAYMENT_DRIVER=paycorp`, `PAYCORP_*` in `.env`); it still needs a live test payment and refund. Still needed before launch: the owner's answers on tickets, times, terms and the web address.**

## Decisions that go beyond the brief

- Laravel 13, because Laravel 12 no longer gets bug fixes. Composer is pinned to PHP 8.3 so the lock file deploys on 8.3 or newer.
- Tailwind 4: brand tokens live in `resources/css/app.css` (`midnight`, `pine`, `gold`, `berry`, `ivory`). There is no `tailwind.config.js`.
- QR codes use `endroid/qr-code`.
- Breeze was used to scaffold auth, then removed. Staff auth lives under `/staff`; there is no registration.
- Tests run on MySQL (`maradha_event_test`), because capacity checks depend on `lockForUpdate()`.

- Money is integer LKR cents everywhere; show it with `App\Support\Money::format()`.
- maradha.lk photos are downloaded only after the owner confirms the hotel's permission (`gallery:download-hotel`). **The owner said on 2026-12-13 that there is no permission**, so don't use the hotel's photos or logos. The site uses the owner's own past-party photos from `public/images/past-events/`.

## Two parties

- `App\Enums\Party` lists them. Ticket types, reservations, promo codes, settings, gallery, lineup and FAQs have an `event` column (`BelongsToParty`). Payments, tickets, check-ins and guests reach it through the reservation. Guests, staff and logs are shared.
- Nothing is filtered by itself: every list needs `forParty()`.
- Every guest and admin route exists once per party. Link with `$event->route()` in views and `$this->toRoute()` in controllers, never plain `route()`, or staff and guests slip into the other party.
- `EventDetails` speaks for the party in the address (`SetParty`). Code holding a booking or ticket uses `$event->for($reservation->event)`: payment callbacks, jobs and the gate have no such address. Emails about a booking extend `PartyMail`; `during()` does the same for other views.
- `/admin/new-year` returns 404 for Christmas records and the reverse (`EnsureSameParty`).
- New Year uses Christmas's venue and contact details until it has its own (`EventDetails::SHARED`). `otp_channel` and `email_fallback` are one setting for the whole site.
- The gate, `/tickets/{token}`, the webhooks and payment callbacks are shared. `EventDetails::atGate()` picks the party the gate shows. References start with MRX26 or MRN27.
- WhatsApp ticket and reminder templates name the party in their approved text, so each has its own (`Party::template()`).

## Conventions

- The landing page is `resources/views/home.blade.php`: only the hero, the ticket pop-up and the footer, at the owner's request (2026-12-14). The event, lineup, gallery, venue and FAQ partials are still in `views/home/` but are not used. The hero opens with the event artwork, `public/images/hero/hero-{desktop,mobile}-{width}.webp` (made from the PNGs beside them; mobile below `lg`), then any gallery photos marked for the slideshow. Delete the WebP files and it falls back to the photos, then the drawn skyline. New Year's artwork is in `public/images/hero/new-year/` under the same file names. It was made on 2026-12-17 from the owner's PNGs in `hero/newyear/`: desktop from "Midnight Navy Golden Gala-2" (landscape), mobile from "Champagne Gold New Year's Eve Gala-1" (portrait).
- `views/home/tickets.blade.php` is a pop-up (`<dialog>`), not a page section. Links to `#tickets` open it (`ticketsDialog` in `landing.js`).
- `App\Services\Availability` is for display only. `BookingService::hold()` is what really checks seats: it locks every ticket type first, so any new code that takes seats must do the same.
- The booking in progress is found through `BookingSession`. Trust `reservation.verified_at`, never `guest.phone_verified_at`: anyone can type someone else's number.
- Codes go through `OtpService`, messages through a `MessageChannel` made by `ChannelFactory`. The ticket button URL submitted to Meta is `/tickets/{{1}}` (see `docs/WHATSAPP.md`): don't change that route.
- Paycorp (`PaycorpGateway`): the guest's return to `/payments/paycorp/callback/{order}` is unsigned, so the result comes only from our own PAYMENT_COMPLETE call. Amounts are cents. Refunds use PAYMENT_REAL_TIME REFUND, which no test against the real bank has confirmed yet.
- Payments settle only in `PaymentService::settle()`: idempotent, and refunds what it can't confirm. Lock order everywhere is all ticket types, then the reservation, then the payment.
- Send or resend a ticket with `TicketDelivery`; PDFs, QR codes and signed links come from `TicketPdf`. QR codes hold `/gate/t/{token}`: don't change that route.
- Check-ins are written only by `CheckinService`, with the reservation and then the ticket locked. `EntryBlock` reasons can't be overridden. `checkins.approved_by` is the admin behind an override; the admin panel should highlight those.
- Gate codes skip the per-address limit in `OtpService`, because all gate phones share one Wi-Fi.
- Give every `throttle` its own name (`throttle:60,1,tickets`): without one, all routes share a single counter.
- `/my-ticket` must look the same for known and unknown numbers until a code is entered (`MyTicketAccess`).
- Guest names must be in Latin letters, because DomPDF can't print Sinhala or Tamil.
- `Reservation::takingSeats()` defines what uses capacity. `TicketType::remaining()` is only safe for booking inside a transaction with the row locked.
- Booking, payment and ticket fields that guests must not control are not fillable; services set them with `forceFill()`.

- Admin pages use the `x-admin.*` components (table, badge, select, area, check, tabs, move, delete, export). Figures come from `App\Services\Stats`, a booking's history from `Timeline`, downloads from `TableExport` (it stops spreadsheet formulas).
- Staff bookings and cancellations go through `BookingService::createManual()` and `cancel()`. Money paid for a booking that isn't valid is `Payment::owedBack()`.
- Settings are stored only when they differ from `.env`. Read the messaging ones through `ChannelFactory`.
- Run one test suite at a time, and never alongside `artisan optimize` or `config:cache`: a cached config makes tests use the real database. `tests/TestCase.php` refuses to start then; keep that guard.
- `App\Services\Health` feeds `site:check` and the dashboard's red notice. Add a check there when something new must be set up before launch.
- `views/errors` must not use the database, layouts or built CSS. Headers are set in `SecurityHeaders`; a new external script or frame may need a change there.

- Read event details through `App\Services\EventDetails` (`$event` in every view), never `config('event.*')`. Blank means "not confirmed": don't invent a value.
- Roles come from `App\Enums\StaffRole`. `is_active` and `gate_name` are not mass assignable.
- Layouts: `x-layouts.public`, `x-layouts.auth`, `x-layouts.admin`, `x-layouts.gate`. Admin sidebar items appear once their route exists.
- After PHP changes: `vendor/bin/pint` and `php artisan test`.
