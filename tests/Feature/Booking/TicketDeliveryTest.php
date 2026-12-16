<?php

use App\Enums\MessageStatus;
use App\Enums\TicketStatus;
use App\Mail\TicketMail;
use App\Models\EmailLog;
use App\Models\Reservation;
use App\Models\TicketType;
use App\Models\WhatsappMessage;
use App\Services\TicketDelivery;
use App\Services\TicketPdf;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    config([
        'messaging.otp_channel' => 'whatsapp',
        'messaging.whatsapp.phone_number_id' => '555',
        'messaging.whatsapp.access_token' => 'secret-token',
        'event.date' => now()->addDays(10)->format('Y-m-d'),
        'event.start_time' => '18:00',
        'event.end_time' => '01:00',
    ]);
    $this->ticket = Reservation::factory()->for(TicketType::factory()->create(['name' => 'Standard']))->paid()->create()->ticket;
    $this->pdf = app(TicketPdf::class);
});

test('the PDF is a one page file that works until the party ends', function () {
    $url = $this->pdf->downloadUrl($this->ticket);

    $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf')
        ->assertDownload("MaRadha-Ticket-{$this->ticket->reference}.pdf");
    expect($response->getContent())->toStartWith('%PDF-')
        ->and(preg_match_all('#/Type /Page\b#', $response->getContent()))->toBe(1);

    $this->travelTo(now()->addDays(11)->setTime(0, 59));
    $this->get($url)->assertOk();
    $this->travelTo(now()->setTime(1, 1));
    $this->get($url)->assertRedirect('/my-ticket');
});

test('the PDF needs a signed link and a ticket that still counts', function () {
    $this->get("/tickets/{$this->ticket->token}")->assertRedirect('/my-ticket');
    $this->get("/tickets/{$this->ticket->token}?expires=9999999999&signature=abc")->assertRedirect('/my-ticket');

    $url = $this->pdf->downloadUrl($this->ticket);
    $this->ticket->update(['status' => TicketStatus::Cancelled]);
    $this->get($url)->assertRedirect('/my-ticket');
});

test('the QR code and links hold nothing personal', function () {
    $guest = $this->ticket->reservation->guest;

    expect($this->pdf->downloadUrl($this->ticket).$this->pdf->calendarUrl($this->ticket))
        ->not->toContain($guest->phone_e164)->not->toContain(rawurlencode($guest->name));
});

test('WhatsApp gets the PDF as a document, with the download button', function () {
    Mail::fake();
    Http::fake([
        '*/555/media' => Http::response(['id' => 'media-1']),
        '*/555/messages' => Http::response(['messages' => [['id' => 'wamid.9']]]),
    ]);

    app(TicketDelivery::class)->send($this->ticket);

    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/media')
        && $request->isMultipart() && str_contains($request->body(), '%PDF-')
        && str_contains($request->body(), "MaRadha-Ticket-{$this->ticket->reference}.pdf"));

    Http::assertSent(function (Request $request) {
        if (! str_ends_with($request->url(), '/messages')) {
            return false;
        }
        [$header, $body, $button] = $request['template']['components'];
        $suffix = $button['parameters'][0]['text'];

        expect($request['template']['name'])->toBe('ticket_confirmation')
            ->and($header['parameters'][0]['document'])->toBe(['id' => 'media-1', 'filename' => "MaRadha-Ticket-{$this->ticket->reference}.pdf"])
            ->and(array_column($body['parameters'], 'text'))->toBe([
                $this->ticket->reservation->guest->name,
                now()->addDays(10)->format('l j F Y').', 6:00 PM',
                $this->ticket->reference,
            ]);

        // Meta puts this after https://our-domain/tickets/ so it must be a working link.
        $this->get('/tickets/'.$suffix)->assertOk();

        return true;
    });

    expect(WhatsappMessage::sole())->status->toBe(MessageStatus::Sent)->wamid->toBe('wamid.9')->purpose->toBe('ticket');
});

test('a WhatsApp failure does not stop the email', function () {
    Mail::fake();
    Http::fake(['*' => Http::response(['error' => ['code' => 131026, 'message' => 'Message undeliverable']], 400)]);

    app(TicketDelivery::class)->send($this->ticket);

    expect(WhatsappMessage::sole())->status->toBe(MessageStatus::Failed)->error_code->toBe('131026')
        ->and(EmailLog::sole()->status)->toBe(MessageStatus::Sent);
    Mail::assertSent(TicketMail::class);
});

test('nothing goes to WhatsApp in email-only mode', function () {
    config(['messaging.otp_channel' => 'email']);
    Mail::fake();
    Http::fake();

    app(TicketDelivery::class)->send($this->ticket);

    Http::assertNothingSent();
    Mail::assertSent(TicketMail::class);
    expect(WhatsappMessage::count())->toBe(0);
});

test('the ticket email has the PDF attached and a download link', function () {
    config(['mail.default' => 'array']);

    app(TicketDelivery::class)->sendByEmail($this->ticket);

    $email = app('mailer')->getSymfonyTransport()->messages()->first()->getOriginalMessage();
    expect($email->getAttachments()[0]->getBody())->toStartWith('%PDF-')
        ->and($email->getHtmlBody())->toContain('/tickets/'.$this->ticket->token)->toContain($this->ticket->reference)
        ->and($email->getTextBody())->toContain('&signature=')->not->toContain('&amp;');
});

test('a busy booking session does not use up the ticket download limit', function () {
    foreach (range(1, 70) as $_) {
        $this->get('/reserve');
    }

    $this->get($this->pdf->downloadUrl($this->ticket))->assertOk();
});
