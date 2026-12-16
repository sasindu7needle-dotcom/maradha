<x-layouts.admin title="Content">
    @include('admin.content.tabs', ['current' => 'gallery'])
    <form method="POST" action="{{ $event->route('admin.content.gallery.store') }}" enctype="multipart/form-data" class="flex max-w-2xl flex-wrap items-end gap-4 rounded-sm bg-white p-5">
        @csrf
        <div class="min-w-0 flex-1">
            <label for="photos" class="mb-1.5 block text-sm font-medium">Add photos</label>
            <input id="photos" name="photos[]" type="file" multiple required accept="image/jpeg,image/png,image/webp" class="block w-full text-sm file:mr-4 file:min-h-11 file:cursor-pointer file:rounded-sm file:border-0 file:bg-ivory-200 file:px-4 file:font-semibold">
        </div>
        <button class="btn btn-gold">Upload</button>
        <p class="w-full text-sm text-midnight-600">JPEG, PNG or WebP, up to 15 MB each. They are resized, and location data is removed. Only use photos you have permission for.</p>
    </form>
    <p class="mt-8 max-w-2xl text-sm text-midnight-600">The first six photos marked for the slideshow appear at the top of the landing page.</p>
    <ul class="mt-4 grid gap-6 md:grid-cols-2 2xl:grid-cols-3">
        @forelse ($images as $image)
            <li class="rounded-sm bg-white p-4">
                <img src="{{ $image->url(min($image->widths)) }}" alt="{{ $image->alt }}" loading="lazy" width="{{ $image->width }}" height="{{ $image->height }}" class="aspect-3/2 w-full bg-ivory-200 object-contain">
                <form method="POST" action="{{ $event->route('admin.content.gallery.update', $image) }}" class="mt-4 space-y-3">
                    @csrf
                    @method('PATCH')
                    <label class="block text-sm font-medium">What the photo shows, for blind guests<input name="alt" value="{{ $image->alt }}" required maxlength="255" class="field mt-1.5 font-normal"></label>
                    <label class="block text-sm font-medium">Caption (optional)<input name="caption" value="{{ $image->caption }}" maxlength="255" class="field mt-1.5 font-normal"></label>
                    <div class="flex flex-wrap gap-x-6">
                        <label class="flex min-h-11 items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked($image->is_active) class="size-5 rounded-sm text-pine-800">Show</label>
                        <label class="flex min-h-11 items-center gap-2"><input type="checkbox" name="in_hero" value="1" @checked($image->in_hero) class="size-5 rounded-sm text-pine-800">In the slideshow</label>
                    </div>
                    <button class="btn btn-outline">Save</button>
                </form>
                <div class="mt-3 flex items-center justify-between border-t border-ivory-200 pt-3">
                    <x-admin.move :action="$event->route('admin.content.gallery.move', $image)" :first="$loop->first" :last="$loop->last" name="photo {{ $loop->iteration }}" />
                    <x-admin.delete :action="$event->route('admin.content.gallery.destroy', $image)" question="Delete this photo?" />
                </div>
            </li>
        @empty
            <li>No photos yet. The landing page shows only the event artwork until you add some.</li>
        @endforelse
    </ul>
</x-layouts.admin>
