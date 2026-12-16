<x-layouts.auth title="Staff sign in" intro="For event admins and gatekeepers. Guests don't need an account.">
    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <x-field name="email" label="Email" type="email" required autofocus autocomplete="username" />
        <x-field name="password" label="Password" type="password" required autocomplete="current-password" />
        <div class="flex items-center justify-between text-sm">
            <label class="flex min-h-11 items-center gap-2.5">
                <input type="checkbox" name="remember" class="size-5 rounded-sm text-gold-700 focus:ring-gold-400">
                Keep me signed in
            </label>
            <a href="{{ route('password.request') }}" class="py-3 text-gold-300 underline underline-offset-4">Forgot password?</a>
        </div>
        <button class="btn btn-gold w-full">Sign in</button>
    </form>
</x-layouts.auth>
