<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** A staff member's own name, email and password. */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('staff.profile', ['user' => $request->user()]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return redirect()->route('profile.edit')->with('status', 'profile-updated');
    }

    /** The PIN an admin enters on a gatekeeper's phone to allow entry without a code. */
    public function updatePin(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $pin = $request->validateWithBag('updatePin', [
            'pin_password' => ['required', 'current_password'],
            'pin' => ['required', 'digits:6', 'not_regex:/^(\d)\1{5}$/', 'not_in:123456,654321'],
        ], [
            'pin_password.current_password' => 'That password is not right.',
            'pin.required' => 'Enter 6 digits.',
            'pin.digits' => 'Enter 6 digits.',
            'pin.*' => 'That PIN is too easy to guess.',
        ])['pin'];

        $request->user()->forceFill(['override_pin' => $pin])->save();

        return redirect()->route('profile.edit')->with('status', 'pin-updated');
    }
}
