<x-layouts.admin title="Dashboard">
    @if ($problems)
        <section role="alert" class="mb-8 max-w-2xl rounded-sm bg-berry-600 p-6 text-ivory-50">
            <h2 class="font-semibold">Needs attention on the server</h2>
            <ul class="mt-2 space-y-1">@foreach ($problems as $problem)<li>{{ $problem }}</li>@endforeach</ul>
        </section>
    @endif

    @if ($missing)
        <section class="mb-8 max-w-2xl border-l-4 border-berry-600 bg-white p-6">
            <h2 class="font-semibold">{{ count($missing) }} event {{ Str::plural('detail', count($missing)) }} still needed</h2>
            <p class="mt-1 text-sm text-midnight-600">Guests can't see these until they are confirmed: {{ Str::lower(implode(', ', $missing)) }}.</p>
            <a href="{{ $event->route('admin.settings.edit') }}" class="mt-2 inline-block py-2 text-sm underline underline-offset-4">Open settings</a>
        </section>
    @endif

    <div x-data="dashboard(@js($stats), @js($event->route('admin.stats', absolute: false)))">
        <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-sm bg-ivory-200 lg:grid-cols-3">
            @foreach ($stats['cards'] as $label => $card)
                <div class="bg-white p-5 max-lg:last:col-span-2">
                    <dt class="text-sm text-midnight-600">{{ $label }}</dt>
                    <dd class="mt-1 text-2xl font-semibold sm:text-3xl" x-text="cards[@js($label)].value">{{ $card['value'] }}</dd>
                    <dd class="mt-1 text-sm text-midnight-600" x-text="cards[@js($label)].note">{{ $card['note'] }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="mt-8 grid gap-8 xl:grid-cols-2">
            @foreach (['sales' => ['Money received per day', 'LKR, last 14 days', 'No payments in the last 14 days.'], 'types' => ['Revenue by ticket type', 'LKR, paid bookings', 'No ticket types yet.'], 'arrivals' => ['Arrivals', 'People let in per 15 minutes, latest night', 'Nobody has been let in yet.']] as $key => [$title, $unit, $none])
                <figure class="min-w-0 rounded-sm bg-white p-5">
                    <figcaption><h2 class="font-semibold">{{ $title }}</h2><p class="text-sm text-midnight-600">{{ $unit }}</p></figcaption>
                    <div x-show="! isEmpty(@js($key))" class="relative mt-4 h-64"><canvas data-chart="{{ $key }}" role="img" aria-label="{{ $title }}. The figures are in the table below."></canvas></div>
                    <p x-show="isEmpty(@js($key))" x-cloak class="py-12 text-midnight-600">{{ $none }}</p>
                    <details x-show="! isEmpty(@js($key))" class="mt-2 text-sm">
                        <summary class="cursor-pointer py-2 underline underline-offset-4">Show figures</summary>
                        <table class="w-full"><tbody>
                            <template x-for="(label, i) in charts.{{ $key }}.labels" :key="i">
                                <tr class="border-t border-ivory-200"><th scope="row" class="py-1.5 text-left font-normal" x-text="label"></th><td class="py-1.5 text-right tabular-nums" x-text="charts.{{ $key }}.values[i].toLocaleString('en-US')"></td></tr>
                            </template>
                        </tbody></table>
                    </details>
                </figure>
            @endforeach

            <section class="rounded-sm bg-white p-5">
                <h2 class="font-semibold">How far online bookings get</h2>
                <p class="text-sm text-midnight-600">Share of everyone who entered a number</p>
                <ol class="mt-5 space-y-4">
                    <template x-for="step in funnel" :key="step.label">
                        <li>
                            <p class="flex justify-between gap-4"><span x-text="step.label"></span><span class="tabular-nums"><strong x-text="step.count.toLocaleString('en-US')"></strong> <span class="text-midnight-600" x-text="`${step.share}%`"></span></span></p>
                            <div class="mt-1.5 h-3 bg-ivory-200"><div class="h-full rounded-r-sm bg-[#0b7d55]" :style="`width: ${step.share}%`"></div></div>
                        </li>
                    </template>
                </ol>
            </section>
        </div>
    </div>
</x-layouts.admin>
