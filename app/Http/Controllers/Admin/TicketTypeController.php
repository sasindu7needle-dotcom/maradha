<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SeatsRequest;
use App\Http\Requests\Admin\TicketTypeRequest;
use App\Models\Reservation;
use App\Models\TicketType;
use App\Services\EventDetails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TicketTypeController extends Controller
{
    public function __construct(private EventDetails $event) {}

    public function index(): View
    {
        return view('admin.ticket-types.index', [
            'types' => TicketType::forParty($this->event->party())->sorted()->withSum(['reservations as taken' => fn ($query) => $query->takingSeats()], 'quantity')->withCount('reservations')->get(),
        ]);
    }

    /** Every seat number of this party at once: the total, and how many of each ticket. */
    public function seats(SeatsRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $party = $this->event->party();
            // Locked like a booking, so nobody can take a seat while it is being removed.
            $types = TicketType::orderBy('id')->lockForUpdate()->get()->where('event', $party);
            $errors = [];

            foreach ($types as $type) {
                $quota = $request->validated("quota.{$type->id}");
                $taken = (int) $type->reservations()->takingSeats()->sum('quantity');

                if ($quota !== null && (int) $quota < $taken) {
                    $errors["quota.{$type->id}"] = "At least {$taken} seats are already sold or on hold.";
                } elseif ($quota !== null) {
                    $type->update(['quota' => (int) $quota]);
                }
            }

            $capacity = $request->validated('capacity');
            $taken = (int) Reservation::forParty($party)->takingSeats()->sum('quantity');

            if ($capacity !== null && (int) $capacity < $taken) {
                $errors['capacity'] = "At least {$taken} seats are already sold or on hold.";
            }

            if ($errors) {
                throw ValidationException::withMessages($errors); // undoes everything above
            }

            $this->event->save('capacity', (string) $capacity);
        });

        return back()->with('status', 'Seats saved.');
    }

    public function create(): View
    {
        return view('admin.ticket-types.form', ['type' => new TicketType(['is_active' => true, 'max_per_booking' => 10])]);
    }

    public function store(TicketTypeRequest $request): RedirectResponse
    {
        TicketType::create([...$request->values(), 'slug' => $request->slug()]);

        return $this->toRoute('admin.ticket-types.index')->with('status', 'Ticket type added.');
    }

    public function edit(TicketType $ticketType): View
    {
        return view('admin.ticket-types.form', ['type' => $ticketType]);
    }

    public function update(TicketTypeRequest $request, TicketType $ticketType): RedirectResponse
    {
        $ticketType->update($request->values());

        return $this->toRoute('admin.ticket-types.index')->with('status', 'Ticket type saved. A new price applies to new bookings only.');
    }

    public function move(Request $request, TicketType $ticketType): RedirectResponse
    {
        $ticketType->move($request->boolean('earlier'));

        return back();
    }

    public function destroy(TicketType $ticketType): RedirectResponse
    {
        if ($ticketType->reservations()->exists()) {
            return back()->withErrors(['type' => 'This ticket type has bookings, so it can only be switched off.']);
        }

        $ticketType->delete();

        return back()->with('status', 'Ticket type deleted.');
    }
}
