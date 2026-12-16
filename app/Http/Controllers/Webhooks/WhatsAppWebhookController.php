<?php

namespace App\Http\Controllers\Webhooks;

use App\Enums\MessageStatus;
use App\Http\Controllers\Controller;
use App\Models\WhatsappMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Receives delivery updates from Meta. */
class WhatsAppWebhookController extends Controller
{
    /** Meta calls this once when the webhook is set up. (PHP turns "hub.mode" into "hub_mode".) */
    public function verify(Request $request): Response
    {
        $expected = (string) config('messaging.whatsapp.verify_token');

        abort_unless(
            $expected !== ''
                && $request->query('hub_mode') === 'subscribe'
                && hash_equals($expected, (string) $request->query('hub_verify_token')),
            403,
        );

        return response((string) $request->query('hub_challenge'))->header('Content-Type', 'text/plain');
    }

    public function receive(Request $request): Response
    {
        abort_unless($this->signatureIsValid($request), 403);

        foreach ($request->input('entry', []) as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                foreach ($change['value']['statuses'] ?? [] as $status) {
                    $this->apply($status);
                }
            }
        }

        // Always 200 once the signature is good, or Meta keeps sending it again.
        return response()->noContent(200);
    }

    private function signatureIsValid(Request $request): bool
    {
        $secret = (string) config('messaging.whatsapp.app_secret');

        return $secret !== '' && hash_equals(
            'sha256='.hash_hmac('sha256', $request->getContent(), $secret),
            (string) $request->header('X-Hub-Signature-256'),
        );
    }

    /**
     * Updates can arrive twice or out of order, so each time is recorded once and
     * the status only ever moves forward.
     *
     * @param  array<string, mixed>  $update
     */
    private function apply(array $update): void
    {
        $status = MessageStatus::tryFrom($update['status'] ?? '');

        if (! $status || $status === MessageStatus::Queued || ! isset($update['id'])) {
            return;
        }

        DB::transaction(function () use ($update, $status) {
            $message = WhatsappMessage::where('wamid', $update['id'])->lockForUpdate()->first();

            if (! $message) {
                return; // sent by something else on the same WhatsApp number
            }

            $message->{"{$status->value}_at"} ??= Carbon::createFromTimestamp($update['timestamp'] ?? time(), config('app.timezone'));

            if ($status->rank() > $message->status->rank()) {
                $message->status = $status;
            }

            if ($status === MessageStatus::Failed) {
                $message->error_code = (string) ($update['errors'][0]['code'] ?? '') ?: null;
                $message->error_message = $update['errors'][0]['title'] ?? null;
            }

            $message->save();
        });
    }
}
