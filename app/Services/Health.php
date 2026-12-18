<?php

namespace App\Services;

use App\Enums\OtpChannel;
use App\Enums\Party;
use App\Enums\StaffRole;
use App\Messaging\ChannelFactory;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Finds what would stop the site working: while it runs, and before it goes live. */
class Health
{
    private const HEARTBEAT = 'health:scheduler';

    public function __construct(private EventDetails $event, private ChannelFactory $channels) {}

    /** The scheduler calls this every minute, which proves that it is running. */
    public function beat(): void
    {
        Cache::put(self::HEARTBEAT, now()->timestamp, now()->addDay());
    }

    /** @return list<string> what is broken right now */
    public function problems(): array
    {
        $problems = [];
        $beat = Cache::get(self::HEARTBEAT);

        if (! $beat || now()->timestamp - $beat > 300) {
            $problems[] = "The scheduler isn't running: unpaid holds and reminders depend on it.";
        }

        if (config('queue.default') === 'database') {
            // Jobs waiting for a later retry have a future time, so they don't count.
            $oldest = DB::table(config('queue.connections.database.table'))->whereNull('reserved_at')->min('available_at');

            if ($oldest && now()->timestamp - $oldest > 180) {
                $problems[] = "The queue worker isn't keeping up: codes and tickets are waiting to be sent.";
            }
        }

        $failed = DB::table('failed_jobs')->where('failed_at', '>', now()->subDay())->count();

        if ($failed) {
            $problems[] = "{$failed} background ".str('job')->plural($failed).' failed in the last 24 hours. The message logs show which guests are affected.';
        }

        return $problems;
    }

    /** @return array{must: list<string>, should: list<string>} what to settle before going live */
    public function beforeLaunch(): array
    {
        $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);
        $whatsapp = config('messaging.whatsapp');
        $christmas = $this->event->for(Party::Christmas);
        $start = $christmas->startsAt();
        $newYear = $this->event->for(Party::NewYear);
        $newYearReady = (bool) $newYear->startsAt()?->isFuture();
        $newYearOnSale = $this->onSale(Party::NewYear);
        // Filtered here, not by role in the query: on a new server the roles may not exist yet.
        $admins = User::with('roles')->where('is_active', true)->get()
            ->filter(fn (User $user) => $user->roles->whereIn('name', [StaffRole::SuperAdmin->value, StaffRole::Admin->value])->isNotEmpty());
        $usesWhatsApp = $this->channels->default() === OtpChannel::WhatsApp;
        $channelReady = filled($whatsapp['access_token']) && filled($whatsapp['phone_number_id']);

        return [
            'must' => $this->failing([
                'Set APP_ENV=production.' => app()->isProduction(),
                'Set APP_DEBUG=false, or errors show passwords to visitors.' => ! config('app.debug'),
                'Set APP_URL to the real https address. It goes into every QR code and link.' => str_starts_with((string) config('app.url'), 'https://') && ! preg_match('/(^localhost|\.test|^[\d.]+)$/', $host),
                'Run "npm run build" and upload public/build.' => is_file(public_path('build/manifest.json')),
                'Delete public/hot: it points visitors at a development server.' => ! is_file(public_path('hot')),
                'Run "php artisan storage:link", or photos won\'t show.' => is_dir(public_path('storage')),
                'Make storage and storage/fonts writable, or ticket PDFs fail.' => is_writable(storage_path()) && is_dir(storage_path('fonts')) && is_writable(storage_path('fonts')),
                'Turn on the PHP extensions gd, mbstring and zip.' => extension_loaded('gd') && extension_loaded('mbstring') && extension_loaded('zip'),
                'Connect a real payment provider: PAYMENT_DRIVER is still "mock", which takes no money.' => config('payment.driver') !== 'mock' && isset(config('payment.gateways')[config('payment.driver')]),
                'Fill in PAYCORP_ENDPOINT (https), PAYCORP_AUTH_TOKEN, PAYCORP_HMAC_SECRET and PAYCORP_CLIENT_ID.' => config('payment.driver') !== 'paycorp' || $this->paycorpReady(),
                'Set OTP_CHANNEL to whatsapp or email: "log" sends nothing to guests.' => $this->channels->default() !== OtpChannel::Log,
                'Set OTP_SHOW_ON_PAGE=false: it shows every code on the page, so anyone can book with any number.' => ! config('messaging.show_on_page'),
                'Fill in the WHATSAPP_* values.' => ! $usesWhatsApp || ($channelReady && filled($whatsapp['app_secret']) && filled($whatsapp['verify_token'])),
                'Set up real email (MAIL_*): every ticket is emailed too.' => ! in_array(config('mail.default'), ['log', 'array'], true),
                'Set the event date and start time, in the future.' => (bool) $start?->isFuture(),
                'Add a ticket type that is on sale.' => $this->onSale(Party::Christmas),
                'Set the New Year party\'s date and start time, in the future: its tickets are already on sale.' => $newYearReady || ! $newYearOnSale,
                'Create a super admin: php artisan staff:create --role=super_admin' => $admins->contains(fn (User $user) => $user->hasRole(StaffRole::SuperAdmin->value)),
                'Remove the demo accounts ending in @maradha.test. Their password is public.' => ! User::where('email', 'like', '%@maradha.test')->exists(),
            ]),
            'should' => $this->failing([
                'Confirm the missing event details: '.strtolower(implode(', ', $christmas->missing())).'.' => $christmas->missing() === [],
                'Finish the New Year party before sharing /new-year: it needs a date, a start time and a ticket type that is on sale.' => $newYearReady && $newYearOnSale,
                'Confirm the missing New Year details: '.strtolower(implode(', ', $newYear->missing())).'.' => $newYear->missing() === [],
                'Give every admin a gate PIN at /staff/profile, so they can approve entries without a code.' => $admins->every(fn (User $user) => filled($user->override_pin)),
                'Raise OTP_MAX_PER_IP_HOUR to about 30: guests on one Wi-Fi or mobile network share an address.' => config('messaging.otp.max_per_ip_hour') >= 20,
                'Raise PHP\'s upload_max_filesize to 16M for photo uploads.' => $this->bytes(ini_get('upload_max_filesize')) >= 15 << 20 && $this->bytes(ini_get('post_max_size')) >= 15 << 20,
                'Run "php artisan optimize" after every change to .env or the code.' => app()->configurationIsCached() && app()->routesAreCached(),
                'Set LOG_STACK=daily and LOG_LEVEL=warning, so logs don\'t fill the disk.' => config('logging.default') !== 'stack' || config('logging.channels.stack.channels') === ['daily'],
            ]),
        ];
    }

    /**
     * @param  array<string, bool>  $checks  advice => whether it is already fine
     * @return list<string>
     */
    private function failing(array $checks): array
    {
        return array_keys(array_filter($checks, fn (bool $passed) => ! $passed));
    }

    private function paycorpReady(): bool
    {
        $paycorp = config('payment.paycorp');

        return str_starts_with((string) $paycorp['endpoint'], 'https://')
            && filled($paycorp['auth_token']) && filled($paycorp['hmac_secret']) && filled($paycorp['client_id']);
    }

    private function onSale(Party $party): bool
    {
        return TicketType::forParty($party)->get()->contains(fn (TicketType $type) => $type->isOnSale());
    }

    private function bytes(string|false $size): int
    {
        $units = ['K' => 10, 'M' => 20, 'G' => 30];

        return (int) $size <= 0 ? PHP_INT_MAX : (int) $size << ($units[strtoupper(substr((string) $size, -1))] ?? 0);
    }
}
