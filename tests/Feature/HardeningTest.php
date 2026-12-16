<?php

use App\Enums\StaffRole;
use App\Models\Reservation;
use App\Models\TicketType;
use App\Models\User;
use App\Services\Health;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

test('error pages are branded and explain what to do', function (int $status, string $title) {
    config(['app.debug' => false]);
    Route::get('/reserve/boom', fn () => abort($status, headers: ['Retry-After' => 600]));

    $page = $this->get('/reserve/boom')->assertStatus($status)->assertSee($title, false)->assertSee('Back to booking');
    expect($page->headers->get('X-Frame-Options'))->toBe('DENY');
    if ($status === 429) {
        $page->assertSee('Wait 10 minutes');
    }
})->with([[403, 'this account'], [404, 'find that page'], [419, 'open too long'], [429, 'Too many tries'], [500, 'went wrong'], [503, 'back in a moment']]);

/** Runs a request while the default database cannot be reached. */
function withoutDatabase(Closure $request): void
{
    $normal = config('database.default');
    config(['database.connections.broken' => [...config('database.connections.mysql'), 'port' => 1, 'password' => 'secret-password'], 'database.default' => 'broken']);

    try {
        $request();
    } finally {
        config(['database.default' => $normal]);
    }
}

test('the error page works and gives nothing away when the database is down', function () {
    config(['app.debug' => false]);

    withoutDatabase(fn () => $this->get('/')->assertStatus(500)->assertSee('went wrong')->assertDontSee('secret-password'));
});

test('private pages are never kept by the browser', function () {
    expect($this->actingAs(staff())->get('/admin/guests')->headers->get('Cache-Control'))->toContain('no-store')
        ->and($this->get('/')->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'");
});

test('repeated sign-ins and ticket lookups are slowed down', function () {
    $user = staff(StaffRole::Gatekeeper);
    foreach (range(1, 5) as $try) {
        $this->post('/staff/login', ['email' => $user->email, 'password' => 'wrong']);
    }
    $this->post('/staff/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->actingAs($user);
    foreach (range(1, 30) as $try) {
        $this->post('/gate/lookup', ['reference' => 'MRX26-AAAA-AAAA']);
    }
    $this->post('/gate/lookup', ['reference' => 'MRX26-AAAA-AAAA'])->assertTooManyRequests();
});

test('a visitor cannot fake their address when no proxy is trusted', function () {
    Route::get('/ip', fn () => request()->ip());

    $this->get('/ip', ['X-Forwarded-For' => '1.2.3.4'])->assertSee('127.0.0.1');
    config(['trustedproxy.proxies' => '127.0.0.1']);
    $this->get('/ip', ['X-Forwarded-For' => '1.2.3.4'])->assertSee('1.2.3.4');
});

test('problems with the scheduler, queue and jobs are noticed', function () {
    $health = app(Health::class);
    config(['queue.default' => 'database']);
    expect(implode($health->problems()))->toContain('scheduler');

    $health->beat();
    expect($health->problems())->toBe([]);

    DB::table('jobs')->insert(['queue' => 'otp', 'payload' => '{}', 'attempts' => 0, 'available_at' => now()->subMinutes(5)->timestamp, 'created_at' => now()->timestamp]);
    DB::table('failed_jobs')->insert(['uuid' => 'x', 'connection' => 'database', 'queue' => 'otp', 'payload' => '{}', 'exception' => 'x', 'failed_at' => now()]);
    expect($health->problems())->toHaveCount(2);
    $this->actingAs(staff())->get('/admin')->assertSee('queue worker')->assertSee('1 background job failed', false);

    $this->travel(10)->minutes();
    expect(implode($health->problems()))->toContain('scheduler');
});

test('the launch check catches unsafe settings', function () {
    User::factory()->create(['email' => 'admin@maradha.test']);
    config(['payment.driver' => 'mock', 'messaging.otp_channel' => 'log']);
    $must = implode(' ', app(Health::class)->beforeLaunch()['must']);

    expect($must)->toContain('APP_ENV', 'mock', 'OTP_CHANNEL', '@maradha.test', 'ticket type');
    $this->artisan('site:check')->assertFailed();

    TicketType::factory()->create();
    expect(implode(' ', app(Health::class)->beforeLaunch()['must']))->not->toContain('ticket type');
});

test('the health address fails when the database does', function () {
    $this->get('/up')->assertOk();
    withoutDatabase(fn () => $this->get('/up')->assertStatus(500));
});

test('a booking can only be opened by the browser that made it', function () {
    $paid = Reservation::factory()->paid()->create();

    $this->get('/reserve/ticket')->assertRedirect();
    $this->get("/reserve/resume/{$paid->public_id}")->assertRedirect()->assertSessionMissing('booking');
    $this->get("/tickets/{$paid->ticket->token}")->assertRedirect('/my-ticket');
    $this->get("/gate/t/{$paid->ticket->token}")->assertRedirect('/staff/login');
});
