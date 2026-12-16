<?php

namespace App\Messaging;

use App\Contracts\MessageChannel;
use App\Enums\OtpPurpose;
use App\Exceptions\MessageFailed;
use App\Models\Ticket;
use App\Services\EventDetails;
use App\Services\TicketPdf;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Meta WhatsApp Business Cloud API. Sends approved templates only. */
class WhatsAppCloudChannel implements MessageChannel
{
    /** Meta error codes that clear up by themselves: rate limits and outages. */
    private const TEMPORARY_ERRORS = [1, 2, 4, 80007, 130429, 131000, 131016, 131056, 133004];

    public function __construct(private TicketPdf $pdf, private EventDetails $event) {}

    public function sendOtp(string $to, string $code, OtpPurpose $purpose): ?string
    {
        $template = $purpose === OtpPurpose::GateCheckin ? 'gate_otp' : 'otp';
        $parameter = [['type' => 'text', 'text' => $code]];

        // Authentication templates take the code twice: in the body and in the copy button.
        return $this->sendTemplate($to, config("messaging.whatsapp.templates.{$template}"), [
            ['type' => 'body', 'parameters' => $parameter],
            ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => $parameter],
        ]);
    }

    public function sendReminder(Ticket $ticket, string $when): ?string
    {
        $guest = $ticket->reservation->guest;

        return $this->sendTemplate($guest->phone_e164, $ticket->reservation->event->template('reminder'), [
            ['type' => 'body', 'parameters' => [$this->text($guest->name), $this->text($when), $this->text($ticket->reference)]],
        ]);
    }

    public function sendTicket(Ticket $ticket): ?string
    {
        $reservation = $ticket->reservation;

        $media = $this->request(fn (PendingRequest $http) => $http
            ->attach('file', $this->pdf->render($ticket), $this->pdf->filename($ticket), ['Content-Type' => 'application/pdf'])
            ->post('media', ['messaging_product' => 'whatsapp', 'type' => 'application/pdf']));

        return $this->sendTemplate($reservation->guest->phone_e164, $reservation->event->template('ticket'), [
            ['type' => 'header', 'parameters' => [[
                'type' => 'document',
                'document' => ['id' => $media->json('id'), 'filename' => $this->pdf->filename($ticket)],
            ]]],
            ['type' => 'body', 'parameters' => [
                $this->text($reservation->guest->name),
                $this->text($this->event->for($reservation->event)->startsAt()?->format('l j F Y, g:i A') ?? 'To be announced'),
                $this->text($ticket->reference),
            ]],
            // The template's button is https://our-domain/tickets/{{1}}.
            ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [
                $this->text(Str::after($this->pdf->downloadUrl($ticket), '/tickets/')),
            ]],
        ]);
    }

    public function sendTemplate(string $to, string $template, array $components = []): ?string
    {
        return $this->request(fn (PendingRequest $http) => $http->post('messages', [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => ltrim($to, '+'),
            'type' => 'template',
            'template' => [
                'name' => $template,
                'language' => ['code' => config('messaging.whatsapp.language')],
                'components' => $components,
            ],
        ]))->json('messages.0.id');
    }

    /**
     * Asks Meta about our number: proves that the token and number ID work.
     *
     * @return array{number: ?string, name: ?string, quality: ?string}
     *
     * @throws MessageFailed
     */
    public function connection(): array
    {
        $number = $this->request(fn (PendingRequest $http) => $http->get('', ['fields' => 'display_phone_number,verified_name,quality_rating']));

        return [
            'number' => $number->json('display_phone_number'),
            'name' => $number->json('verified_name'),
            'quality' => $number->json('quality_rating'),
        ];
    }

    /** @return array{type: string, text: string} */
    private function text(string $value): array
    {
        return ['type' => 'text', 'text' => Str::squish($value)]; // Meta rejects line breaks
    }

    /**
     * Runs one call to Meta, turning anything but success into a MessageFailed.
     *
     * @param  callable(PendingRequest): Response  $call
     */
    private function request(callable $call): Response
    {
        $config = config('messaging.whatsapp');

        if (blank($config['access_token']) || blank($config['phone_number_id'])) {
            throw new MessageFailed('WhatsApp is not configured.', permanent: true, errorCode: 'config');
        }

        try {
            $response = $call(Http::withToken($config['access_token'])
                ->baseUrl("https://graph.facebook.com/{$config['version']}/{$config['phone_number_id']}")
                ->acceptJson()
                ->timeout(20));
        } catch (ConnectionException) {
            throw new MessageFailed('Could not reach WhatsApp.', permanent: false, errorCode: 'timeout');
        }

        if ($response->failed()) {
            throw $this->failure($response);
        }

        return $response;
    }

    private function failure(Response $response): MessageFailed
    {
        $code = $response->json('error.code');
        $temporary = $response->serverError()
            || $response->status() === 429
            || in_array($code, self::TEMPORARY_ERRORS, true);

        // Meta's message describes the problem and contains neither the token nor the code.
        return new MessageFailed(
            (string) $response->json('error.message', "HTTP {$response->status()}"),
            permanent: ! $temporary,
            errorCode: $code === null ? null : (string) $code,
        );
    }
}
