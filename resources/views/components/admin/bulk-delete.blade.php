@props([
    'resource',
    'noun' => 'record',
])

{{-- Multi-select delete bar. Pair with <x-admin.bulk-check :resource :id> in rows and
     <x-admin.bulk-check :resource all> in the table header. --}}
<form id="bulk-{{ $resource }}"
      method="POST"
      action="{{ route('admin.bulk-delete', $resource) }}"
      data-bulk-form="{{ $resource }}"
      data-noun="{{ $noun }}"
      hidden
      {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm']) }}>
    @csrf
    <span class="font-medium text-rose-900"><span data-bulk-count>0</span> selected</span>
    <button type="submit" class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-700">Delete selected</button>
    <button type="button" data-bulk-clear class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">Clear selection</button>
</form>
