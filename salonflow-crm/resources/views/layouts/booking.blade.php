<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Book an Appointment' }} - SalonFlow Luxury Portal</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-50 text-gray-900 antialiased flex flex-col min-h-screen">
    <!-- Public Header -->
    <header class="h-16 bg-white border-b border-gray-200 sticky top-0 z-30 flex items-center justify-between px-6 shadow-2xs">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-navy text-white flex items-center justify-center font-bold text-sm">
                SF
            </div>
            <div>
                <h1 class="text-sm font-bold text-gray-900 leading-tight">Salon Alpha Luxury Spa</h1>
                <p class="text-[11px] text-gray-500">Official Online Booking Portal</p>
            </div>
        </div>

        <div class="flex items-center gap-3 text-xs">
            <a href="{{ route('dashboard') }}" class="text-gray-500 hover:text-navy hidden sm:inline-flex items-center gap-1">
                CRM Staff Login →
            </a>
            <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-medium">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>Instant Confirmation</span>
            </div>
        </div>
    </header>

    <!-- Main Booking Body -->
    <main class="flex-1 max-w-4xl w-full mx-auto p-4 sm:p-6 lg:p-8">
        {{ $slot }}
    </main>

    <!-- Public Footer -->
    <footer class="border-t border-gray-200 bg-white py-4 px-6 text-center text-xs text-gray-500">
        <p>© {{ date('Y') }} Salon Alpha Luxury Spa. Powered by SalonFlow AI CRM.</p>
    </footer>
</body>
</html>
