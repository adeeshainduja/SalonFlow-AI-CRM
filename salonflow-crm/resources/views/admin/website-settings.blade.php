<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">Website & Booking Portal Settings</x-slot>

    <x-page-header title="Website Settings & Online Portal" subtitle="Configure your client booking website, public branding, custom domain, and customer scheduling policies">
        <x-slot name="actions">
            <a href="{{ $publicBookingUrl }}" target="_blank" rel="noopener noreferrer" class="btn-secondary text-xs flex items-center gap-1.5 shadow-sm">
                <x-icon name="external-link" class="w-3.5 h-3.5" />
                <span>Preview Client Portal</span>
            </a>
            <button type="submit" form="website-settings-form" class="btn-primary text-xs flex items-center gap-1.5 shadow-sm">
                <x-icon name="check" class="w-3.5 h-3.5" />
                <span>Save Website Settings</span>
            </button>
        </x-slot>
    </x-page-header>

    @if(session('success'))
        <div class="mb-5 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs px-4 py-3 rounded-xl flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 font-bold">&times;</button>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Left 2 Cols: Settings Form -->
        <div class="lg:col-span-2 space-y-6">
            <form id="website-settings-form" method="POST" action="{{ route('admin.website-settings.update') }}" class="space-y-6">
                @csrf

                <!-- Section 1: Public Identity & Custom Domain -->
                <div class="salon-card p-5 space-y-4">
                    <div class="flex items-center gap-2 border-b border-gray-100 pb-3">
                        <x-icon name="globe" class="w-4 h-4 text-navy" />
                        <h3 class="text-xs font-bold text-gray-900 uppercase tracking-wider">Public Website & Portal Identity</h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Booking Website Title *</label>
                            <input type="text" name="portal_title" value="{{ old('portal_title', $settings['portal_title'] ?? '') }}" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 focus:border-navy focus:outline-none" required>
                            <p class="text-[10px] text-gray-400 mt-1">Displayed in browser tab and hero header</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Hero Tagline</label>
                            <input type="text" name="hero_tagline" value="{{ old('hero_tagline', $settings['hero_tagline'] ?? '') }}" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 focus:border-navy focus:outline-none">
                            <p class="text-[10px] text-gray-400 mt-1">Subtitle displayed to visiting clients</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Platform Subdomain</label>
                            <input type="text" value="{{ $currentTenant['domain'] ?? ($tenant->name . '.salonflow.io') }}" disabled class="w-full text-xs border border-gray-200 rounded-lg p-2.5 bg-gray-50 text-gray-500 font-mono">
                            <p class="text-[10px] text-gray-400 mt-1">Managed automatically by SalonFlow SaaS</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Custom Website or Booking Domain URL (Optional)</label>
                            <input type="url" name="custom_website_url" placeholder="https://booking.yoursalon.com" value="{{ old('custom_website_url', $settings['custom_website_url'] ?? '') }}" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono focus:border-navy focus:outline-none">
                            <p class="text-[10px] text-gray-400 mt-1">Leave empty to use built-in portal URL</p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Announcement Banner Message</label>
                        <textarea name="announcement_banner" rows="2" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 focus:border-navy focus:outline-none">{{ old('announcement_banner', $settings['announcement_banner'] ?? '') }}</textarea>
                        <p class="text-[10px] text-gray-400 mt-0.5">High-visibility banner shown at the top of client booking page</p>
                    </div>
                </div>

                <!-- Section 2: Online Booking Rules & Policies -->
                <div class="salon-card p-5 space-y-4">
                    <div class="flex items-center gap-2 border-b border-gray-100 pb-3">
                        <x-icon name="calendar" class="w-4 h-4 text-emerald-600" />
                        <h3 class="text-xs font-bold text-gray-900 uppercase tracking-wider">Online Scheduling & Client Policies</h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Client Portal Status</label>
                            <select name="booking_enabled" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 focus:border-navy">
                                <option value="true" {{ ($settings['booking_enabled'] ?? 'true') === 'true' ? 'selected' : '' }}>Public Online Booking Active (Enabled)</option>
                                <option value="false" {{ ($settings['booking_enabled'] ?? 'true') === 'false' ? 'selected' : '' }}>Portal Paused (Maintenance Mode)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Stylist Preference Option</label>
                            <select name="allow_stylist_selection" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 focus:border-navy">
                                <option value="true" {{ ($settings['allow_stylist_selection'] ?? 'true') === 'true' ? 'selected' : '' }}>Allow clients to select specific stylist</option>
                                <option value="false" {{ ($settings['allow_stylist_selection'] ?? 'true') === 'false' ? 'selected' : '' }}>Auto-assign first available stylist</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Minimum Cancellation Notice (Hours)</label>
                            <input type="number" min="0" max="168" name="cancellation_notice_hours" value="{{ old('cancellation_notice_hours', $settings['cancellation_notice_hours'] ?? '24') }}" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono">
                            <p class="text-[10px] text-gray-400 mt-1">Minimum hours before appointment client can cancel online</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Primary Portal Accent Color</label>
                            <div class="flex items-center gap-2">
                                <input type="color" name="accent_color" value="{{ old('accent_color', $settings['accent_color'] ?? '#161E54') }}" class="h-9 w-12 rounded border border-gray-300 p-0.5 cursor-pointer">
                                <input type="text" value="{{ old('accent_color', $settings['accent_color'] ?? '#161E54') }}" disabled class="flex-1 text-xs border border-gray-200 rounded-lg p-2 bg-gray-50 font-mono text-gray-600">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 3: Public Contact Details -->
                <div class="salon-card p-5 space-y-4">
                    <div class="flex items-center gap-2 border-b border-gray-100 pb-3">
                        <x-icon name="phone" class="w-4 h-4 text-indigo-600" />
                        <h3 class="text-xs font-bold text-gray-900 uppercase tracking-wider">Public Support & Inquiry Channels</h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Public Reception Email</label>
                            <input type="email" name="contact_email" value="{{ old('contact_email', $settings['contact_email'] ?? '') }}" class="w-full text-xs border border-gray-300 rounded-lg p-2.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Public Front Desk Phone</label>
                            <input type="tel" name="contact_phone" value="{{ old('contact_phone', $settings['contact_phone'] ?? '') }}" class="w-full text-xs border border-gray-300 rounded-lg p-2.5">
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Right 1 Col: Live Preview & Quick Actions -->
        <div class="space-y-5">
            <div class="salon-card p-5 space-y-3 border-t-4 border-navy">
                <div class="flex items-center justify-between">
                    <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider">Active Client Portal</h4>
                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">LIVE</span>
                </div>
                <p class="text-xs text-gray-500">Your live client booking URL resolves automatically from this company's configuration.</p>

                <div class="p-2.5 rounded-lg bg-gray-50 border border-gray-200 font-mono text-xs text-navy font-semibold break-all">
                    {{ $publicBookingUrl }}
                </div>

                <div class="space-y-2 pt-1">
                    <a href="{{ $publicBookingUrl }}" target="_blank" rel="noopener noreferrer" class="w-full btn-primary text-xs justify-center flex items-center gap-2">
                        <x-icon name="external-link" class="w-3.5 h-3.5" />
                        <span>Open Booking Portal ↗</span>
                    </a>
                    <button type="button" onclick="navigator.clipboard.writeText('{{ $publicBookingUrl }}'); window.showToast('Portal link copied to clipboard!', 'info');" class="w-full btn-secondary text-xs justify-center flex items-center gap-2">
                        <span>Copy Link</span>
                    </button>
                </div>
            </div>

            <!-- Portal Features Checklist -->
            <div class="salon-card p-5 space-y-3">
                <h4 class="text-xs font-bold text-gray-700 uppercase tracking-wider">Included Portal Features</h4>
                <ul class="text-xs text-gray-600 space-y-2">
                    <li class="flex items-center gap-2">
                        <x-icon name="check" class="w-3.5 h-3.5 text-emerald-600" />
                        <span>Multi-branch scheduling & selection</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <x-icon name="check" class="w-3.5 h-3.5 text-emerald-600" />
                        <span>Real-time stylist calendar slots</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <x-icon name="check" class="w-3.5 h-3.5 text-emerald-600" />
                        <span>Instant SMS and email confirmations</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <x-icon name="check" class="w-3.5 h-3.5 text-emerald-600" />
                        <span>Isolated tenant catalog & prices</span>
                    </li>
                </ul>
            </div>
        </div>

    </div>
</x-layouts.app>
