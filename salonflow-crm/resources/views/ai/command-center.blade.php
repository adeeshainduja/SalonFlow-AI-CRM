<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">AI Command Center</x-slot>

    <x-page-header title="AI Command Center & Agent Fleet" subtitle="Unified intelligence management for autonomous voice telephony, web concierge, and omnichannel messaging">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('test-ai-agent-modal')" class="btn-primary text-xs">
                <x-icon name="sparkles" class="w-3.5 h-3.5" /> Test Voice AI Agent
            </button>
        </x-slot>
    </x-page-header>

    <!-- Top AI Fleet Status Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
        @foreach($agents as $ag)
            <div class="salon-card p-5 border-t-4 border-t-indigo-600 flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <div>
                            <h3 class="text-sm font-bold text-gray-900">{{ $ag['name'] }}</h3>
                            <span class="text-[11px] text-gray-500">{{ $ag['type'] }}</span>
                        </div>
                        <span class="text-[10px] font-mono bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded-full font-bold">
                            {{ $ag['status'] }}
                        </span>
                    </div>
                    <p class="text-[11px] text-gray-400 font-mono mb-3">{{ $ag['model'] }}</p>

                    <div class="grid grid-cols-3 gap-2 text-center text-xs py-3 border-t border-b border-gray-100">
                        <div class="bg-gray-50 p-2 rounded">
                            <span class="text-[10px] text-gray-400 block">Today's Traffic</span>
                            <span class="font-bold text-gray-900 font-mono">{{ $ag['calls_today'] }}</span>
                        </div>
                        <div class="bg-gray-50 p-2 rounded">
                            <span class="text-[10px] text-gray-400 block">Accuracy</span>
                            <span class="font-bold text-indigo-700 font-mono">{{ $ag['accuracy'] }}</span>
                        </div>
                        <div class="bg-gray-50 p-2 rounded">
                            <span class="text-[10px] text-gray-400 block">Deflection</span>
                            <span class="font-bold text-emerald-700 font-mono">{{ $ag['deflection_rate'] }}</span>
                        </div>
                    </div>
                </div>

                <div class="pt-3 flex items-center justify-between text-xs">
                    <span class="text-gray-400 text-[11px]">Avg Handle: <strong class="text-gray-700 font-mono">{{ $ag['avg_duration'] }}</strong></span>
                    <a href="{{ route('ai.receptionist') }}" class="text-navy font-semibold hover:underline">
                        Configure Agent →
                    </a>
                </div>
            </div>
        @endforeach
    </div>

    <!-- AI Telephony & Booking Performance Matrix -->
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 mb-6">
        <div class="salon-card p-4">
            <span class="text-xs font-semibold text-gray-500">Autonomous Calls Handled</span>
            <div class="text-2xl font-bold text-gray-900 font-mono mt-1">{{ $aiData['inbound_calls_today'] }} Calls</div>
            <span class="text-[11px] text-emerald-700 font-semibold mt-1 inline-block">{{ $aiData['resolution_rate'] }}% First-Contact Resolution</span>
        </div>
        <div class="salon-card p-4">
            <span class="text-xs font-semibold text-gray-500">Appointments Booked via AI</span>
            <div class="text-2xl font-bold text-indigo-700 font-mono mt-1">{{ $aiData['bookings_created'] }} Bookings</div>
            <span class="text-[11px] text-gray-500 mt-1 inline-block">Zero front-desk manual data entry</span>
        </div>
        <div class="salon-card p-4">
            <span class="text-xs font-semibold text-gray-500">After-Hours Calls Recovered</span>
            <div class="text-2xl font-bold text-emerald-700 font-mono mt-1">{{ $aiData['missed_calls_recovered'] }} Clients</div>
            <span class="text-[11px] text-emerald-600 font-semibold mt-1 inline-block">100% captured into calendar</span>
        </div>
        <div class="salon-card p-4">
            <span class="text-xs font-semibold text-gray-500">Estimated Labor Saved</span>
            <div class="text-2xl font-bold text-navy font-mono mt-1">{{ $aiData['estimated_savings'] }}</div>
            <span class="text-[11px] text-gray-400 mt-1 inline-block">5.4 hours front-desk call time</span>
        </div>
    </div>

    <!-- Live Telephony & Chat Feed -->
    <div class="salon-card overflow-hidden">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider">Live AI Telephony & Chat Transcripts</h3>
            <a href="{{ route('ai.conversations') }}" class="text-xs text-navy font-semibold hover:underline">Unified Inbox →</a>
        </div>
        <div class="divide-y divide-gray-100 text-xs">
            @foreach($conversations as $c)
                <div class="p-4 hover:bg-gray-50/75 transition-colors flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 flex items-center justify-center shrink-0">
                            <x-icon :name="$c['icon']" class="w-4 h-4" />
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-gray-900 text-sm">{{ $c['caller'] }}</span>
                                <span class="text-[11px] text-gray-400">• {{ $c['time'] }} ({{ $c['duration'] }})</span>
                            </div>
                            <p class="text-gray-600 mt-0.5"><strong>Intent:</strong> {{ $c['intent'] }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <x-status-badge :status="$c['status']" />
                        <span class="text-[11px] font-mono text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                            {{ $c['sentiment'] }}
                        </span>
                        <button type="button" onclick="previewTranscriptDemo({{ json_encode($c) }})" class="btn-secondary text-[11px] px-2.5 py-1">
                            Transcript →
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Transcript Inspector Modal -->
    <x-modal id="transcript-modal" title="Call & Chat Audio Transcript" maxWidth="max-w-lg" subtitle="Full neural speech-to-text dialogue audit">
        <div class="space-y-3 text-xs">
            <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg flex items-center justify-between">
                <div>
                    <h4 id="trans-caller" class="font-bold text-gray-900">Caller</h4>
                    <p id="trans-intent" class="text-gray-500">Service Inquiry</p>
                </div>
                <!-- Audio player mock -->
                <div class="flex items-center gap-2 bg-white px-3 py-1.5 rounded-full border border-gray-200">
                    <button type="button" onclick="window.showToast('Playing synthetic neural call audio...', 'info')" class="w-6 h-6 rounded-full bg-navy text-white flex items-center justify-center text-[10px]">
                        ▶
                    </button>
                    <span class="font-mono text-[10px] text-gray-500">0:42 / 2:18</span>
                </div>
            </div>

            <!-- Messages Stream -->
            <div id="trans-messages-box" class="space-y-2 max-h-72 overflow-y-auto p-1">
                <!-- Injected via JS -->
            </div>
        </div>
        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('transcript-modal')" class="btn-secondary text-xs">Close</button>
        </x-slot>
    </x-modal>

    <!-- Test Voice Agent Interactive Simulator Modal -->
    <x-modal id="test-ai-agent-modal" title="Test Voice AI Receptionist" maxWidth="max-w-md" subtitle="Live interactive demo phone simulation">
        <div class="space-y-4 text-xs text-center p-2">
            <div class="w-16 h-16 rounded-full bg-indigo-50 border-2 border-indigo-200 text-indigo-700 mx-auto flex items-center justify-center animate-pulse">
                <x-icon name="phone" class="w-8 h-8 text-indigo-600" />
            </div>
            <div>
                <h4 class="font-bold text-sm text-gray-900">Simulate Inbound Client Call</h4>
                <p class="text-gray-500 text-[11px] mt-1">Speak into your microphone or choose a customer query prompt.</p>
            </div>

            <div class="space-y-1.5 text-left">
                <button type="button" onclick="simulateCallTest('I need an emergency balayage appointment with Marcus today at 2 PM')"
                        class="w-full p-2.5 rounded-lg border border-gray-200 bg-gray-50 hover:bg-gray-100 text-left">
                    "I need an emergency balayage appointment with Marcus today at 2 PM"
                </button>
                <button type="button" onclick="simulateCallTest('Do you offer vegan facials and what is the pricing?')"
                        class="w-full p-2.5 rounded-lg border border-gray-200 bg-gray-50 hover:bg-gray-100 text-left">
                    "Do you offer vegan facials and what is the pricing?"
                </button>
            </div>

            <div id="sim-response-box" class="hidden p-3 rounded-lg bg-indigo-50 border border-indigo-200 text-left text-xs text-indigo-950 font-medium">
                <p id="sim-response-text"></p>
            </div>
        </div>
        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('test-ai-agent-modal')" class="btn-secondary text-xs">End Call</button>
        </x-slot>
    </x-modal>

    @push('scripts')
    <script>
        function previewTranscriptDemo(c) {
            document.getElementById('trans-caller').innerText = c.caller;
            document.getElementById('trans-intent').innerText = `Intent: ${c.intent}`;

            const box = document.getElementById('trans-messages-box');
            box.innerHTML = c.transcript.map(t => `
                <div class="p-2.5 rounded-lg ${t.speaker === 'AI' ? 'bg-indigo-50/70 border border-indigo-100 text-indigo-950' : 'bg-gray-50 border border-gray-200 text-gray-900'}">
                    <span class="font-bold text-[10px] uppercase tracking-wider block mb-0.5 ${t.speaker === 'AI' ? 'text-indigo-700' : 'text-gray-500'}">${t.speaker}:</span>
                    <p class="leading-relaxed">${t.text}</p>
                </div>
            `).join('');

            window.openModal('transcript-modal');
        }

        function simulateCallTest(prompt) {
            const box = document.getElementById('sim-response-box');
            const text = document.getElementById('sim-response-text');
            box.classList.remove('hidden');
            text.innerText = 'AI Concierge: "Hello! Marcus Vance has an opening for the Signature Balayage starting at 2:00 PM today. Shall I reserve that for you and text your confirmation code?"';
            window.showToast('AI synthesized response in 420ms', 'success');
        }
    </script>
    @endpush
</x-layouts.app>
