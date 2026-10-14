<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">API Integration Credentials</x-slot>

    <x-page-header title="API Integrations & External Website Keys" subtitle="Generate and manage secure REST API tokens for your salon website, mobile apps, and authorized third parties">
        <x-slot name="actions">
            <a href="{{ route('marketing.reviews') }}" class="btn-secondary text-xs flex items-center gap-1.5">
                <x-icon name="arrow-left" class="w-3.5 h-3.5" /> Back to Reviews
            </a>
            <button type="button" onclick="document.getElementById('new-credential-modal').classList.remove('hidden')" class="btn-primary text-xs flex items-center gap-1.5" style="background-color: #0B1849;">
                <x-icon name="plus" class="w-3.5 h-3.5" /> Create New API Key
            </button>
        </x-slot>
    </x-page-header>

    @if(session('new_token'))
        <div class="mb-6 p-5 bg-amber-50 border-2 border-amber-300 rounded-xl space-y-2">
            <div class="flex items-center gap-2 text-amber-900 font-bold text-sm">
                <x-icon name="key" class="w-5 h-5 text-amber-600" />
                API Token Created Successfully! Copy this token now.
            </div>
            <p class="text-xs text-amber-800">
                For security reasons, this secret token will <strong>never be shown again</strong>. Store it safely in your website's backend or environment configuration.
            </p>
            <div class="p-3 bg-white border border-amber-200 rounded-lg flex items-center justify-between font-mono text-xs text-navy font-bold">
                <span class="break-all">{{ session('new_token') }}</span>
                <button type="button" onclick="navigator.clipboard.writeText('{{ session('new_token') }}'); window.showToast('Token copied to clipboard!', 'success')" class="btn-secondary text-xs px-3 py-1">
                    Copy
                </button>
            </div>
        </div>
    @endif

    @if(session('success'))
        <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-xl font-medium flex items-center gap-2">
            <x-icon name="check-circle" class="w-4 h-4 text-emerald-600" />
            {{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Left 2 Cols: Active Credentials Table -->
        <div class="lg:col-span-2 space-y-6">
            <div class="salon-card p-6 bg-white border border-gray-200">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-sm text-gray-900">Active API Keys</h3>
                    <span class="text-xs text-gray-400">{{ $credentials->count() }} credentials registered</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-gray-200 bg-gray-50/50 text-gray-500 font-semibold text-[11px]">
                                <th class="p-3">Application Name</th>
                                <th class="p-3">Client ID</th>
                                <th class="p-3">Scopes Granted</th>
                                <th class="p-3">Rate Limit</th>
                                <th class="p-3">Last Active</th>
                                <th class="p-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($credentials as $cred)
                                <tr class="hover:bg-gray-50/50">
                                    <td class="p-3 font-bold text-gray-900">{{ $cred->name }}</td>
                                    <td class="p-3 font-mono text-[11px] text-gray-600">{{ $cred->client_id }}</td>
                                    <td class="p-3">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($cred->scopes as $sc)
                                                <span class="px-1.5 py-0.2 rounded text-[10px] font-mono bg-indigo-50 text-indigo-700 border border-indigo-100">
                                                    {{ $sc }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="p-3 font-mono text-[11px] text-gray-600">{{ $cred->rate_limit_per_minute }}/min</td>
                                    <td class="p-3 text-gray-400 text-[11px]">{{ $cred->last_used_at ? $cred->last_used_at->diffForHumans() : 'Never' }}</td>
                                    <td class="p-3 text-right">
                                        <form action="{{ route('settings.api-credentials.destroy', $cred->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to revoke this API credential? Connected applications will immediately lose access.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-800 font-semibold text-[11px]">Revoke</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="p-8 text-center text-gray-400">
                                        No API credentials created yet. Click "Create New API Key" to connect external systems.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent API Access Logs -->
            <div class="salon-card p-6 bg-white border border-gray-200">
                <h3 class="font-bold text-sm text-gray-900 mb-3">Live API Access Logs (Last 15 Requests)</h3>
                <div class="overflow-x-auto font-mono text-[11px]">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 bg-gray-50 text-gray-500 text-[10px]">
                                <th class="p-2">Timestamp</th>
                                <th class="p-2">Method</th>
                                <th class="p-2">Endpoint</th>
                                <th class="p-2">Status</th>
                                <th class="p-2">IP Address</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($recentLogs as $log)
                                <tr>
                                    <td class="p-2 text-gray-400">{{ $log->created_at->format('H:i:s') }}</td>
                                    <td class="p-2 font-bold {{ $log->method === 'GET' ? 'text-blue-600' : 'text-emerald-600' }}">{{ $log->method }}</td>
                                    <td class="p-2 text-gray-800">{{ $log->endpoint }}</td>
                                    <td class="p-2 font-bold {{ $log->response_code == 200 || $log->response_code == 201 ? 'text-emerald-600' : 'text-red-600' }}">
                                        {{ $log->response_code }}
                                    </td>
                                    <td class="p-2 text-gray-500">{{ $log->ip_address }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-4 text-center text-gray-400 font-sans text-xs">
                                        No API requests logged yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right Col: API Documentation & Quick Guide -->
        <div class="space-y-6">
            <div class="salon-card p-6 bg-white border border-gray-200 space-y-4 text-xs">
                <h3 class="font-bold text-sm text-gray-900 flex items-center gap-2">
                    <x-icon name="document-text" class="w-4 h-4 text-indigo-600" />
                    Quick API Endpoints
                </h3>

                <div class="space-y-3 font-mono text-[11px]">
                    <div class="p-2.5 bg-gray-50 rounded-lg border border-gray-200">
                        <span class="text-blue-600 font-bold block">GET /api/v1/public/salons/{slug}/services</span>
                        <span class="text-[10px] text-gray-500 font-sans block mt-0.5">Fetch public service catalog and prices</span>
                    </div>

                    <div class="p-2.5 bg-gray-50 rounded-lg border border-gray-200">
                        <span class="text-blue-600 font-bold block">GET /api/v1/public/salons/{slug}/staff</span>
                        <span class="text-[10px] text-gray-500 font-sans block mt-0.5">Fetch staff roster and dynamic star ratings</span>
                    </div>

                    <div class="p-2.5 bg-gray-50 rounded-lg border border-gray-200">
                        <span class="text-blue-600 font-bold block">GET /api/v1/public/salons/{slug}/reviews</span>
                        <span class="text-[10px] text-gray-500 font-sans block mt-0.5">Fetch approved public client feedback</span>
                    </div>

                    <div class="p-2.5 bg-gray-50 rounded-lg border border-gray-200">
                        <span class="text-emerald-700 font-bold block">GET /api/v1/integrations/clients</span>
                        <span class="text-[10px] text-gray-500 font-sans block mt-0.5">Requires 'customers:read' bearer token</span>
                    </div>
                </div>

                <div class="p-3 bg-indigo-50 border border-indigo-100 rounded-xl text-[11px] text-indigo-900 leading-relaxed font-sans">
                    <strong>Header Authentication:</strong><br>
                    Send your secret token via HTTP header:<br>
                    <code class="font-mono text-[10px] bg-white px-1.5 py-0.5 rounded border border-indigo-200 mt-1 inline-block">Authorization: Bearer sf_sec_...</code>
                </div>
            </div>
        </div>

    </div>

    <!-- Create API Credential Modal -->
    <div id="new-credential-modal" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-gray-200">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <h3 class="text-base font-bold text-gray-900">Create New API Key</h3>
                <button type="button" onclick="document.getElementById('new-credential-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-lg">✕</button>
            </div>

            <form action="{{ route('settings.api-credentials.store') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-gray-700 mb-1">Application Name / Integration</label>
                    <input type="text" name="name" placeholder="e.g. Salon Website / WordPress / Mobile App" class="w-full text-xs border border-gray-300 rounded-lg p-2.5" required>
                </div>

                <div>
                    <label class="block font-semibold text-gray-700 mb-1.5">Permitted Access Scopes</label>
                    <div class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
                        @foreach($availableScopes as $scopeKey => $scopeLabel)
                            <label class="p-2 border border-gray-200 rounded-lg flex items-center gap-2.5 cursor-pointer hover:bg-gray-50">
                                <input type="checkbox" name="scopes[]" value="{{ $scopeKey }}" {{ in_array($scopeKey, ['salon:read', 'services:read', 'staff:read', 'reviews:read']) ? 'checked' : '' }} class="rounded text-navy">
                                <div>
                                    <span class="font-mono font-bold text-gray-900 block text-[11px]">{{ $scopeKey }}</span>
                                    <span class="text-gray-500 text-[10px] block">{{ $scopeLabel }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">Rate Limit (req/min)</label>
                        <input type="number" name="rate_limit_per_minute" value="60" min="10" max="300" class="w-full text-xs border border-gray-300 rounded-lg p-2.5">
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-700 mb-1">CORS Origins (Optional)</label>
                        <input type="text" name="allowed_origins" placeholder="https://example.com" class="w-full text-xs border border-gray-300 rounded-lg p-2.5">
                    </div>
                </div>

                <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                    <button type="button" onclick="document.getElementById('new-credential-modal').classList.add('hidden')" class="btn-secondary text-xs px-4 py-2">
                        Cancel
                    </button>
                    <button type="submit" class="btn-primary text-xs px-5 py-2 font-bold" style="background-color: #0B1849;">
                        Generate Token
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>
