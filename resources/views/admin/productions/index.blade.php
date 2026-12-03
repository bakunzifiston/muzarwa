<x-layouts.admin title="Productions">
    <section class="space-y-6">
        <div class="flex items-center justify-between">
            <div><h2 class="text-2xl font-semibold text-slate-900">Productions</h2><p class="mt-1 text-sm text-slate-500">Track production batches and raw materials used.</p></div>
            <a href="{{ route('admin.productions.create') }}" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-medium text-white hover:bg-teal-800">New Production</a>
        </div>
        @if (session('status'))<div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>@endif
        <form method="GET" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex gap-3"><input name="search" value="{{ $search }}" placeholder="Search batch/staff/barcode..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><button class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Apply</button></div>
        </form>
        @can('delete-records')<x-admin.bulk-delete resource="productions" noun="production" />@endcan

        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50"><tr>@can('delete-records')<th class="w-8 px-3 py-2"><x-admin.bulk-check resource="productions" all /></th>@endcan<th class="px-3 py-2 text-left">Batch</th><th class="px-3 py-2 text-left">Product</th><th class="px-3 py-2 text-left">Raw Materials & Qty Used</th><th class="px-3 py-2 text-left">Produced</th><th class="px-3 py-2 text-left">Damaged</th><th class="px-3 py-2 text-left">Date</th><th class="px-3 py-2 text-left">Staff</th><th class="px-3 py-2 text-left">Barcode</th><th class="px-3 py-2 text-left">Actions</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse($productions as $production)
                    <tr>@can('delete-records')<td class="px-3 py-2"><x-admin.bulk-check resource="productions" :id="$production->id" /></td>@endcan
                        <td class="px-3 py-2">{{ $production->batch_id }}</td>
                        <td class="px-3 py-2">{{ $production->product?->type }}</td>
                        <td class="px-3 py-2">
                            @php($materials = is_array($production->inventory_record_id) ? $production->inventory_record_id : (json_decode($production->inventory_record_id ?? '[]', true) ?? []))
                            {{ collect($materials)->map(function($item){ $name = \App\Models\InventoryRecord::find($item['inventory_id'] ?? null)?->item_name ?? 'Unknown'; $qty = $item['quantity_used'] ?? 0; return $name.': '.$qty; })->join(', ') ?: '—' }}
                        </td>
                        <td class="px-3 py-2">{{ number_format($production->quantity_produced, 2) }} bottles</td>
                        <td class="px-3 py-2">{{ number_format($production->damaged, 2) }}</td>
                        <td class="px-3 py-2">{{ \Illuminate\Support\Carbon::parse($production->production_date)->format('Y-m-d') }}</td>
                        <td class="px-3 py-2">{{ $production->responsible_staff }}</td>
                        <td class="px-3 py-2">{{ $production->barcode }}</td>
                        <td class="px-3 py-2">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.productions.show', $production) }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">View</a>
                                <a href="{{ route('admin.productions.edit', $production) }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">Edit</a>
                                <form method="POST" action="{{ route('admin.productions.destroy', $production) }}" onsubmit="return confirm('Delete this production record?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="px-4 py-6 text-center text-slate-500">No productions found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-admin.table-pagination :paginator="$productions" label="batches" />
    </section>
</x-layouts.admin>
