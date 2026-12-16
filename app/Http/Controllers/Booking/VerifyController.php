<?php

namespace App\Http\Controllers\Booking;

use App\Enums\MessageStatus;
use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\CodeRequest;
use App\Messaging\ChannelFactory;
use App\Models\Reservation;
use App\Services\BookingService;
use App\Services\BookingSession;
use App\Services\OtpService;
use App\Support\PhoneNumber;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Step 2: the one-time code. */
class VerifyController extends Controller
{
    public function __construct(private BookingSession $session, private OtpService $otps, private ChannelFactory $channels) {}

    public function create(): View
    {
        $reservation = $this->reservation();
        $otp = $this->otps->latest($reservation->guest, OtpPurpose::Reservation);

        return view('booking.verify', [
            'phone' => PhoneNumber::display($reservation->guest->phone_e164),
            'otp' => $otp,
            'wait' => $this->otps->resendWait($otp),
            'failed' => $otp?->whatsappMessage?->status === MessageStatus::Failed,
            'emailOnly' => $this->channels->emailOnly(),
            'emailFallback' => $this->channels->emailFallback() && ! $this->channels->emailOnly(),
            'developmentCode' => $this->otps->developmentCode($otp),
        ]);
    }

    public function store(CodeRequest $request, BookingService $bookings): RedirectResponse
    {
        $reservation = $this->reservation();
        $otp = $this->otps->verify($reservation->guest, OtpPurpose::Reservation, $request->validated('code'));

        $bookings->markVerified($reservation, $otp);
        $request->session()->regenerate();

        return $this->toRoute('reserve.details');
    }

    public function resend(Request $request): RedirectResponse
    {
        $guest = $this->reservation()->guest;
        $email = $this->channels->emailOnly()
            ? $this->otps->latest($guest, OtpPurpose::Reservation)?->destination
            : null;

        $this->otps->send($guest, OtpPurpose::Reservation, $request->ip(), email: $email);

        return $this->toRoute('reserve.verify')
            ->with('status', 'We sent a new code '.($email ? 'by email' : 'on WhatsApp').'. Earlier codes no longer work.');
    }

    /** Sends the code by email instead, when WhatsApp doesn't reach the guest. */
    public function email(Request $request, BookingService $bookings): RedirectResponse
    {
        abort_unless($this->channels->emailFallback(), 404);

        $reservation = $this->reservation();
        $guest = $reservation->guest;
        $email = mb_strtolower($request->validate(['email' => ['required', 'email', 'max:255']])['email']);

        $bookings->ensureEmailMayVerify($guest, $email);

        $this->otps->send($guest, OtpPurpose::Reservation, $request->ip(), email: $email, field: 'email');

        return $this->toRoute('reserve.verify')->with('status', "We sent a code to {$email}.");
    }

    /** Polled by the page, so a guest isn't left waiting for a code that failed. */
    public function status(): JsonResponse
    {
        $otp = $this->otps->latest($this->reservation()->guest, OtpPurpose::Reservation);

        return response()->json(['status' => $otp?->whatsappMessage?->status]);
    }

    private function reservation(): Reservation
    {
        $reservation = $this->session->current();

        if (! $reservation || $reservation->verified_at) {
            throw new HttpResponseException($this->toRoute($this->session->route($reservation)));
        }

        return $reservation;
    }
}
