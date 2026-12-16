<?php

namespace App\Http\Controllers;

use App\Enums\GallerySource;
use App\Models\GalleryImage;
use App\Models\TicketType;
use App\Services\Availability;
use App\Services\EventDetails;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Availability $availability, EventDetails $event): View
    {
        $party = $event->party();

        return view('home', [
            'hero' => $this->heroImages(GalleryImage::forParty($party)->visible()->get()),
            'tickets' => TicketType::forParty($party)->visible()->get(),
            'availability' => $availability->snapshot(),
        ]);
    }

    /**
     * Party photos lead. The hotel's own photos are used only when there are none.
     *
     * @param  Collection<int, GalleryImage>  $gallery
     * @return Collection<int, GalleryImage>
     */
    private function heroImages(Collection $gallery): Collection
    {
        [$hotel, $party] = $gallery->where('in_hero', true)
            ->partition(fn (GalleryImage $image) => $image->source === GallerySource::Hotel);

        return ($party->isNotEmpty() ? $party : $hotel)->take(6)->values();
    }
}
