<form method="POST" action="{{ $artist ? $event->route('admin.content.lineup.update', $artist) : $event->route('admin.content.lineup.store') }}" enctype="multipart/form-data" class="space-y-4">
    @csrf
    @if ($artist) @method('PATCH') @endif
    <div class="grid gap-4 sm:grid-cols-3">
        <label class="text-sm font-medium">Name<input name="name" value="{{ $artist?->name }}" required maxlength="100" class="field mt-1.5 font-normal"></label>
        <label class="text-sm font-medium">Role, such as DJ<input name="role" value="{{ $artist?->role }}" maxlength="100" class="field mt-1.5 font-normal"></label>
        <label class="text-sm font-medium">Plays from<input name="plays_at" type="time" value="{{ $artist?->plays_at ? substr($artist->plays_at, 0, 5) : '' }}" class="field mt-1.5 font-normal"></label>
    </div>
    <label class="block text-sm font-medium">About them<textarea name="bio" rows="2" maxlength="1000" class="field mt-1.5 py-3 font-normal">{{ $artist?->bio }}</textarea></label>
    <label class="block text-sm font-medium">Photo{{ $artist?->image_path ? ', to replace the current one' : ' (optional)' }}<input name="photo" type="file" accept="image/jpeg,image/png,image/webp" class="mt-1.5 block w-full font-normal"></label>
    <label class="flex min-h-11 items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked($artist?->is_active ?? true) class="size-5 rounded-sm text-pine-800">Show on the site</label>
    <button class="btn {{ $artist ? 'btn-outline' : 'btn-gold' }}">{{ $artist ? 'Save' : 'Add performer' }}</button>
</form>
