<div class="mx-auto min-h-screen max-w-7xl px-4 py-8">
    <p class="text-sm font-semibold text-emerald-400">{{ $company->legal_name }}</p>
    <h1 class="text-3xl font-semibold">Borradores tributarios</h1>
    <div class="mt-4 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm text-amber-200">Cálculos internos basados en documentos, contabilidad y ajustes trazables. No presenta declaraciones ante DNIT y debe ser revisado por un contador paraguayo.</div>
    @if(session('message'))<p class="mt-4 text-emerald-300">{{ session('message') }}</p>@endif

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <form wire:submit="generate" class="grid content-start gap-4 rounded-2xl border border-white/10 bg-slate-900/70 p-6">
            <h2 class="text-xl font-semibold">Generar borrador</h2>
            <label class="grid gap-1 text-sm">Formulario<select wire:model.live="formCode" class="rounded-lg bg-slate-950 p-2"><option value="120">120 · IVA v4</option><option value="500">500 · IRE General v3</option><option value="501">501 · IRE SIMPLE v2</option></select></label>
            <div class="grid grid-cols-2 gap-3"><label class="grid gap-1 text-sm">Desde<input wire:model="periodStart" type="date" class="rounded-lg bg-slate-950 p-2"></label><label class="grid gap-1 text-sm">Hasta<input wire:model="periodEnd" type="date" class="rounded-lg bg-slate-950 p-2"></label></div>
            <button class="rounded-lg bg-emerald-500 px-4 py-2 font-semibold text-slate-950">Generar borrador</button>
        </form>

        <form wire:submit="saveAdjustment" class="grid gap-3 rounded-2xl border border-white/10 bg-slate-900/70 p-6">
            <div><h2 class="text-xl font-semibold">Conciliación fiscal</h2><p class="text-sm text-slate-400">Agregue solamente ajustes respaldados y deje registrado el motivo.</p></div>
            <label class="grid gap-1 text-sm">Concepto<input wire:model="adjustmentLabel" class="rounded-lg bg-slate-950 p-2"></label>
            <div class="grid grid-cols-2 gap-3"><label class="grid gap-1 text-sm">Operación<select wire:model="adjustmentOperation" class="rounded-lg bg-slate-950 p-2"><option value="addition">Adición</option><option value="deduction">Deducción</option></select></label><label class="grid gap-1 text-sm">Importe<input wire:model="adjustmentAmount" type="number" min="0" step="0.0001" class="rounded-lg bg-slate-950 p-2"></label></div>
            <label class="grid gap-1 text-sm">Motivo y respaldo<textarea wire:model="adjustmentReason" class="rounded-lg bg-slate-950 p-2"></textarea></label>
            <label class="grid gap-1 text-sm">Referencia normativa o documental<input wire:model="adjustmentLegalReference" class="rounded-lg bg-slate-950 p-2"></label>
            <button class="rounded-lg border border-cyan-500 px-4 py-2 font-semibold text-cyan-300">Guardar ajuste para F{{ $formCode }}</button>
        </form>
    </div>
    @error('*')<p class="mt-3 text-sm text-red-300">{{ $message }}</p>@enderror

    @if($adjustments->isNotEmpty())
        <section class="mt-6 rounded-2xl border border-white/10 bg-slate-900/70 p-6"><h2 class="text-xl font-semibold">Ajustes documentados</h2><div class="mt-3 grid gap-2">@foreach($adjustments as $adjustment)<div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-800 pt-3 text-sm"><div><strong>F{{ $adjustment->form_code }} · {{ $adjustment->label }}</strong><p class="text-slate-400">{{ $adjustment->reason }} · {{ $adjustment->period_start->format('d/m/Y') }}–{{ $adjustment->period_end->format('d/m/Y') }}</p></div><div class="flex items-center gap-3"><span class="{{ $adjustment->operation === 'addition' ? 'text-amber-300' : 'text-emerald-300' }}">{{ $adjustment->operation === 'addition' ? '+' : '−' }} {{ number_format((float)$adjustment->amount, 0, ',', '.') }}</span><button wire:click="deleteAdjustment({{ $adjustment->id }})" wire:confirm="¿Eliminar este ajuste?" class="text-red-300">Eliminar</button></div></div>@endforeach</div></section>
    @endif

    <div class="mt-6 grid gap-4">@forelse($returns as $return)<section class="rounded-2xl border border-white/10 bg-slate-900/70 p-6"><div class="flex flex-wrap justify-between gap-2"><div><h2 class="text-xl font-semibold">Formulario {{ $return->formVersion->form_code }} · {{ $return->formVersion->name }} v{{ $return->formVersion->version }}</h2><p class="text-sm text-slate-400">{{ $return->period_start->format('d/m/Y') }} al {{ $return->period_end->format('d/m/Y') }}</p></div><span class="rounded-full bg-amber-500/15 px-3 py-1 text-sm text-amber-300">Borrador no verificado</span></div><div class="mt-4 grid gap-2">@foreach($return->values as $value)<div class="flex justify-between border-t border-slate-800 pt-2 text-sm"><span>{{ $value->label }}</span><strong>{{ number_format((float)$value->amount, 0, ',', '.') }}</strong></div>@endforeach</div><a href="{{ $return->formVersion->legal_source }}" target="_blank" rel="noopener" class="mt-4 inline-block text-sm text-emerald-400 underline">Fuente oficial DNIT</a></section>@empty<p class="text-slate-400">Aún no hay borradores.</p>@endforelse</div>
</div>
