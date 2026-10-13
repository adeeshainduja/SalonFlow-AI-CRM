<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Set Password - SalonFlow AI CRM</title>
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
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-[#161E54] tracking-tight">SalonFlow AI CRM</h1>
            <p class="text-xs text-gray-500 mt-1">Secure Password Setup Invitation</p>
        </div>

        <!-- Setup Card -->
        <div class="bg-white rounded-2xl shadow-xl border border-gray-100 p-6 sm:p-8">
            <div class="mb-5">
                <span class="text-[10px] font-mono bg-emerald-100 text-emerald-800 border border-emerald-200 px-2 py-0.5 rounded font-bold uppercase tracking-wider">
                    Verified Invitation
                </span>
                <h2 class="text-lg font-bold text-gray-900 mt-2">Welcome, {{ $user->name }}!</h2>
                <p class="text-xs text-gray-500 mt-0.5">Please choose a secure password to activate your account.</p>
            </div>

            @if($errors->any())
                <div class="p-3 mb-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('invitation.set-password', $token) }}" class="space-y-4 text-xs">
                @csrf

                <div>
                    <label class="block font-medium text-gray-700 mb-1">Account Email</label>
                    <input type="email" name="email" value="{{ $email }}" readonly
                           class="w-full px-3.5 py-2.5 rounded-lg border border-gray-200 bg-gray-50 text-gray-600 font-mono text-xs cursor-not-allowed">
                </div>

                <div>
                    <label class="block font-medium text-gray-700 mb-1">Choose New Password (min 8 chars) <span class="text-rose-500">*</span></label>
                    <input type="password" name="password" required autofocus minlength="8"
                           placeholder="Enter strong password..."
                           class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#161E54] text-sm">
                </div>

                <div>
                    <label class="block font-medium text-gray-700 mb-1">Confirm New Password <span class="text-rose-500">*</span></label>
                    <input type="password" name="password_confirmation" required minlength="8"
                           placeholder="Repeat password..."
                           class="w-full px-3.5 py-2.5 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#161E54] text-sm">
                </div>

                <button type="submit"
                        class="w-full py-2.5 rounded-lg text-white font-semibold text-sm transition-all shadow-md hover:opacity-95"
                        style="background-color: #161E54;">
                    Set Password & Sign In
                </button>
            </form>
        </div>
    </div>
</body>
</html>
