<x-layouts.admin title="Content">
    @include('admin.content.tabs', ['current' => 'faqs'])
    <ul class="max-w-3xl space-y-6">
        @foreach ([null, ...$faqs] as $faq)
            <li class="rounded-sm bg-white p-5">
                <form method="POST" action="{{ $faq ? $event->route('admin.content.faqs.update', $faq) : $event->route('admin.content.faqs.store') }}" class="space-y-4">
                    @csrf
                    @if ($faq) @method('PATCH') @else <h2 class="font-semibold">Add a question</h2> @endif
                    <label class="block text-sm font-medium">Question<input name="question" value="{{ $faq?->question }}" required maxlength="255" class="field mt-1.5 font-normal"></label>
                    <label class="block text-sm font-medium">Answer<textarea name="answer" rows="3" required maxlength="2000" class="field mt-1.5 py-3 font-normal">{{ $faq?->answer }}</textarea></label>
                    <label class="flex min-h-11 items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked($faq?->is_active ?? true) class="size-5 rounded-sm text-pine-800">Show on the site</label>
                    <button class="btn {{ $faq ? 'btn-outline' : 'btn-gold' }}">{{ $faq ? 'Save' : 'Add question' }}</button>
                </form>
                @if ($faq)
                    <div class="mt-4 flex items-center justify-between border-t border-ivory-200 pt-3">
                        <x-admin.move :action="$event->route('admin.content.faqs.move', $faq)" :first="$loop->index === 1" :last="$loop->last" name="question {{ $loop->index }}" />
                        <x-admin.delete :action="$event->route('admin.content.faqs.destroy', $faq)" question="Delete this question?" />
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
</x-layouts.admin>
