<x-layouts.auth title="Choose a new password" intro="Use at least 10 characters, with letters and numbers.">
    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-field name="email" label="Email" type="email" :value="$request->email" required autocomplete="username" />
        <x-field name="password" label="New password" type="password" required autofocus autocomplete="new-password" />
        <x-field name="password_confirmation" label="Repeat new password" type="password" required autocomplete="new-password" />
        <button class="btn btn-gold w-full">Save password</button>
    </form>
</x-layouts.auth>
