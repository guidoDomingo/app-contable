<div class="mx-auto min-h-screen max-w-7xl px-4 py-8">
    <p class="text-sm font-semibold text-emerald-400">{{ $company->legal_name }}</p>
    <h1 class="text-3xl font-semibold">Importaciones CSV</h1>
    <p class="mt-2 text-slate-400">Los comprobantes importados quedan como borradores hasta su confirmación.</p>
    @if (session('message')) <p class="mt-4 rounded-lg bg-emerald-500/15 p-3 text-emerald-300">{{ session('message') }}</p> @endif
    <form wire:submit="preview" class="mt-6 rounded-2xl border border-white/10 bg-slate-900/70 p-6">
        <h2 class="text-xl font-semibold">Compras y ventas</h2>
        <p class="mt-2 text-sm text-slate-400">Admite la plantilla básica y la ampliada RG 90. Columnas adicionales: codigo_rg90, condicion, imputa_iva, imputa_ire, imputa_irp, no_imputa, comprobante_asociado, timbrado_asociado, credito_iva, porcentaje_deducible_ire. Use S/N para las imputaciones.</p>
        <div class="mt-4 flex flex-wrap items-center gap-3"><input wire:model="file" type="file" accept=".csv,.txt,text/csv" class="max-w-full rounded-lg border border-slate-700 p-2 text-sm"><button class="rounded-lg bg-emerald-500 px-4 py-2 font-semibold text-slate-950">Validar y previsualizar</button></div>
        @error('file') <p class="mt-2 text-sm text-red-300">{{ $message }}</p> @enderror
    </form>
    <div class="mt-6 grid gap-4">
        @forelse ($batches as $batch)
            <section class="rounded-2xl border border-white/10 bg-slate-900/70 p-6">
                <div class="flex flex-wrap items-start justify-between gap-3"><div><h2 class="font-semibold">{{ $batch->original_name }}</h2><p class="text-sm text-slate-400">{{ $batch->accepted_rows }} válidas · {{ $batch->rejected_rows }} rechazadas · {{ $batch->status }}</p></div>@if ($batch->status === 'preview' && $batch->accepted_rows > 0)<button wire:click="confirm({{ $batch->id }})" class="rounded-lg border border-emerald-500 px-3 py-2 text-sm text-emerald-300">Confirmar importación</button>@endif</div>
                <div class="mt-4 max-h-64 overflow-auto"><table class="w-full text-sm"><thead class="text-left text-slate-400"><tr><th class="p-2">Fila</th><th class="p-2">Comprobante</th><th class="p-2">Tercero</th><th class="p-2">Estado</th></tr></thead><tbody>@foreach ($batch->rows as $row)<tr class="border-t border-slate-800"><td class="p-2">{{ $row->row_number }}</td><td class="p-2">{{ $row->payload['document_number'] ?? '—' }}</td><td class="p-2">{{ $row->payload['party_name'] ?? '—' }}</td><td class="p-2 {{ $row->status === 'rejected' ? 'text-red-300' : 'text-emerald-300' }}">{{ $row->error_message ?? $row->status }}</td></tr>@endforeach</tbody></table></div>
            </section>
        @empty
            <p class="text-slate-400">No hay importaciones todavía.</p>
        @endforelse
    </div>
</div>
