<?php

use App\Enums\MessageStatus;
use App\Enums\OtpPurpose;
use App\Exceptions\MessageFailed;
use App\Messaging\WhatsAppCloudChannel;
use App\Models\Guest;
use App\Models\TicketType;
use App\Models\WhatsappMessage;
use App\Services\OtpService;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'messaging.otp_channel' => 'whatsapp',
        'messaging.email_fallback' => true,
        'messaging.whatsapp.version' => 'v21.0',
        'messaging.whatsapp.phone_number_id' => '555',
        'messaging.whatsapp.access_token' => 'secret-token',
        'messaging.whatsapp.app_secret' => 'app-secret',
        'messaging.whatsapp.verify_token' => 'verify-me',
        'event.date' => now()->addDays(10)->format('Y-m-d'),
    ]);
    $this->guest = Guest::factory()->create(['phone_e164' => '+94771234567']);
});

function sendWhatsApp(OtpPurpose $purpose = OtpPurpose::Reservation): WhatsappMessage
{
    return app(OtpService::class)->send(test()->guest, $purpose, '10.0.0.1')->whatsappMessage->refresh();
}

function webhook(array $status, string $secret = 'app-secret')
{
    $body = json_encode(['object' => 'whatsapp_business_account', 'entry' => [['changes' => [['value' => ['statuses' => [$status]]]]]]]);

    return test()->call('POST', '/webhooks/whatsapp', server: [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, $secret),
    ], content: $body);
}

test('codes go out as an authentication template with a copy button', function () {
    Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.1']]])]);

    $message = sendWhatsApp();

    expect($message)->status->toBe(MessageStatus::Sent)->wamid->toBe('wamid.1')->payload->toBeNull();
    Http::assertSent(function ($request) {
        $components = $request['template']['components'];

        return $request->url() === 'https://graph.facebook.com/v21.0/555/messages'
            && $request->hasHeader('Authorization', 'Bearer secret-token')
            && $request['to'] === '94771234567'
            && $request['template']['name'] === 'maradha_otp'
            && preg_match('/^\d{6}$/', $components[0]['parameters'][0]['text'])
            && $components[1]['sub_type'] === 'url'
            && $components[1]['parameters'] === $components[0]['parameters'];
    });
});

test('gate codes use their own template', function () {
    Http::fake(['*' => Http::response(['messages' => [['id' => 'wamid.1']]])]);

    sendWhatsApp(OtpPurpose::GateCheckin);

    Http::assertSent(fn ($request) => $request['template']['name'] === 'maradha_gate_otp');
});

test('a permanent error is recorded, not retried, and offers email', function () {
    Http::fake(['*' => Http::response(['error' => ['code' => 131026, 'message' => 'Message undeliverable']], 400)]);
    TicketType::factory()->create(['slug' => 'standard']);

    $this->post('/reserve', ['country' => 'LK', 'phone' => '0712345678', 'ticket' => 'standard'])->assertRedirect('/reserve/verify');

    Http::assertSentCount(1);
    expect(WhatsappMessage::sole())
        ->status->toBe(MessageStatus::Failed)
        ->error_code->toBe('131026')
        ->error_message->toBe('Message undeliverable');
    $this->getJson('/reserve/verify/status')->assertExactJson(['status' => 'failed']);
    $this->get('/reserve/verify')->assertSee(['reach this number on WhatsApp', 'by email instead']);
});

test('errors are sorted into temporary and permanent', function (int $status, ?int $code, bool $permanent) {
    Http::fake(['*' => Http::response(['error' => ['code' => $code, 'message' => 'x']], $status)]);

    try {
        app(WhatsAppCloudChannel::class)->sendOtp('+94771234567', '123456', OtpPurpose::Reservation);
        $this->fail('No exception');
    } catch (MessageFailed $e) {
        expect($e->permanent)->toBe($permanent)->and($e->getMessage())->not->toContain('secret-token');
    }
})->with([
    'server error' => [500, 1, false],
    'too many requests' => [429, null, false],
    'throughput limit' => [400, 130429, false],
    'bad token' => [401, 190, true],
    'template paused' => [400, 132015, true],
]);

test('webhook setup needs the right token', function () {
    $query = fn (string $token) => '/webhooks/whatsapp?hub.mode=subscribe&hub.challenge=12345&hub.verify_token='.$token;

    $this->get($query('verify-me'))->assertOk()->assertSee('12345');
    $this->get($query('wrong'))->assertForbidden();

    config(['messaging.whatsapp.verify_token' => null]);
    $this->get($query(''))->assertForbidden();
});

test('webhook updates need a valid signature', function () {
    $message = WhatsappMessage::factory()->create(['wamid' => 'wamid.9']);

    webhook(['id' => 'wamid.9', 'status' => 'read'], 'forged')->assertForbidden();
    config(['messaging.whatsapp.app_secret' => null]);
    webhook(['id' => 'wamid.9', 'status' => 'read'], '')->assertForbidden();

    expect($message->refresh()->status)->toBe(MessageStatus::Sent);
});

test('statuses only move forward, however the updates arrive', function () {
    $message = WhatsappMessage::factory()->create(['wamid' => 'wamid.9']);

    webhook(['id' => 'wamid.9', 'status' => 'read', 'timestamp' => '1765000200'])->assertOk();
    webhook(['id' => 'wamid.9', 'status' => 'delivered', 'timestamp' => '1765000100'])->assertOk();
    webhook(['id' => 'wamid.9', 'status' => 'delivered', 'timestamp' => '1765000999'])->assertOk();

    expect($message->refresh())
        ->status->toBe(MessageStatus::Read)
        ->and($message->delivered_at->timestamp)->toBe(1765000100);
});

test('a failure reported later by webhook is recorded', function () {
    $message = WhatsappMessage::factory()->create(['wamid' => 'wamid.9']);

    webhook(['id' => 'wamid.9', 'status' => 'failed', 'errors' => [['code' => 131026, 'title' => 'Message undeliverable']]])->assertOk();

    expect($message->refresh())->status->toBe(MessageStatus::Failed)->error_code->toBe('131026');
});

test('updates for unknown messages and odd payloads are accepted quietly', function () {
    webhook(['id' => 'wamid.unknown', 'status' => 'delivered'])->assertOk();
    webhook(['id' => 'wamid.unknown', 'status' => 'something_new'])->assertOk();
    webhook([])->assertOk();
});

test('phone numbers are normalised', function (string $input, string $country, ?string $expected) {
    expect(PhoneNumber::toE164($input, $country))->toBe($expected);
})->with([
    ['0771234567', 'LK', '+94771234567'],
    ['771234567', 'LK', '+94771234567'],
    ['+94 77 123 4567', 'LK', '+94771234567'],
    ['0094 77-123-4567', 'LK', '+94771234567'],
    ['+44 7400 123456', 'LK', '+447400123456'],
    ['07400 123456', 'GB', '+447400123456'],
    ['0112550136', 'LK', null],
    ['', 'LK', null],
]);
