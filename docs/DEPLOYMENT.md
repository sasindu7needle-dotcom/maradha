# Putting the site live

For whoever runs the server. You need PHP 8.3 or newer (with `gd`, `mbstring`, `zip`, `intl`, `pdo_mysql`), MySQL 8, Composer, and **https**. A VPS is the better choice. Shared cPanel hosting works if it offers SSH, cron, and long-running PHP commands.

`php artisan site:check` lists whatever still has to be fixed. Don't announce the site until it says **Ready**.

## First installation

1. On your own computer, run `npm ci && npm run build`. The server doesn't need Node if you upload `public/build`.
2. Upload the project **without** `.env`, `node_modules`, `vendor` or `public/hot`. Point the web address at the `public` folder, never at the project folder.
3. On the server:

   ```sh
   composer install --no-dev --optimize-autoloader
   cp .env.example .env          # then fill it in, see below
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --force   # roles and FAQs only: no demo data in production
   php artisan storage:link
   php artisan staff:create --role=super_admin
   php artisan optimize
   ```

4. Make `storage` and `bootstrap/cache` writable by the web server.
5. Start the queue worker and the scheduler (below).
6. Sign in at `/staff/login`. Add ticket types, photos, the remaining settings and staff accounts. Each admin sets a gate PIN at `/staff/profile`.
7. Run `php artisan site:check`.

### `.env` in production

| Setting | Value |
|---|---|
| `APP_ENV`, `APP_DEBUG` | `production`, `false` |
| `APP_URL` | The real `https://` address. It is printed in every QR code, and the site refuses requests for any other domain. |
| `DB_*` | A database user that can reach only this database |
| `MAIL_*` | Real SMTP details. Every ticket is emailed. |
| `OTP_CHANNEL` | `whatsapp`, or `email` until Meta approves the templates (see [WHATSAPP.md](WHATSAPP.md)) |
| `PAYMENT_DRIVER` | `paycorp`. `mock` is refused in production. |
| `PAYCORP_ENDPOINT`, `PAYCORP_AUTH_TOKEN`, `PAYCORP_HMAC_SECRET`, `PAYCORP_CLIENT_ID` | From Sampath's API credential sheet. `ENDPOINT` is the full `https://` address on the sheet; `CLIENT_ID` is the LKR one if it lists several. Paycorp sends guests back to `APP_URL/payments/paycorp/callback/...`, so `APP_URL` must be right. |
| `LOG_STACK`, `LOG_LEVEL` | `daily`, `warning` |
| `TRUSTED_PROXIES` | Leave blank unless a CDN such as Cloudflare or a load balancer is in front. Then give its addresses: without them, every visitor seems to share one address and they block each other. |

After **any** change to `.env`, run `php artisan optimize` and `php artisan queue:restart`.

Keep a copy of `APP_KEY` somewhere safe. ID numbers can't be read without it.

## Queue worker

It sends every code, ticket and email. If it stops, guests can't get in. Codes go first.

**VPS**, with Supervisor (`/etc/supervisor/conf.d/maradha.conf`):

```ini
[program:maradha-queue]
command=php /var/www/maradha_event/artisan queue:work --queue=otp,default --max-time=3600
numprocs=2
process_name=%(program_name)s_%(process_num)02d
user=www-data
autostart=true
autorestart=true
stopwaitsecs=60
stdout_logfile=/var/www/maradha_event/storage/logs/queue.log
```

**cPanel**, as a cron job every minute. `flock` keeps exactly one worker running and replaces it when it ends:

```sh
* * * * * cd ~/maradha_event && flock -n storage/queue.lock php artisan queue:work --queue=otp,default --max-time=3500 >/dev/null 2>&1
```

## Scheduler

It gives back unpaid seats and sends reminders. One cron job every minute, on either kind of server:

```sh
* * * * * cd /path/to/maradha_event && php artisan schedule:run >/dev/null 2>&1
```

## Web server

**Apache and cPanel:** `public/.htaccess` already handles addresses, compression and caching. Turn on "Force HTTPS redirect". In the PHP settings, use `upload_max_filesize=16M`, `post_max_size=128M`, `memory_limit=256M`, and turn on OPcache.

**Nginx:**

```nginx
server {
    listen 443 ssl;
    http2 on;
    server_name party.example.com;
    root /var/www/maradha_event/public;
    index index.php;
    client_max_body_size 128M;
    gzip on;
    gzip_types text/css application/javascript application/json image/svg+xml;

    location ~ ^/(build/assets|storage/gallery)/ { add_header Cache-Control "public, max-age=31536000, immutable"; }
    location ^~ /images/ { add_header Cache-Control "public, max-age=604800"; }
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }
    location ~ /\.(?!well-known) { deny all; }
}
```

Add your certificate lines, and a second `server` block that redirects port 80 to https.

## Updating

```sh
php artisan down
# upload the new files, including public/build
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
php artisan queue:restart
php artisan up
```

Don't update on the day of a party. Never run `php artisan test` on the server.

## Backups

Back up the database every day, and every hour on the day of each party. Store copies on another machine, with `storage/app` and `.env`.

```sh
mysqldump --single-transaction maradha_event | gzip > ~/backups/maradha-$(date +\%F-\%H).sql.gz
```

Restore one into an empty test database before you sell the first ticket, to prove it works.

## Watching it

Point a free uptime monitor at `/up`: it fails when the site or its database is down. The admin dashboard shows a red notice when the scheduler stops, messages pile up, or jobs fail. Errors are in `storage/logs`.

## The New Year party

It has its own pages at `/new-year` and its own admin panel at `/admin/new-year`. Before sharing the address:

1. In **Admin > New Year > Settings**, set the date, start time, capacity and terms. The venue and contact details follow Christmas until you change them.
2. Add its ticket types. `/new-year` is public as soon as the site is, but sells nothing without one.
3. Create its two WhatsApp templates (see [WHATSAPP.md](WHATSAPP.md)).

`php artisan site:check` lists what is missing. After Christmas, the gate changes to New Year by itself.

## Before selling tickets

- [ ] `php artisan site:check` says **Ready**.
- [ ] One real booking, from start to finish, paid with a real card. Refund it afterwards.
- [ ] The ticket arrives on WhatsApp and by email, and its download link opens.
- [ ] An iPhone and an Android phone scan its QR code at `/gate`, and the gate code arrives.
- [ ] The hotel has approved the terms and refund policy.

## On the day

- [ ] The dashboard shows no red notice.
- [ ] Every gatekeeper has signed in on their own phone and allowed the camera.
- [ ] Every admin at the party knows their gate PIN.
- [ ] The printed guest list is at the door (**Reservations**, **Guest list for the door**), printed after the last sale.
- [ ] Phones are charged, and one has mobile data in case the Wi-Fi fails.

## Afterwards

The database holds names, phone numbers and perhaps ID numbers. Export what the accounts need, then delete the rest once refunds are settled.
