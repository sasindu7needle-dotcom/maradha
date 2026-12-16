@props(['table', 'query' => []])
<div class="flex gap-2">
    <a href="{{ $event->route('admin.export', ['table' => $table, 'format' => 'xlsx', ...$query]) }}" class="btn btn-outline">Excel</a>
    <a href="{{ $event->route('admin.export', ['table' => $table, 'format' => 'csv', ...$query]) }}" class="btn btn-outline">CSV</a>
</div>
