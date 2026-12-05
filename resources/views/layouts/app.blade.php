<!DOCTYPE html>
<html lang="es-PY">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>{{ $title ?? 'Contable PY' }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body class="min-h-screen bg-slate-950 font-sans text-slate-100 antialiased">
        <div class="pointer-events-none fixed inset-0 bg-[radial-gradient(circle_at_top_left,rgba(16,185,129,0.12),transparent_32%)]"></div>
        <main class="relative min-h-screen">
            @auth
                <nav class="border-b border-white/10 bg-slate-950/85 px-4 py-3 backdrop-blur">
                    <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-2 text-sm">
                        <a href="{{ route('dashboard') }}" wire:navigate class="mr-3 font-semibold text-emerald-400">Contable PY</a>
                        <a href="{{ route('companies.index') }}" wire:navigate class="rounded-lg px-3 py-2 hover:bg-slate-800">Empresas</a>
                        <a href="{{ route('accounting.setup') }}" wire:navigate class="rounded-lg px-3 py-2 hover:bg-slate-800">Configuración</a>
                        <a href="{{ route('accounting.accounts') }}" wire:navigate class="rounded-lg px-3 py-2 hover:bg-slate-800">Plan de cuentas</a>
                        <a href="{{ route('accounting.entries') }}" wire:navigate class="rounded-lg px-3 py-2 hover:bg-slate-800">Asientos</a>
                        <a href="{{ route('accounting.reports') }}" wire:navigate class="rounded-lg px-3 py-2 hover:bg-slate-800">Reportes</a>
                        <a href="{{ route('documents.index') }}" wire:navigate class="rounded-lg px-3 py-2 hover:bg-slate-800">Compras y ventas</a>
                        <a href="{{ route('imports.index') }}" wire:navigate class="rounded-lg px-3 py-2 hover:bg-slate-800">Importaciones</a>
                        <a href="{{ route('inventory.index') }}" wire:navigate class="rounded-lg px-3 py-2 hover:bg-slate-800">Inventario</a>
                        <a href="{{ route('banking.index') }}" wire:navigate class="rounded-lg px-3 py-2 hover:bg-slate-800">Bancos</a>
                        <a href="{{ route('tax.index') }}" wire:navigate class="rounded-lg px-3 py-2 hover:bg-slate-800">Tributación</a>
                        <a href="{{ route('members.index') }}" wire:navigate class="rounded-lg px-3 py-2 hover:bg-slate-800">Miembros</a>
                    </div>
                </nav>
            @endauth
            {{ $slot }}
        </main>

        @livewireScripts
    </body>
</html>
