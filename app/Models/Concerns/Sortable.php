<?php

namespace App\Models\Concerns;

use App\Services\EventDetails;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** For content with `event`, `is_active` and `sort` columns. Needs BelongsToParty. */
trait Sortable
{
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort')->orderBy('id');
    }

    /** Everything in display order, hidden items included. For the admin panel. */
    #[Scope]
    protected function sorted(Builder $query): void
    {
        $query->orderBy('sort')->orderBy('id');
    }

    /** Moves this item one place earlier or later, and numbers the list afresh. */
    public function move(bool $earlier): void
    {
        DB::transaction(function () use ($earlier) {
            $ids = static::query()->forParty($this->event)->sorted()->lockForUpdate()->pluck('id')->all();
            $from = array_search($this->id, $ids, true);
            $to = $from + ($earlier ? -1 : 1);

            if (isset($ids[$to])) {
                [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
            }

            foreach ($ids as $place => $id) {
                static::whereKey($id)->update(['sort' => $place + 1]);
            }
        });
    }

    protected static function bootSortable(): void
    {
        // New items go to the end of their own party's list.
        static::creating(function (self $item) {
            $item->event ??= app(EventDetails::class)->party();
            $item->sort ??= (static::query()->forParty($item->event)->max('sort') ?? 0) + 1;
        });
    }
}
