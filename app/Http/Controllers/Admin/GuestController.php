<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Services\EventDetails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuestController extends Controller
{
    public function __construct(private EventDetails $event) {}

    public function index(Request $request): View
    {
        $text = trim((string) $request->query('q'));
        $like = '%'.addcslashes($text, '%_\\').'%';
        $digits = ltrim(preg_replace('/\D/', '', $text), '0');

        return view('admin.guests.index', [
            'guests' => Guest::forParty($this->event->party())
                ->when($text !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('name', 'like', $like)->orWhere('email', 'like', $like)
                    ->when(strlen($digits) >= 4, fn ($query) => $query->orWhere('phone_e164', 'like', "%{$digits}%"))))
                ->when($request->boolean('blocked'), fn ($query) => $query->where('is_blocked', true))
                ->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    /** Shared by both parties, so it lists every booking and says which party each is for. */
    public function show(Guest $guest): View
    {
        return view('admin.guests.show', [
            'guest' => $guest,
            'reservations' => $guest->reservations()->with('ticketType', 'ticket')->latest('id')->get(),
        ]);
    }

    /** A blocked guest can't make new bookings. Tickets they already have keep working. */
    public function block(Request $request, Guest $guest): RedirectResponse
    {
        $guest->forceFill(['is_blocked' => $request->boolean('blocked')])->save();

        return back()->with('status', $guest->is_blocked ? 'Guest blocked. They can no longer book online.' : 'Guest unblocked.');
    }
}
