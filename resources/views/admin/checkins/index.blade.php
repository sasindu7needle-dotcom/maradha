<x-layouts.admin title="Check-ins">
    <x-slot:actions><x-admin.export table="checkins" /></x-slot:actions>
    <form method="GET" action="{{ $event->route('admin.reservations.index') }}" class="mb-8 flex max-w-xl items-end gap-3">
        <div class="flex-1"><x-field name="q" label="Find a ticket by reference, name or phone" type="search" /></div>
        <button class="btn btn-outline">Search</button>
    </form>
    <x-admin.tabs :current="$overrides ? 'overrides' : 'all'" :tabs="['all' => ['All check-ins', $event->route('admin.checkins.index')], 'overrides' => ['Without a code', $event->route('admin.checkins.index', ['show' => 'overrides'])]]" />
    {{-- Only the first page is live: later pages would shift while being read. --}}
    <div @if ($checkins->onFirstPage()) x-data="live(@js($event->route('admin.checkins.index', array_filter(['live' => 1, 'show' => $overrides ? 'overrides' : null]), false)))" @endif>
        @include('admin.checkins.live')
    </div>
</x-layouts.admin>
