<div class="flex min-h-screen items-center justify-center px-4 py-12">
    <div class="w-full max-w-xl rounded-3xl border border-white/10 bg-slate-900/80 p-8 shadow-2xl backdrop-blur">
        <span class="text-sm font-semibold uppercase tracking-[0.22em] text-emerald-400">Contable PY</span><h1 class="mt-2 text-3xl font-semibold">Crear un estudio</h1><p class="mt-2 text-sm text-slate-400">Tu usuario será el propietario inicial.</p>
        <form wire:submit="register" class="mt-8 grid gap-5 sm:grid-cols-2">
            @foreach ([['name','Nombre completo','text'], ['email','Correo electrónico','email'], ['firmName','Nombre del estudio','text'], ['password','Contraseña','password'], ['passwordConfirmation','Confirmar contraseña','password']] as [$field,$label,$type])
                <label class="flex flex-col gap-2 text-sm font-medium {{ $field === 'firmName' ? 'sm:col-span-2' : '' }}">{{ $label }}<input wire:model="{{ $field }}" type="{{ $type }}" class="rounded-xl border border-slate-700 bg-slate-950/70 px-4 py-3 outline-none focus:border-emerald-400">@error($field) <span class="text-rose-400">{{ $message }}</span> @enderror</label>
            @endforeach
            <button class="rounded-xl bg-emerald-400 px-4 py-3 font-semibold text-slate-950 hover:bg-emerald-300 sm:col-span-2">Crear estudio</button>
        </form>
        <p class="mt-6 text-center text-sm text-slate-400">¿Ya tienes cuenta? <a href="{{ route('login') }}" wire:navigate class="font-semibold text-emerald-400">Ingresar</a></p>
    </div>
</div>
