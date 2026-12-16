<?php

namespace App\Services;

use App\Enums\CheckinMethod;
use App\Enums\MessageStatus;
use App\Enums\OtpPurpose;
use App\Enums\PaymentStatus;
use App\Models\EmailLog;
use App\Models\OtpCode;
use App\Models\Reservation;
use App\Models\WhatsappMessage;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

/** Everything that happened to one booking, newest first. */
class Timeline
{
    /** @return Collection<int, array{at: CarbonInterface, text: string, detail: ?string, bad: bool}> */
    public function for(Reservation $reservation): Collection
    {
        $reservation->loadMissing('payments', 'ticket.checkins.gatekeeper', 'ticket.checkins.approver');
        $ticket = $reservation->ticket;
        $items = collect();
        $add = fn (?CarbonInterface $at, string $text, ?string $detail = null, bool $bad = false) => $at && $items->push(compact('at', 'text', 'detail', 'bad'));

        $add($reservation->created_at, $reservation->source->value === 'manual' ? 'Booking made by staff' : 'Booking started');

        // Codes belong to the guest, so those from before this booking are left out.
        $codes = OtpCode::with('whatsappMessage')->where('guest_id', $reservation->guest_id)->where('created_at', '>=', $reservation->created_at)->get();

        foreach ($codes as $code) {
            $for = match ($code->purpose) {
                OtpPurpose::Reservation => 'booking',
                OtpPurpose::MyTicket => 'finding their ticket',
                OtpPurpose::GateCheckin => 'the gate',
            };
            $add($code->created_at, "Code sent for {$for}", "By {$code->channel->value}".$this->delivery($code->whatsappMessage), $code->whatsappMessage?->status === MessageStatus::Failed);
            $add($code->consumed_at, "Code entered for {$for}");
        }

        foreach ($reservation->payments as $payment) {
            $amount = Money::format($payment->amount).' by '.$payment->method->value;
            $add($payment->created_at, 'Payment started', $amount.($payment->gateway_ref ? ", {$payment->gateway_ref}" : ''));
            $add($payment->paid_at, 'Payment received', $amount);

            if ($payment->status === PaymentStatus::Failed) {
                $add($payment->updated_at, $payment->wasDeclined() ? 'Payment declined' : 'Payment abandoned', $amount, $payment->wasDeclined());
            } elseif ($payment->status === PaymentStatus::Refunded) {
                $add($payment->updated_at, 'Payment refunded', $amount);
            }
        }

        $related = fn ($query) => $query->whereMorphedTo('related', $reservation)->when($ticket, fn ($query) => $query->orWhereMorphedTo('related', $ticket));

        foreach (WhatsappMessage::where($related)->get() as $message) {
            $add($message->created_at, $message->purpose === 'ticket' ? 'Ticket sent on WhatsApp' : 'Reminder sent on WhatsApp', ltrim($this->delivery($message), ', '), $message->status === MessageStatus::Failed);
        }

        foreach (EmailLog::where($related)->get() as $email) {
            $name = ['TicketMail' => 'Ticket', 'ReminderMail' => 'Reminder', 'PaymentFailedMail' => 'Payment failed notice', 'BookingCancelledMail' => 'Cancellation'][$email->mailable] ?? 'Message';
            $failed = $email->status === MessageStatus::Failed;
            $add($email->created_at, $name.($failed ? ' could not be emailed' : ' emailed'), $failed ? $email->error : $email->recipient, $failed);
        }

        foreach ($ticket?->checkins ?? [] as $checkin) {
            $override = $checkin->method === CheckinMethod::Override;
            $add($checkin->created_at, "{$checkin->people_count} ".Str::plural('person', $checkin->people_count).' let in'.($override ? ' without a code' : ''), collect([
                "By {$checkin->gatekeeper->name}", $checkin->gate_name,
                $override ? "allowed by {$checkin->approver?->name}: {$checkin->override_reason}" : null,
            ])->filter()->implode(', '), $override);
        }

        // What staff did. Changes made by guests and the system are covered above.
        $actions = Activity::with('causer')->whereNotNull('causer_id')->where(fn ($query) => $query
            ->where(fn ($query) => $query->where('subject_type', $reservation->getMorphClass())->where('subject_id', $reservation->id))
            ->orWhere(fn ($query) => $query->where('subject_type', $reservation->guest->getMorphClass())->where('subject_id', $reservation->guest_id)->where('created_at', '>=', $reservation->created_at)))
            ->get();

        foreach ($actions as $action) {
            $fields = collect($action->properties['attributes'] ?? [])->keys()->map(fn ($key) => Str::of($key)->replace('_', ' '))->implode(', ');
            $status = $action->properties['attributes']['status'] ?? null;
            $text = match (true) {
                $action->description === 'created' => null,
                $action->description === 'updated' && is_string($status) => 'Status set to '.str_replace('_', ' ', $status),
                $action->description === 'updated' => 'Changed '.($fields ?: 'the booking'),
                default => $action->description,
            };
            $text && $add($action->created_at, $text, 'By '.($action->causer?->name ?? 'a removed account'));
        }

        return $items->sortByDesc('at')->values();
    }

    private function delivery(?WhatsappMessage $message): string
    {
        return match (true) {
            $message === null => '',
            $message->status === MessageStatus::Failed => ', failed: '.($message->error_message ?? 'no reason given').($message->error_code ? " ({$message->error_code})" : ''),
            default => ', '.$message->status->value.($message->read_at ?? $message->delivered_at ? ' at '.($message->read_at ?? $message->delivered_at)->format('g:i A') : ''),
        };
    }
}
