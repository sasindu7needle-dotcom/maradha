<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        // Only active staff are sent a link.
        Password::sendResetLink([...$request->only('email'), 'is_active' => true]);

        // Same answer either way, so the form can't be used to find staff emails.
        return back()->with('status', 'If that email belongs to a staff account, a reset link is on its way.');
    }
}
