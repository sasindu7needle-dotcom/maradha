<x-admin.tabs :$current :tabs="['gallery' => ['Photos', $event->route('admin.content.index')], 'lineup' => ['Lineup', $event->route('admin.content.lineup')], 'faqs' => ['Questions', $event->route('admin.content.faqs')]]" />
@if ($errors->any())
    <p role="alert" class="mb-6 rounded-sm bg-berry-600 px-4 py-3 text-ivory-50">{{ $errors->first() }}</p>
@endif
