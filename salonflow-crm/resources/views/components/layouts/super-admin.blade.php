<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Platform Administration' }} - SalonFlow Super Admin</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-900 text-slate-100 antialiased">
    <div class="min-h-full flex flex-col">
        <!-- Super Admin Navbar -->
        <header class="h-16 bg-slate-950 border-b border-slate-800 flex items-center justify-between px-6">
            <div class="flex items-center gap-4">
                <div class="w-9 h-9 rounded-lg bg-amber-500/20 text-amber-400 border border-amber-500/30 flex items-center justify-center font-bold">
                    ⚡
                </div>
                <div>
                    <h1 class="text-sm font-bold text-white flex items-center gap-2">
                        SalonFlow SaaS Platform
                        <span class="text-[10px] font-mono bg-amber-500/20 text-amber-300 border border-amber-500/30 px-1.5 py-0.5 rounded">Super Admin</span>
                    </h1>
                    <p class="text-[11px] text-slate-400">Multi-tenant infrastructure & health monitoring</p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('dashboard') }}" class="text-xs bg-slate-800 hover:bg-slate-700 text-slate-200 px-3 py-1.5 rounded-lg border border-slate-700 flex items-center gap-1.5 transition-colors">
                    ← Back to Salon CRM
                </a>
                <div class="w-8 h-8 rounded-full bg-amber-500 text-slate-950 font-bold text-xs flex items-center justify-center">
                    SA
                </div>
            </div>
        </header>

        <!-- Main Body -->
        <main class="flex-1 p-6 max-w-7xl w-full mx-auto">
            {{ $slot }}
        </main>
    </div>
</body>
</html>
