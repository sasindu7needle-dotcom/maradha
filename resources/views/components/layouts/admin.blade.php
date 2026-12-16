@props(['title'])
@php
    use App\Enums\Party;

    $items = collect([
        'Dashboard' => 'admin.dashboard',
        'Reservations' => 'admin.reservations.index',
        'Check-ins' => 'admin.checkins.index',
        'Payments' => 'admin.payments.index',
        'Guests' => 'admin.guests.index',
        'Tickets and seats' => 'admin.ticket-types.index',
        'Promo codes' => 'admin.promo-codes.index',
        'Content' => 'admin.content.index',
        'Settings' => 'admin.settings.edit',
    ])->filter(fn (string $route) => Route::has($route))
        ->map(fn (string $route) => [$route, request()->routeIs($event->routeName(Str::beforeLast($route, '.index')).'*')]);
    $shared = collect(['Logs' => 'admin.logs.index', 'Staff' => 'admin.staff.index', 'Gate check-in' => 'gate.index'])
        ->reject(fn (string $route) => $route === 'admin.staff.index' && ! auth()->user()->hasRole('super_admin'))
        ->map(fn (string $route) => [$route, request()->routeIs($event->routeName(Str::beforeLast($route, '.index')).'*')]);
    // Changing party opens the same section, but never the same record: that belongs to one party.
    $section = $items->concat($shared)->firstWhere(1, true)[0] ?? 'admin.dashboard';
@endphp
<x-layouts.document :$title script="admin" class="bg-ivory-50 text-midnight-900">
    <div x-data="{ open: false }" @keydown.escape.window="open = false" class="lg:grid lg:min-h-dvh lg:grid-cols-[15rem_1fr]">
        <div class="flex h-16 items-center justify-between bg-midnight-900 px-5 text-ivory-100 lg:hidden">
            <x-brand />
            <button type="button" @click="open = true" :aria-expanded="open" aria-controls="sidebar" class="btn btn-outline min-h-11 px-4 py-2">Menu</button>
        </div>

        <div x-show="open" x-cloak x-transition.opacity @click="open = false" class="fixed inset-0 z-30 bg-midnight-950/60 lg:hidden"></div>

        {{-- `invisible` keeps the closed drawer out of the tab order on phones. --}}
        <aside
            id="sidebar"
            :class="{ 'max-lg:invisible max-lg:-translate-x-full': ! open }"
            class="fixed inset-y-0 left-0 z-40 flex w-60 flex-col bg-midnight-900 text-ivory-100 transition-all duration-200 max-lg:invisible max-lg:-translate-x-full lg:sticky lg:top-0 lg:h-dvh lg:w-auto"
        >
            <div class="px-5 py-6"><x-brand /></div>
            <nav aria-label="Event" class="mb-4 px-3">
                <ul class="grid grid-cols-2 gap-1 rounded-sm bg-midnight-950 p-1">
                    @foreach (Party::cases() as $party)
                        <li>
                            <a
                                href="{{ $event->for($party)->route($section) }}"
                                @if ($party === $event->party()) aria-current="true" @endif
                                @class([
                                    'grid min-h-11 place-items-center rounded-sm text-sm font-semibold transition-colors',
                                    'bg-gold-400 text-midnight-900' => $party === $event->party(),
                                    'text-ivory-100/80 hover:bg-midnight-800 hover:text-ivory-100' => $party !== $event->party(),
                                ])
                            >{{ $party->label() }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>
            <nav aria-label="Admin" class="flex-1 overflow-y-auto px-3">
                @foreach ([null => $items, 'Both events' => $shared] as $heading => $group)
                @if ($heading)<p class="mt-5 mb-1 px-3 text-xs text-ivory-100/70">{{ $heading }}</p>@endif
                <ul class="space-y-0.5">
                    @foreach ($group as $label => [$route, $active])
                        <li>
                            <a
                                href="{{ $event->route($route) }}"
                                @if ($active) aria-current="page" @endif
                                @class([
                                    'flex min-h-11 items-center rounded-sm px-3 text-sm transition-colors',
                                    'bg-midnight-700 font-semibold text-gold-300' => $active,
                                    'text-ivory-100/80 hover:bg-midnight-800 hover:text-ivory-100' => ! $active,
                                ])
                            >{{ $label }}</a>
                        </li>
                    @endforeach
                </ul>
                @endforeach
            </nav>
            <div class="border-t border-ivory-100/10 p-5 text-sm">
                <a href="{{ route('profile.edit') }}" class="block truncate font-semibold hover:text-gold-300">{{ auth()->user()->name }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="-mb-2 cursor-pointer py-2 text-ivory-100/70 hover:text-ivory-100">Sign out</button>
                </form>
            </div>
        </aside>

        <main class="min-w-0 px-5 py-8 lg:px-10 lg:py-10">
            <header class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold text-gold-700">{{ $event->name() }}</p>
                    <h1 class="font-display text-4xl font-semibold">{{ $title }}</h1>
                </div>
                {{ $actions ?? '' }}
            </header>
            <x-status :message="session('status')" class="mt-6" />
            <div class="mt-8">{{ $slot }}</div>
        </main>
    </div>
</x-layouts.document>
