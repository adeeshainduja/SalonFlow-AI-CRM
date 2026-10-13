<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In - SalonFlow AI CRM</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-[#F7F8FB] text-[#111827] flex items-center justify-center p-4 antialiased">
    <div class="max-w-md w-full">

        <!-- Brand Header -->
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl text-white shadow-lg mb-3" style="background-color: #161E54;">
                <svg class="w-6 h-6 text-indigo-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-[#161E54] tracking-tight">SalonFlow AI CRM</h1>
            <p class="text-xs text-gray-500 mt-1">Multi-Tenant Luxury Salon & Spa SaaS Platform</p>
        </div>

        <!-- Login Card -->
        <div class="bg-white rounded-2xl shadow-xl border border-gray-100 p-6 sm:p-8">
            <div class="mb-5">
                <h2 class="text-lg font-bold text-gray-900">Sign in to your account</h2>
                <p class="text-xs text-gray-500 mt-0.5">Enter your email and password to access your platform or salon workspace</p>
            </div>

            @if(session('status'))
                <div class="p-3 mb-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs">
                    {{ session('status') }}
                </div>
            @endif

            @if($errors->any())
                <div class="p-3 mb-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="space-y-4 text-xs">
                @csrf

                <div>
                    <label class="block font-medium text-gray-700 mb-1" for="email">Email Address</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                           placeholder="name@salon.com"
                           class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#161E54] focus:border-transparent text-sm">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block font-medium text-gray-700" for="password">Password</label>
                    </div>
                    <input type="password" id="password" name="password" required
                           placeholder="••••••••••••"
                           class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#161E54] focus:border-transparent text-sm">
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-gray-300 text-[#161E54] focus:ring-[#161E54]">
                        <span class="text-gray-600">Remember this device</span>
                    </label>
                </div>

                <button type="submit"
                        class="w-full py-2.5 rounded-lg text-white font-semibold text-sm transition-all shadow-md hover:opacity-95"
                        style="background-color: #161E54;">
                    Sign In
                </button>
            </form>
        </div>

        <div class="text-center mt-6 text-xs text-gray-400">
            <span>SalonFlow AI CRM SaaS • Multi-Tenant Platform</span>
        </div>
    </div>
</body>
</html>
