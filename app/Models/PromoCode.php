<?php

namespace App\Models;

use App\Enums\DiscountType;
use App\Models\Concerns\BelongsToParty;
use App\Models\Concerns\RecordsChanges;
use Database\Factories\PromoCodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'type', 'value', 'usage_limit', 'expires_at', 'is_active'])]
class PromoCode extends Model
{
    /** @use HasFactory<PromoCodeFactory> */
    use BelongsToParty, HasFactory, RecordsChanges;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => DiscountType::class,
            'value' => 'integer',
            'usage_limit' => 'integer',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<Reservation, $this> */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /** Uses are counted from live bookings, so a cancelled or expired one frees its use. */
    public function isUsable(?Reservation $for = null): bool
    {
        return $this->is_active
            && ($this->expires_at === null || $this->expires_at->isFuture())
            && ($this->usage_limit === null || $this->reservations()->whereKeyNot($for?->id ?? 0)->takingSeats()->count() < $this->usage_limit);
    }

    /** Discount in cents, never more than the subtotal. */
    public function discountOn(int $subtotal): int
    {
        $discount = $this->type === DiscountType::Percent
            ? intdiv($subtotal * $this->value, 100)
            : $this->value;

        return min($discount, $subtotal);
    }

    protected function recordedAttributes(): array
    {
        return $this->getFillable();
    }
}
