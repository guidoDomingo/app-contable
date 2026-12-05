<div class="flex min-h-screen items-center justify-center px-4 py-12">
    <div class="w-full max-w-md rounded-3xl border border-white/10 bg-slate-900/80 p-8 shadow-2xl backdrop-blur">
        <span class="text-sm font-semibold uppercase tracking-[0.22em] text-emerald-400">Contable PY</span>
        <h1 class="mt-2 text-3xl font-semibold">Ingresar al estudio</h1>
        <p class="mt-2 text-sm text-slate-400">Acceso seguro para tu equipo contable.</p>
        <form wire:submit="authenticate" class="mt-8 flex flex-col gap-5">
            <label class="flex flex-col gap-2 text-sm font-medium">Correo electrónico<input wire:model="email" type="email" autocomplete="email" class="rounded-xl border border-slate-700 bg-slate-950/70 px-4 py-3 outline-none focus:border-emerald-400">@error('email') <span class="text-rose-400">{{ $message }}</span> @enderror</label>
            <label class="flex flex-col gap-2 text-sm font-medium">Contraseña<input wire:model="password" type="password" autocomplete="current-password" class="rounded-xl border border-slate-700 bg-slate-950/70 px-4 py-3 outline-none focus:border-emerald-400">@error('password') <span class="text-rose-400">{{ $message }}</span> @enderror</label>
            <label class="flex items-center gap-3 text-sm text-slate-300"><input wire:model="remember" type="checkbox" class="size-4 rounded">Mantener la sesión iniciada</label>
            <button class="rounded-xl bg-emerald-400 px-4 py-3 font-semibold text-slate-950 hover:bg-emerald-300" wire:loading.attr="disabled">Ingresar</button>
        </form>
        <p class="mt-6 text-center text-sm text-slate-400">¿Nuevo estudio? <a href="{{ route('register') }}" wire:navigate class="font-semibold text-emerald-400">Crear cuenta</a></p>
    </div>
</div>
