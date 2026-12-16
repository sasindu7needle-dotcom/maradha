<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LineupArtist;
use App\Services\EventDetails;
use App\Services\ImageOptimizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class LineupController extends Controller
{
    public function __construct(private ImageOptimizer $optimizer, private EventDetails $event) {}

    public function index(): View
    {
        return view('admin.content.lineup', ['artists' => LineupArtist::forParty($this->event->party())->sorted()->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        LineupArtist::create($this->values($request));

        return back()->with('status', 'Performer added.');
    }

    public function update(Request $request, LineupArtist $artist): RedirectResponse
    {
        $old = $artist->image_path;
        $artist->update($this->values($request));

        if ($old && $old !== $artist->image_path) {
            Storage::disk('public')->delete($old);
        }

        return back()->with('status', 'Performer saved.');
    }

    public function move(Request $request, LineupArtist $artist): RedirectResponse
    {
        $artist->move($request->boolean('earlier'));

        return back();
    }

    public function destroy(LineupArtist $artist): RedirectResponse
    {
        $artist->delete();

        if ($artist->image_path) {
            Storage::disk('public')->delete($artist->image_path);
        }

        return back()->with('status', 'Performer removed.');
    }

    /** @return array<string, mixed> */
    private function values(Request $request): array
    {
        $values = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'role' => ['nullable', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'plays_at' => ['nullable', 'date_format:H:i'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360', 'dimensions:max_width=9000,max_height=9000'],
        ]);
        unset($values['photo']);
        $values['is_active'] = $request->boolean('is_active');

        if ($photo = $request->file('photo')) {
            try {
                $sizes = $this->optimizer->toWebp($photo->getRealPath(), [960], config('gallery.quality'));
            } catch (RuntimeException) {
                throw ValidationException::withMessages(['photo' => 'That photo could not be read.']);
            }

            $values['image_path'] = 'lineup/'.str()->random(24).'.webp';
            Storage::disk('public')->put($values['image_path'], end($sizes)['data']);
        }

        return $values;
    }
}
