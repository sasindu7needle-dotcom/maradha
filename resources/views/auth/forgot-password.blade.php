<x-layouts.auth title="Reset password" intro="Enter your staff email and we'll send you a link to choose a new password.">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <x-field name="email" label="Email" type="email" required autofocus autocomplete="username" />
        <button class="btn btn-gold w-full">Send reset link</button>
        <a href="{{ route('login') }}" class="block py-3 text-center text-sm text-gold-300 underline underline-offset-4">Back to sign in</a>
    </form>
</x-layouts.auth>
