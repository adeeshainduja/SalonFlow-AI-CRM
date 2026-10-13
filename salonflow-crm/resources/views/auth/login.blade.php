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
                <p class="text-xs text-gray-500 mt-0.5">Enter your credentials or choose a pre-configured demo account below</p>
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
                    <label class="block font-medium text-gray-700 mb-1">Email Address</label>
                    <input type="email" id="email" name="email" value="{{ old('email', 'superadmin@salonflow.internal') }}" required autofocus
                           class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#161E54] focus:border-transparent text-sm">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block font-medium text-gray-700">Password</label>
                    </div>
                    <input type="password" id="password" name="password" value="AdminSecurePass!2026" required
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

            <!-- Demo Quick-Fill Section -->
            <div class="mt-6 pt-5 border-t border-gray-100">
                <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider block mb-2 text-center">
                    Quick-Fill Test Accounts
                </span>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px]">
                    <button type="button"
                            onclick="document.getElementById('email').value='superadmin@salonflow.internal'; document.getElementById('password').value='AdminSecurePass!2026';"
                            class="p-2.5 rounded-lg border border-amber-200 bg-amber-50/60 hover:bg-amber-100/80 text-left transition-colors">
                        <div class="font-bold text-amber-900 flex items-center gap-1">⚡ Super Admin</div>
                        <div class="text-[10px] text-amber-700">Platform Control</div>
                    </button>

                    <button type="button"
                            onclick="document.getElementById('email').value='owner@salonalpha.fake'; document.getElementById('password').value='SecretPass123!';"
                            class="p-2.5 rounded-lg border border-indigo-200 bg-indigo-50/60 hover:bg-indigo-100/80 text-left transition-colors">
                        <div class="font-bold text-indigo-900 flex items-center gap-1">👑 Salon Alpha Admin</div>
                        <div class="text-[10px] text-indigo-700">Company Owner</div>
                    </button>

                    <button type="button"
                            onclick="document.getElementById('email').value='owner@salonbeta.fake'; document.getElementById('password').value='SecretPass123!';"
                            class="p-2.5 rounded-lg border border-emerald-200 bg-emerald-50/60 hover:bg-emerald-100/80 text-left transition-colors">
                        <div class="font-bold text-emerald-900 flex items-center gap-1">🌿 Salon Beta Admin</div>
                        <div class="text-[10px] text-emerald-700">Company Owner</div>
                    </button>

                    <button type="button"
                            onclick="document.getElementById('email').value='stylist@salonalpha.fake'; document.getElementById('password').value='SecretPass123!';"
                            class="p-2.5 rounded-lg border border-purple-200 bg-purple-50/60 hover:bg-purple-100/80 text-left transition-colors">
                        <div class="font-bold text-purple-900 flex items-center gap-1">✂️ Stylist User</div>
                        <div class="text-[10px] text-purple-700">Branch Restricted</div>
                    </button>
                </div>
            </div>
        </div>

        <div class="text-center mt-4 text-xs text-gray-400">
            <a href="{{ route('dashboard') }}" class="hover:text-gray-600">← Continue in Guest Demo Mode</a>
        </div>
    </div>
</body>
</html>
