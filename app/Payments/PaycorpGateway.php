<?php

namespace App\Payments;

use App\Contracts\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Paycorp (Sampath Bank's card gateway), through its REST "proxy" API.
 *
 * Every request is a JSON POST to one endpoint, with the AUTHTOKEN header and an HMAC
 * header: hex HMAC-SHA256 of the exact body, keyed with the HMAC secret.
 *
 *   1. createPayment(): PAYMENT_INIT gives a reqid and the hosted card page.
 *   2. The guest pays there, and Paycorp sends their browser back to our callback
 *      with ?reqid=...&clientRef=... added. That redirect carries no signature.
 *   3. handleCallback(): PAYMENT_COMPLETE asks Paycorp for the result of that reqid.
 *      Paycorp's own answer is the proof, so a forged redirect gets nothing.
 *
 * Amounts are in cents, like ours.
 */
class PaycorpGateway implements PaymentGateway
{
    public const APPROVED = '00';

    public function createPayment(Payment $payment): string
    {
        $data = $this->send('PAYMENT_INIT', [
            'clientId' => $this->clientId(),
            'transactionType' => 'PURCHASE',
            'transactionAmount' => ['paymentAmount' => $payment->amount, 'currency' => $payment->currency],
            // Paycorp adds ?reqid=...&clientRef=... Our ref is in the path, so the callback
            // can lock the right payment before asking Paycorp.
            'redirect' => ['returnUrl' => route('payments.callback', ['gateway' => 'paycorp', 'order' => $payment->gateway_ref]), 'returnMethod' => 'GET'],
            'clientRef' => $payment->gateway_ref,
            'comment' => Str::limit($payment->reservation->public_id.' '.$payment->reservation->guest->name, 90, ''),
            'tokenize' => false,
            // Paycorp reverses a payment if PAYMENT_COMPLETE never reaches it.
            'useReliability' => true,
        ]);

        return $data['paymentPageUrl'] ?? throw new RuntimeException('Paycorp sent no paymentPageUrl.');
    }

    public function handleCallback(Request $request): PaymentResult
    {
        $ref = (string) ($request->route('order') ?? $request->query('clientRef'));
        $reqid = (string) $request->query('reqid');
        abort_if($ref === '' || $reqid === '' || strlen($reqid) > 100, 403);

        $payment = Payment::where('gateway', 'paycorp')->where('gateway_ref', $ref)->first();
        abort_if($payment === null, 403);

        // A refresh or a double redirect must not ask Paycorp twice at the same moment.
        return Cache::lock("paycorp:{$ref}", 60)->block(30, function () use ($payment, $reqid) {
            $payment->refresh();

            // Already decided, for example by an earlier visit to this address. A payment
            // dropped because the guest changed the booking (failed, without a gateway answer)
            // is still asked about: money may have been taken, and must be confirmed or refunded.
            if ($payment->status !== PaymentStatus::Pending && ! ($payment->status === PaymentStatus::Failed && $payment->payload === null)) {
                return new PaymentResult($payment->gateway_ref, $payment->status, $payment->payload ?? []);
            }

            return $this->complete($payment, $reqid);
        });
    }

    /**
     * Paycorp has no lookup for a payment, and our flow never needs one: a guest who
     * closes the card page before coming back is reversed by Paycorp (useReliability).
     */
    public function verify(Payment $payment): PaymentResult
    {
        return new PaymentResult($payment->gateway_ref, $payment->status, $payment->payload ?? []);
    }

    public function refund(Payment $payment): void
    {
        $original = $payment->payload['txnReference'] ?? throw new RuntimeException("Payment {$payment->id} has no Paycorp txnReference to refund.");

        $data = $this->send('PAYMENT_REAL_TIME', [
            'clientId' => $this->clientId(),
            'transactionType' => 'REFUND',
            'originalTxnReference' => (string) $original,
            'transactionAmount' => ['totalAmount' => 0, 'paymentAmount' => $payment->amount, 'serviceFeeAmount' => 0, 'currency' => $payment->currency],
            'clientRef' => $payment->gateway_ref,
            'comment' => 'Refund',
        ]);

        if (($data['responseCode'] ?? null) !== self::APPROVED) {
            throw new RuntimeException('Paycorp refused the refund: '.($data['responseCode'] ?? '?').' '.($data['responseText'] ?? ''));
        }
    }

    private function complete(Payment $payment, string $reqid): PaymentResult
    {
        try {
            $data = $this->send('PAYMENT_COMPLETE', ['clientId' => $this->clientId(), 'reqid' => $reqid]);
        } catch (PaycorpException $e) {
            // Paycorp answered, and said no: a cancelled page, an expired or unknown reqid.
            return new PaymentResult($payment->gateway_ref, PaymentStatus::Failed, ['reqid' => $reqid, 'error' => $e->shortCode, 'responseText' => $e->getMessage()]);
        } catch (ConnectionException|RuntimeException $e) {
            // We don't know what happened, so nothing changes. Paycorp reverses an
            // uncompleted payment, and the guest can try again.
            report($e);

            return new PaymentResult($payment->gateway_ref, PaymentStatus::Pending);
        }

        // Someone else's reqid can't pay for this booking.
        abort_if(isset($data['clientRef']) && (string) $data['clientRef'] !== $payment->gateway_ref, 403);

        $amount = $data['transactionAmount'] ?? [];
        $payload = array_filter([
            'reqid' => $reqid,
            'responseCode' => $data['responseCode'] ?? null,
            'responseText' => $data['responseText'] ?? null,
            'txnReference' => $data['txnReference'] ?? null,
            'authCode' => $data['authCode'] ?? null,
            'settlementDate' => $data['settlementDate'] ?? null,
            'amount' => $amount['paymentAmount'] ?? null,
            'currency' => $amount['currency'] ?? null,
            // Brand and last four digits only: never the card number or holder.
            'card_type' => $data['creditCard']['type'] ?? null,
            'card_last4' => isset($data['creditCard']['number']) ? substr((string) $data['creditCard']['number'], -4) : null,
        ], fn ($value) => $value !== null && $value !== '');

        if (($data['responseCode'] ?? null) !== self::APPROVED) {
            return new PaymentResult($payment->gateway_ref, PaymentStatus::Failed, $payload);
        }

        // We set the amount ourselves, so a difference means something is badly wrong.
        // Recorded as paid, so PaymentService refunds it instead of handing out tickets.
        if (isset($amount['paymentAmount']) && (int) round((float) $amount['paymentAmount']) !== $payment->amount) {
            report(new RuntimeException("Paycorp charged {$amount['paymentAmount']} for payment {$payment->id} of {$payment->amount}."));
            $payment->forceFill(['amount' => (int) round((float) $amount['paymentAmount'])])->save();
        }

        return new PaymentResult($payment->gateway_ref, PaymentStatus::Paid, $payload);
    }

    /**
     * @param  array<string, mixed>  $requestData
     * @return array<string, mixed> the response's responseData
     *
     * @throws PaycorpException when Paycorp answers with an error
     */
    private function send(string $operation, array $requestData): array
    {
        $config = config('payment.paycorp');

        if (blank($config['endpoint']) || blank($config['auth_token']) || blank($config['hmac_secret']) || blank($config['client_id'])) {
            throw new RuntimeException('Fill in PAYCORP_ENDPOINT, PAYCORP_AUTH_TOKEN, PAYCORP_HMAC_SECRET and PAYCORP_CLIENT_ID.');
        }

        // Signed and sent as this exact string: encoding it again could change it.
        $body = json_encode([
            'version' => $config['version'],
            'msgId' => Str::upper((string) Str::uuid()),
            'operation' => $operation,
            'requestDate' => now()->format('Y-m-d H:i:s'),
            'validateOnly' => false,
            'requestData' => $requestData,
        ], JSON_THROW_ON_ERROR);

        try {
            $response = Http::withHeaders([
                'AUTHTOKEN' => $config['auth_token'],
                'HMAC' => hash_hmac('sha256', $body, $config['hmac_secret']),
            ])->withBody($body, 'application/json')->acceptJson()->connectTimeout(10)->timeout(45)->post($config['endpoint']);
        } catch (ConnectionException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new RuntimeException("Paycorp {$operation} failed: ".$e->getMessage(), previous: $e);
        }

        $json = $response->json();

        if (is_array($json) && ! empty($json['error'])) {
            throw new PaycorpException((string) ($json['error']['text'] ?? 'Error'), (string) ($json['error']['code'] ?? ''));
        }

        if (! $response->successful() || ! is_array($json['responseData'] ?? null)) {
            throw new RuntimeException("Paycorp {$operation} gave HTTP {$response->status()}: ".Str::limit($response->body(), 300));
        }

        return $json['responseData'];
    }

    private function clientId(): int|string
    {
        $id = trim((string) config('payment.paycorp.client_id'));

        return ctype_digit($id) ? (int) $id : $id;
    }
}
