<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DiscountType;
use App\Http\Controllers\Controller;
use App\Models\PromoCode;
use App\Services\EventDetails;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Only reachable while BOOKING_PROMO_CODES is on. */
class PromoCodeController extends Controller
{
    public function __construct(private EventDetails $event) {}

    public function index(): View
    {
        return view('admin.promo-codes', [
            'codes' => PromoCode::forParty($this->event->party())->withCount(['reservations as uses' => fn ($query) => $query->takingSeats()])->latest('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['code' => mb_strtoupper(trim((string) $request->input('code')))]);
        $percent = $request->input('type') === DiscountType::Percent->value;
        $values = $request->validate([
            'code' => ['required', 'alpha_dash:ascii', 'max:40', Rule::unique('promo_codes')->where('event', $this->event->party()->value)],
            'type' => ['required', Rule::enum(DiscountType::class)],
            'value' => $percent ? ['required', 'integer', 'between:1,99'] : ['required', 'decimal:0,2', 'min:1', 'max:1000000'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        PromoCode::create([...$values, 'value' => $percent ? (int) $values['value'] : Money::fromRupees($values['value']), 'is_active' => true]);

        return back()->with('status', "Code {$values['code']} added.");
    }

    public function update(Request $request, PromoCode $promoCode): RedirectResponse
    {
        $promoCode->update(['is_active' => $request->boolean('is_active')]);

        return back()->with('status', $promoCode->is_active ? 'Code switched on.' : 'Code switched off.');
    }
}
