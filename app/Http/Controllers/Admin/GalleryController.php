<?php

namespace App\Http\Controllers\Admin;

use App\Enums\GallerySource;
use App\Http\Controllers\Controller;
use App\Models\GalleryImage;
use App\Services\EventDetails;
use App\Services\GalleryImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class GalleryController extends Controller
{
    public function __construct(private EventDetails $event) {}

    public function index(): View
    {
        return view('admin.content.gallery', ['images' => GalleryImage::forParty($this->event->party())->sorted()->get()]);
    }

    public function store(Request $request, GalleryImporter $importer): RedirectResponse
    {
        $photos = $request->validate([
            'photos' => ['required', 'array', 'max:20'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:15360', 'dimensions:max_width=9000,max_height=9000'],
        ], ['photos.*' => 'Choose up to 20 JPEG, PNG or WebP photos, 15 MB each at most.'])['photos'];

        $added = 0;

        foreach ($photos as $photo) {
            try {
                $added += $importer->import($photo->getRealPath(), GallerySource::Upload, 'Guests at a past party at MaRadha') ? 1 : 0;
            } catch (RuntimeException) {
                return back()->withErrors(['photos' => $photo->getClientOriginalName().' could not be read. The photos before it were added.']);
            }
        }

        $same = count($photos) - $added;

        return back()->with('status', "{$added} ".str('photo')->plural($added).' added.'.($same ? " {$same} already in the gallery." : ''));
    }

    public function update(Request $request, GalleryImage $image): RedirectResponse
    {
        $image->update([
            ...$request->validate(['alt' => ['required', 'string', 'max:255'], 'caption' => ['nullable', 'string', 'max:255']]),
            'in_hero' => $request->boolean('in_hero'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('status', 'Photo saved.');
    }

    public function move(Request $request, GalleryImage $image): RedirectResponse
    {
        $image->move($request->boolean('earlier'));

        return back();
    }

    public function destroy(GalleryImage $image): RedirectResponse
    {
        $image->delete();
        Storage::disk('public')->delete(array_map(fn (int $width) => "{$image->path}-{$width}.webp", $image->widths));

        return back()->with('status', 'Photo deleted.');
    }
}
