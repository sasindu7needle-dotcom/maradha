<?php

namespace App\Services;

use App\Enums\CheckinMethod;
use App\Enums\EntryBlock;
use App\Enums\OtpPurpose;
use App\Enums\Party;
use App\Enums\ReservationStatus;
use App\Enums\StaffRole;
use App\Enums\TicketStatus;
use App\Models\Checkin;
use App\Models\Reservation;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Decides who comes in, and records it. */
class CheckinService
{
    private const PIN_ATTEMPTS = 5;

    private const PIN_LOCK_MINUTES = 15;

    public function __construct(private EventDetails $event, private OtpService $otps) {}

    /** Null when the ticket may be used. */
    public function block(Ticket $ticket): ?EntryBlock
    {
        $status = $ticket->reservation->status;

        return match (true) {
            $ticket->status === TicketStatus::Cancelled,
            in_array($status, [ReservationStatus::Cancelled, ReservationStatus::Refunded], true) => EntryBlock::Cancelled,
            $status !== ReservationStatus::Paid => EntryBlock::Unpaid,
            $ticket->remainingEntries() < 1 => EntryBlock::Full,
            default => $this->wrongTime($ticket->reservation->event),
        };
    }

    /**
     * Lets people in with the code the guest read out.
     *
     * @throws ValidationException
     */
    public function admitWithCode(Ticket $ticket, User $staff, int $people, string $code, Request $request): Checkin
    {
        // Checked before the code is used up, so a wrong number of people doesn't cost a new code.
        $this->ensureMayEnter($ticket, $people);
        $this->otps->verify($ticket->reservation->guest, OtpPurpose::GateCheckin, $code);

        return $this->admit($ticket, $staff, $people, $request, ['method' => CheckinMethod::Otp]);
    }

    /**
     * Lets people in without a code: lost phone, no signal. Needs an admin and a
     * reason, and still only works for a paid ticket with entries left.
     *
     * @throws ValidationException
     */
    public function admitWithOverride(Ticket $ticket, User $staff, int $people, string $reason, ?string $pin, Request $request): Checkin
    {
        $this->ensureMayEnter($ticket, $people);
        $approver = $staff->isAdmin() ? $staff : $this->adminWithPin($staff, (string) $pin);

        return $this->admit($ticket, $staff, $people, $request, [
            'method' => CheckinMethod::Override,
            'override_reason' => $reason,
            'approved_by' => $approver->id,
        ]);
    }

    /** @param array<string, mixed> $details */
    private function admit(Ticket $ticket, User $staff, int $people, Request $request, array $details): Checkin
    {
        return DB::transaction(function () use ($ticket, $staff, $people, $request, $details) {
            // Two gates can scan the same ticket at once: the second one waits here and
            // then sees what the first one did. Reservation first, like everywhere else.
            $reservation = Reservation::lockForUpdate()->findOrFail($ticket->reservation_id);
            $ticket = Ticket::lockForUpdate()->findOrFail($ticket->id)->setRelation('reservation', $reservation);

            $this->ensureMayEnter($ticket, $people);
            $ticket->increment('checked_in_count', $people);

            return $ticket->checkins()->create([
                ...$details,
                'user_id' => $staff->id,
                'gate_name' => $staff->gate_name,
                'people_count' => $people,
                'ip' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            ]);
        });
    }

    private function ensureMayEnter(Ticket $ticket, int $people): void
    {
        if ($block = $this->block($ticket)) {
            throw ValidationException::withMessages(['blocked' => $block->title()]);
        }

        $left = $ticket->remainingEntries();

        if ($people < 1 || $people > $left) {
            throw ValidationException::withMessages(['people' => "This ticket has {$left} ".Str::plural('entry', $left).' left.']);
        }
    }

    private function wrongTime(Party $party): ?EntryBlock
    {
        // Lets staff practise before the day. Never on the live site.
        if (config('event.gate_any_day') && ! app()->isProduction()) {
            return null;
        }

        $event = $this->event->for($party);

        return match (true) {
            // Without a date the day can't be checked, but the other party's night is surely wrong.
            $event->day() === null => $this->event->atGate() === $party ? null : EntryBlock::TooEarly,
            now()->lessThan($event->day()) => EntryBlock::TooEarly,
            now()->greaterThan($event->ticketsValidUntil()) => EntryBlock::Over,
            default => null,
        };
    }

    private function adminWithPin(User $staff, string $pin): User
    {
        $key = "gate-pin:{$staff->id}";

        if (RateLimiter::tooManyAttempts($key, self::PIN_ATTEMPTS)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));

            throw ValidationException::withMessages([
                'pin' => "Too many wrong PINs. Try again in {$minutes} ".Str::plural('minute', $minutes).', or ask an admin to sign in.',
            ]);
        }

        // Counted before checking, so simultaneous guesses can't slip through.
        RateLimiter::hit($key, self::PIN_LOCK_MINUTES * 60);

        $admin = User::where('is_active', true)
            ->whereNotNull('override_pin')
            ->whereHas('roles', fn ($query) => $query->whereIn('name', [StaffRole::SuperAdmin->value, StaffRole::Admin->value]))
            ->get()
            ->first(fn (User $user) => Hash::check($pin, $user->override_pin));

        if (! $admin) {
            throw ValidationException::withMessages(['pin' => 'That PIN is not right.']);
        }

        RateLimiter::clear($key);

        return $admin;
    }
}
