{{-- A table that scrolls sideways on its own on phones. --}}
@props(['headings', 'rows' => null, 'empty' => 'Nothing here yet.'])
<div {{ $attributes->class('overflow-x-auto rounded-sm bg-white') }}>
    <table class="w-full text-left text-sm">
        <thead class="border-b border-ivory-200 text-midnight-600">
            <tr>@foreach ($headings as $heading)<th scope="col" class="px-4 py-3 font-medium whitespace-nowrap">{{ $heading }}</th>@endforeach</tr>
        </thead>
        <tbody class="divide-y divide-ivory-200 [&_td]:px-4 [&_td]:py-3 [&_td]:align-top">
            {{ $slot }}
            @if ($rows !== null && count($rows) === 0)
                <tr><td colspan="{{ count($headings) }}" class="text-midnight-600">{{ $empty }}</td></tr>
            @endif
        </tbody>
    </table>
</div>
@if ($rows instanceof Illuminate\Contracts\Pagination\Paginator && $rows->hasPages())
    <nav aria-label="Pages" class="mt-4 flex items-center justify-between gap-4 text-sm">
        <p>Page {{ $rows->currentPage() }} of {{ $rows->lastPage() }}, {{ number_format($rows->total()) }} in all</p>
        <div class="flex gap-2">
            @if (! $rows->onFirstPage())<a rel="prev" href="{{ $rows->previousPageUrl() }}" class="btn btn-outline">Back</a>@endif
            @if ($rows->hasMorePages())<a rel="next" href="{{ $rows->nextPageUrl() }}" class="btn btn-outline">Next</a>@endif
        </div>
    </nav>
@endif
