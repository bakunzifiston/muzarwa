@props([
    'resource',
    'id' => null,
    'all' => false,
])

@if ($all)
    <input type="checkbox" data-bulk-all="{{ $resource }}" aria-label="Select all" class="h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600">
@else
    <input type="checkbox" name="ids[]" value="{{ $id }}" form="bulk-{{ $resource }}" data-bulk-item="{{ $resource }}" aria-label="Select row" class="h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600">
@endif
