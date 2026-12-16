<x-layouts.admin title="Content">
    @include('admin.content.tabs', ['current' => 'lineup'])
    <section class="max-w-3xl rounded-sm bg-white p-5"><h2 class="mb-4 font-semibold">Add a performer</h2>@include('admin.content.artist-form', ['artist' => null])</section>
    <ul class="mt-8 max-w-3xl space-y-6">
        @foreach ($artists as $artist)
            <li class="rounded-sm bg-white p-5">
                <div class="mb-4 flex items-center justify-between gap-4">
                    <h2 class="font-semibold">{{ $artist->name }}</h2>
                    @if ($artist->image_path)<img src="{{ Storage::disk('public')->url($artist->image_path) }}" alt="" loading="lazy" class="size-16 object-cover">@endif
                </div>
                @include('admin.content.artist-form', ['artist' => $artist])
                <div class="mt-4 flex items-center justify-between border-t border-ivory-200 pt-3">
                    <x-admin.move :action="$event->route('admin.content.lineup.move', $artist)" :first="$loop->first" :last="$loop->last" :name="$artist->name" />
                    <x-admin.delete :action="$event->route('admin.content.lineup.destroy', $artist)" :question="'Remove '.$artist->name.'?'" label="Remove" />
                </div>
            </li>
        @endforeach
    </ul>
</x-layouts.admin>
