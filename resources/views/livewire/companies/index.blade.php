<div class="mx-auto min-h-screen max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="mb-8 flex items-center justify-between"><div><p class="text-sm font-semibold text-emerald-400">Administración</p><h1 class="text-3xl font-semibold">Empresas</h1></div><a href="{{ route('dashboard') }}" wire:navigate class="rounded-lg border border-slate-700 px-4 py-2 text-sm">Volver</a></div>
    @if (session('status')) <div class="mb-5 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-emerald-300">{{ session('status') }}</div> @endif
    <div class="grid gap-6 lg:grid-cols-[1fr_1.3fr]">
        <form wire:submit="createCompany" class="grid gap-4 rounded-2xl border border-white/10 bg-slate-900/70 p-6"><h2 class="text-lg font-semibold">Nueva empresa</h2>
            @foreach ([['legalName','Razón social'],['tradeName','Nombre de fantasía'],['ruc','RUC'],['dv','DV'],['taxpayerType','Tipo de contribuyente']] as [$field,$label])
                <label class="grid gap-2 text-sm">{{ $label }}<input wire:model="{{ $field }}" class="rounded-xl border border-slate-700 bg-slate-950/70 px-4 py-3 outline-none focus:border-emerald-400">@error($field)<span class="text-rose-400">{{ $message }}</span>@enderror</label>
            @endforeach
            <button class="rounded-xl bg-emerald-400 px-4 py-3 font-semibold text-slate-950">Crear empresa</button>
        </form>
        <section class="rounded-2xl border border-white/10 bg-slate-900/70 p-6"><h2 class="text-lg font-semibold">Empresas asignadas</h2><div class="mt-4 grid gap-3">@forelse($companies as $company)<div class="rounded-xl border border-slate-700 p-4"><p class="font-medium">{{ $company->legal_name }}</p><p class="text-sm text-slate-400">RUC {{ $company->ruc }}-{{ $company->dv }}</p></div>@empty<p class="rounded-xl border border-dashed border-slate-700 p-8 text-center text-slate-400">No hay empresas registradas.</p>@endforelse</div></section>
    </div>
</div>
