@php($messages = ['profile-updated' => 'Profile saved.', 'password-updated' => 'Password changed.', 'pin-updated' => 'Gate PIN saved.'])
<x-layouts.document title="Your profile" script="admin" class="bg-ivory-50 px-5 py-8 text-midnight-900">
    <main class="mx-auto max-w-lg">
        <a href="{{ $user->homePath() }}" class="inline-block py-2 text-sm text-gold-700 underline underline-offset-4">Back to {{ $user->isAdmin() ? 'admin' : 'gate' }}</a>
        <h1 class="mt-4 font-display text-4xl font-semibold">Your profile</h1>
        <x-status :message="$messages[session('status')] ?? null" class="mt-6" />

        <form method="POST" action="{{ route('profile.update') }}" class="mt-8 space-y-5">
            @csrf
            @method('PATCH')
            <x-field name="name" label="Name" :value="$user->name" required autocomplete="name" />
            <x-field name="email" label="Email" type="email" :value="$user->email" required autocomplete="username" />
            <button class="btn btn-gold">Save profile</button>
        </form>

        <form method="POST" action="{{ route('password.update') }}" class="mt-12 space-y-5 border-t border-ivory-200 pt-8">
            @csrf
            @method('PUT')
            <h2 class="font-display text-2xl font-semibold">Change password</h2>
            <x-field name="current_password" label="Current password" type="password" bag="updatePassword" required autocomplete="current-password" />
            <x-field name="password" label="New password" type="password" bag="updatePassword" required autocomplete="new-password" />
            <x-field name="password_confirmation" label="Repeat new password" type="password" bag="updatePassword" required autocomplete="new-password" />
            <button class="btn btn-gold">Change password</button>
        </form>

        @if ($user->isAdmin())
            <form method="POST" action="{{ route('pin.update') }}" class="mt-12 space-y-5 border-t border-ivory-200 pt-8">
                @csrf
                @method('PUT')
                <div>
                    <h2 class="font-display text-2xl font-semibold">Gate PIN</h2>
                    <p class="mt-1 text-sm text-midnight-600">Enter it on a gatekeeper's phone to let a guest in without a code. {{ $user->override_pin ? 'You have a PIN. Saving a new one replaces it.' : "You don't have a PIN yet." }}</p>
                </div>
                <x-field name="pin" label="New 6-digit PIN" type="password" bag="updatePin" inputmode="numeric" maxlength="6" required autocomplete="off" />
                <x-field name="pin_password" label="Your password" type="password" bag="updatePin" required autocomplete="current-password" />
                <button class="btn btn-gold">Save PIN</button>
            </form>
        @endif
    </main>
</x-layouts.document>
