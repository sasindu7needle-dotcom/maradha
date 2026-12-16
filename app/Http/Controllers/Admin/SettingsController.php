<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Exceptions\MessageFailed;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use App\Messaging\ChannelFactory;
use App\Messaging\WhatsAppCloudChannel;
use App\Services\EventDetails;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(ChannelFactory $channels, EventDetails $event): View
    {
        $whatsapp = config('messaging.whatsapp');

        return view('admin.settings', [
            'templates' => [
                'Code template' => $whatsapp['templates']['otp'],
                'Gate code template' => $whatsapp['templates']['gate_otp'],
                'Ticket template' => $event->party()->template('ticket'),
                'Reminder template' => $event->party()->template('reminder'),
            ],
            'configured' => filled($whatsapp['access_token']) && filled($whatsapp['phone_number_id']),
            'webhook' => filled($whatsapp['app_secret']) && filled($whatsapp['verify_token']),
            'channels' => $channels,
            'logOnly' => config('messaging.otp_channel') === OtpChannel::Log->value,
        ]);
    }

    public function update(SettingsRequest $request, EventDetails $event): RedirectResponse
    {
        DB::transaction(function () use ($request, $event) {
            foreach ($request->values() as $key => $value) {
                $event->save($key, $value);
            }
        });

        return back()->with('status', 'Settings saved.');
    }

    /** Checks the connection to Meta and, with a number, sends the code template to it. */
    public function test(Request $request, WhatsAppCloudChannel $whatsapp): RedirectResponse
    {
        $phone = filled($request->input('test_phone')) ? PhoneNumber::toE164((string) $request->input('test_phone'), config('booking.default_country')) : null;

        if (filled($request->input('test_phone')) && ! $phone) {
            throw ValidationException::withMessages(['test_phone' => "That isn't a mobile number."]);
        }

        try {
            $number = $whatsapp->connection();

            if ($phone) {
                $whatsapp->sendOtp($phone, '123456', OtpPurpose::Reservation);
            }
        } catch (MessageFailed $e) {
            throw ValidationException::withMessages(['test_phone' => 'WhatsApp said: '.$e->getMessage().($e->errorCode ? " ({$e->errorCode})" : '')]);
        }

        return back()->with('status', "Connected to WhatsApp as {$number['name']}, {$number['number']}.".($phone ? ' The test code 123456 was sent.' : ''));
    }
}
