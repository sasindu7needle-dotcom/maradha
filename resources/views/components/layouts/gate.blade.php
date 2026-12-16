{{-- Used one-handed, on a phone, in the dark: near-black, large type, large targets. --}}
@props(['title' => 'Gate check-in', 'tone' => null])
<x-layouts.document :$title script="gate" :class="'flex flex-col text-lg '.match ($tone) {
    'allow' => 'bg-allow text-midnight-950',
    'deny' => 'bg-deny text-white',
    default => 'bg-midnight-950 text-white',
}">
    <header class="border-b border-white/15 bg-midnight-900 text-white">
        <div class="mx-auto flex max-w-xl items-center justify-between gap-4 px-5 py-3">
            <div class="min-w-0">
                <p class="truncate font-semibold">{{ auth()->user()->gate_name ?? 'No gate assigned' }}</p>
                <a href="{{ route('profile.edit') }}" class="block truncate text-sm text-white/75">{{ auth()->user()->name }}</a>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                @if (auth()->user()->isAdmin())
                    <a href="{{ $event->route('admin.dashboard') }}" class="btn btn-outline px-4">Admin</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-outline px-4">Sign out</button>
                </form>
            </div>
        </div>
    </header>
    <main class="mx-auto flex w-full max-w-xl flex-1 flex-col px-5 py-6">{{ $slot }}</main>
</x-layouts.document>
