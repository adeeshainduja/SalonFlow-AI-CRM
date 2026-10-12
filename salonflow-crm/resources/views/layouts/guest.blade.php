<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Login' }} - SalonFlow AI CRM</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-[#F7F8FB] text-[#111827] flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <!-- Brand Logo -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-navy text-white mb-3 shadow-lg shadow-navy/20">
                <x-icon name="sparkles" class="w-6 h-6 text-indigo-300" />
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-gray-900">SalonFlow AI CRM</h1>
            <p class="text-xs text-gray-500 mt-1">Multi-Tenant Salon & Spa Management SaaS</p>
        </div>

        <div class="salon-card p-6 sm:p-8 bg-white shadow-xl">
            {{ $slot }}
        </div>
    </div>
</body>
</html>
