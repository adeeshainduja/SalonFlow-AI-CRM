<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Salon Configuration & Settings</x-slot>

    <x-page-header title="Salon Configuration & Business Settings" subtitle="Branding profile, currency, timezone, fiscal taxes, notifications, and client booking policies">
        <x-slot name="actions">
            <button type="button" onclick="window.showToast('Salon settings successfully updated!', 'success')" class="btn-primary text-xs">
                Save All Settings
            </button>
        </x-slot>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Left 2 Cols: Form Fields -->
        <div class="lg:col-span-2 space-y-6">

            <!-- General Profile & Branding -->
            <div class="salon-card p-5 space-y-4">
                <h3 class="text-sm font-bold text-gray-900 tracking-tight">Salon Identity & Branding</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Business Name</label>
                        <input type="text" value="{{ $currentTenant['name'] }}" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 focus:ring-1 focus:ring-navy">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Subdomain Slug</label>
                        <input type="text" value="{{ $currentTenant['domain'] }}" disabled class="w-full text-xs border border-gray-200 rounded-lg p-2.5 bg-gray-50 text-gray-500 font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Primary Salon Email</label>
                        <input type="email" value="{{ $currentTenant['email'] }}" class="w-full text-xs border border-gray-300 rounded-lg p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Main Reception Phone</label>
                        <input type="tel" value="{{ $currentTenant['phone'] }}" class="w-full text-xs border border-gray-300 rounded-lg p-2.5">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Brand Logo Preview</label>
                    <div class="flex items-center gap-4 pt-1">
                        <div class="w-14 h-14 rounded-xl bg-navy text-white flex items-center justify-center font-bold text-lg border border-gray-200 shadow-2xs">
                            SF
                        </div>
                        <div>
                            <input type="file" class="text-xs text-gray-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200">
                            <p class="text-[10px] text-gray-400 mt-1">PNG, JPG or SVG up to 2MB. Appears on customer portal and receipts.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Regional & Financial Settings -->
            <div class="salon-card p-5 space-y-4">
                <h3 class="text-sm font-bold text-gray-900 tracking-tight">Localization, Currency & Tax</h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Currency Code</label>
                        <select class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white font-mono">
                            <option selected>USD ($) - US Dollar</option>
                            <option>EUR (€) - Euro</option>
                            <option>GBP (£) - British Pound</option>
                            <option>CAD ($) - Canadian Dollar</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Timezone</label>
                        <select class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option selected>America/New_York (EST)</option>
                            <option>America/Chicago (CST)</option>
                            <option>America/Los_Angeles (PST)</option>
                            <option>Europe/London (GMT)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Default VAT / Sales Tax Rate (%)</label>
                        <input type="number" step="0.1" value="10.0" class="w-full text-xs border border-gray-300 rounded-lg p-2 font-mono">
                    </div>
                </div>
            </div>

            <!-- Client Booking Policies -->
            <div class="salon-card p-5 space-y-4">
                <h3 class="text-sm font-bold text-gray-900 tracking-tight">Public Online Portal Policies</h3>

                <div class="space-y-2">
                    <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-700">
                        <input type="checkbox" checked class="rounded text-navy">
                        <span>Allow clients to pick preferred stylist during online booking</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-700">
                        <input type="checkbox" checked class="rounded text-navy">
                        <span>Send automated SMS reminder 24 hours prior to appointment</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-700">
                        <input type="checkbox" checked class="rounded text-navy">
                        <span>Require card hold for high-value chemical or bridal services (>$150)</span>
                    </label>
                </div>
            </div>

        </div>

        <!-- Right 1 Col: Quick Links & Summary -->
        <div class="space-y-5">
            <div class="salon-card p-5 space-y-3">
                <h4 class="text-xs font-bold text-gray-700 uppercase tracking-wider">Public Portal Links</h4>
                <p class="text-xs text-gray-500">Share your booking URL with clients or embed it into your Instagram bio.</p>

                <div class="p-2.5 rounded bg-gray-50 border border-gray-200 font-mono text-xs text-gray-700 break-all">
                    {{ url('/booking') }}
                </div>

                <a href="{{ route('booking.index') }}" target="_blank" class="w-full btn-secondary text-xs justify-center">
                    Preview Public Portal ↗
                </a>
            </div>

            <div class="salon-card p-5 space-y-3">
                <h4 class="text-xs font-bold text-gray-700 uppercase tracking-wider">Advanced Configuration</h4>
                <p class="text-xs text-gray-500">Tenant-specific financial calculation rules and website branding settings.</p>
                <div class="space-y-2 pt-1">
                    <a href="{{ route('admin.finance-settings') }}" class="w-full btn-secondary text-xs justify-between flex items-center">
                        <span class="flex items-center gap-1.5 font-semibold text-navy">
                            <x-icon name="finance" class="w-3.5 h-3.5 text-navy" /> Finance Settings
                        </span>
                        <x-icon name="chevron-right" class="w-3 h-3 text-gray-400" />
                    </a>
                    <a href="{{ route('admin.website-settings') }}" class="w-full btn-secondary text-xs justify-between flex items-center">
                        <span class="flex items-center gap-1.5 font-semibold text-navy">
                            <x-icon name="globe" class="w-3.5 h-3.5 text-navy" /> Website Settings
                        </span>
                        <x-icon name="chevron-right" class="w-3 h-3 text-gray-400" />
                    </a>
                </div>
            </div>

            <div class="salon-card p-5 space-y-3">
                <h4 class="text-xs font-bold text-gray-700 uppercase tracking-wider">Telephony SIP Trunk</h4>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-gray-500">AI Phone Number:</span>
                    <strong class="font-mono text-gray-900">+1 (555) 111-2222</strong>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-gray-500">Telephony Status:</span>
                    <span class="text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">Connected</span>
                </div>
            </div>
        </div>

    </div>
</x-layouts.app>
