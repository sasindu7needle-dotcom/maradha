@php
    use App\Enums\PaymentStatus;
    use App\Enums\ReservationStatus;
    $valid = $ticket?->status === App\Enums\TicketStatus::Valid;
    $ended = in_array($reservation->status, [ReservationStatus::Cancelled, ReservationStatus::Refunded], true);
    $canRefund = $reservation->status !== ReservationStatus::Refunded && $reservation->payments->where('status', PaymentStatus::Paid)->where('amount', '>', 0)->isNotEmpty();
@endphp
<x-layouts.admin :title="$guest->name ?? 'Unfinished booking'">
    <x-slot:actions>
        @if ($valid)
            <div class="flex flex-wrap gap-2">
                <a href="{{ $event->route('admin.reservations.pdf', $reservation) }}" class="btn btn-outline">Download PDF</a>
                @foreach (['whatsapp' => 'Send on WhatsApp', 'email' => 'Send by email'] as $by => $label)
                    @if ($by === 'email' ? $guest->email : $guest->phone_e164 && ! $whatsAppOff)
                        <form method="POST" action="{{ $event->route('admin.reservations.resend', $reservation) }}">@csrf<input type="hidden" name="by" value="{{ $by }}"><button class="btn btn-outline">{{ $label }}</button></form>
                    @endif
                @endforeach
            </div>
        @endif
    </x-slot:actions>

    @error('booking')<p role="alert" class="mb-6 rounded-sm bg-berry-600 px-4 py-3 text-ivory-50">{{ $message }}</p>@enderror

    <div class="grid gap-8 xl:grid-cols-[3fr_2fr]">
        <div class="min-w-0 space-y-8">
            <dl class="grid grid-cols-2 gap-5 rounded-sm bg-white p-5 sm:grid-cols-3">
                <div><dt class="text-sm text-midnight-600">Status</dt><dd class="mt-1"><x-admin.badge :status="$reservation->status" /></dd></div>
                @foreach (array_filter([
                    'Reference' => $ticket?->reference,
                    'Ticket' => $reservation->ticketType ? $reservation->quantity.' × '.$reservation->ticketType->name : null,
                    'Total' => $reservation->ticketType ? App\Support\Money::format($reservation->total) : null,
                    'Discount' => $reservation->discount ? App\Support\Money::format($reservation->discount).($reservation->promoCode ? " ({$reservation->promoCode->code})" : '') : null,
                    'Inside' => $ticket ? "{$ticket->checked_in_count} of {$ticket->admits}" : null,
                    'Made by' => $reservation->creator?->name,
                    'NIC or passport' => $guest->nic,
                    'On hold until' => $reservation->hasLiveHold() ? $reservation->hold_expires_at->format('g:i A') : null,
                ]) as $label => $value)
                    <div><dt class="text-sm text-midnight-600">{{ $label }}</dt><dd class="mt-1 font-semibold break-words">{{ $value }}</dd></div>
                @endforeach
            </dl>

            <form method="POST" action="{{ $event->route('admin.reservations.update', $reservation) }}" class="space-y-5 rounded-sm bg-white p-5">
                @csrf
                @method('PATCH')
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="font-semibold">Guest</h2>
                    <a href="{{ $event->route('admin.guests.show', $guest) }}" class="text-sm underline underline-offset-4">All their bookings</a>
                </div>
                @include('admin.reservations.guest-fields')
                <button class="btn btn-gold">Save details</button>
            </form>

            @if ($canRefund || ! $ended)
                <section class="rounded-sm border border-berry-600/40 bg-white p-5">
                    <h2 class="font-semibold">Cancel or refund</h2>
                    <p class="mt-1 text-sm text-midnight-600">Either one stops the ticket working and frees the seats. Neither sends any money: pay the guest back first, then mark it as refunded here.</p>
                    @if ($ticket?->checked_in_count)<p class="mt-2 font-semibold text-berry-600">{{ $ticket->checked_in_count }} of this group {{ $ticket->checked_in_count === 1 ? 'is' : 'are' }} already inside.</p>@endif
                    <form method="POST" action="{{ $event->route('admin.reservations.cancel', $reservation) }}" onsubmit="return confirm('End this booking? This can\'t be undone.')" class="mt-3 space-y-4">
                        @csrf
                        @if ($guest->email)<x-admin.check name="notify" label="Email the guest about it" checked />@endif
                        <div class="flex flex-wrap gap-3">
                            @unless ($ended)<button name="refunded" value="0" class="btn btn-outline">Cancel booking</button>@endunless
                            @if ($canRefund)<button name="refunded" value="1" class="btn bg-berry-600 text-ivory-50 hover:bg-berry-700">Mark as refunded</button>@endif
                        </div>
                    </form>
                </section>
            @endif

            <section class="rounded-sm border border-berry-600/40 bg-white p-5">
                <h2 class="font-semibold">Delete for good</h2>
                <p class="mt-1 text-sm text-midnight-600">For test bookings. Removes the booking, its payments, ticket and check-ins, and the guest too if they have no other booking. A booking paid with real money must be marked as refunded first.</p>
                <div class="-mx-4 mt-3">
                    <x-admin.delete :action="$event->route('admin.reservations.destroy', $reservation)" question="Delete this booking for good? This can't be undone." label="Delete booking" />
                </div>
            </section>
        </div>

        <div class="min-w-0 space-y-8">
            <section>
                <h2 class="font-semibold">Notes</h2>
                <form method="POST" action="{{ $event->route('admin.reservations.note', $reservation) }}" class="mt-3 space-y-3">
                    @csrf
                    <x-admin.area name="body" label="Only staff see these" rows="2" required />
                    <button class="btn btn-outline">Add note</button>
                </form>
                @foreach ($reservation->notes->sortByDesc('id') as $note)
                    <div class="mt-4 border-t border-ivory-200 pt-3"><p class="whitespace-pre-line">{{ $note->body }}</p><p class="mt-1 text-sm text-midnight-600">{{ $note->user?->name }}, {{ $note->created_at->format('j M, g:i A') }}</p></div>
                @endforeach
            </section>

            <section>
                <h2 class="font-semibold">Timeline</h2>
                <ol class="mt-3 divide-y divide-ivory-200 rounded-sm bg-white px-5">
                    @foreach ($timeline as $item)
                        <li class="py-3">
                            <p @class(['font-medium', 'text-berry-600' => $item['bad']])>{{ $item['text'] }}</p>
                            @if ($item['detail'])<p class="text-sm break-words">{{ $item['detail'] }}</p>@endif
                            <p class="text-sm text-midnight-600">{{ $item['at']->format('j M, g:i:s A') }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>
</x-layouts.admin>
