<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">AI Voice Receptionist Configuration</x-slot>

    <x-page-header title="AI Voice Receptionist Settings" subtitle="Configure greeting voice tone, booking constraints, escalation rules, and salon knowledge base FAQs">
        <x-slot name="actions">
            <button type="button" onclick="window.showToast('Voice configuration saved & deployed to telephony SIP server!', 'success')" class="btn-primary text-xs">
                Save & Deploy AI Agent
            </button>
        </x-slot>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Left 2 Cols: Main Configuration Form -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Personality & Voice Setup -->
            <div class="salon-card p-5 space-y-4">
                <h3 class="text-sm font-bold text-gray-900 tracking-tight">Voice Persona & Speech Settings</h3>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Inbound Salon Greeting Prompt</label>
                    <textarea rows="2" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 focus:ring-1 focus:ring-navy">{{ $settings['greeting'] }}</textarea>
                    <p class="text-[11px] text-gray-400 mt-1">Spoken immediately when a customer dials your salon phone number.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Neural Voice Model</label>
                        <select class="w-full text-xs border border-gray-300 rounded-lg p-2 bg-white">
                            <option selected>Nova (Warm, Elegant & Professional)</option>
                            <option>Alloy (Modern, Crisp & Energetic)</option>
                            <option>Shimmer (Soft Luxury & Calm Spa)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Supported Spoken Languages</label>
                        <div class="flex items-center gap-1.5 flex-wrap pt-1 text-xs">
                            @foreach($settings['languages'] as $lang)
                                <span class="bg-indigo-50 text-indigo-700 font-semibold px-2 py-0.5 rounded border border-indigo-200 text-[11px]">
                                    {{ $lang }}
                                </span>
                            @endforeach
                            <button type="button" class="text-navy text-[11px] font-semibold hover:underline">+ Add</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Booking Rules & Policies -->
            <div class="salon-card p-5 space-y-4">
                <h3 class="text-sm font-bold text-gray-900 tracking-tight">Autonomous Booking Governance</h3>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Booking Policy Instruction</label>
                    <textarea rows="2" class="w-full text-xs border border-gray-300 rounded-lg p-2.5 focus:ring-1 focus:ring-navy">{{ $settings['booking_policy'] }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Minimum Buffer Between Bookings</label>
                        <input type="number" value="{{ $settings['max_buffer_minutes'] }}" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Live Human Escalation Phone</label>
                        <input type="text" value="{{ $settings['escalation_phone'] }}" class="w-full text-xs border border-gray-300 rounded-lg p-2">
                    </div>
                </div>
            </div>

            <!-- FAQ Knowledge Base Manager -->
            <div class="salon-card p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-900 tracking-tight">Salon FAQs & Knowledge Base ({{ count($faqs) }})</h3>
                    <button type="button" onclick="window.openModal('add-faq-modal')" class="btn-secondary text-xs">+ Add FAQ Rule</button>
                </div>

                <div class="space-y-2.5">
                    @foreach($faqs as $f)
                        <div class="p-3 bg-gray-50 rounded-lg border border-gray-200 text-xs">
                            <span class="font-bold text-gray-900 block mb-0.5">Q: {{ $f['question'] }}</span>
                            <p class="text-gray-600">A: {{ $f['answer'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>

        <!-- Right 1 Col: Test Voice Simulator Widget -->
        <div class="space-y-5">
            <div class="salon-card p-5 space-y-4 bg-indigo-50/30 border-indigo-200">
                <div class="flex items-center gap-2">
                    <x-icon name="phone" class="w-5 h-5 text-indigo-700" />
                    <h3 class="text-sm font-bold text-gray-900">Live Voice Tester</h3>
                </div>
                <p class="text-xs text-gray-600">Simulate a live phone conversation with your configured AI agent in real time.</p>

                <div class="p-3 bg-white rounded-lg border border-gray-200 space-y-2 text-xs">
                    <div class="flex items-center justify-between text-[11px] text-gray-500">
                        <span>Latency Benchmark:</span>
                        <span class="font-mono font-bold text-emerald-700">420ms</span>
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-gray-500">
                        <span>Voice Fidelity:</span>
                        <span class="font-mono font-bold text-indigo-700">24kHz HD Audio</span>
                    </div>
                </div>

                <button type="button" onclick="window.openModal('test-ai-agent-modal')" class="w-full btn-primary text-xs justify-center py-2.5">
                    Start Test Call 📞
                </button>
            </div>
        </div>

    </div>

    <!-- Add FAQ Modal -->
    <x-modal id="add-faq-modal" title="Add FAQ Knowledge Rule" maxWidth="max-w-md" subtitle="Teach your AI receptionist how to answer client inquiries">
        <form onsubmit="event.preventDefault(); window.closeModal('add-faq-modal'); window.showToast('FAQ knowledge snippet learned!', 'success');" class="space-y-3">
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Customer Question Pattern</label>
                <input type="text" placeholder="e.g. Can I bring my dog or child to the salon?" class="w-full text-xs border border-gray-300 rounded-lg p-2" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Approved Salon Policy Answer</label>
                <textarea rows="3" placeholder="Provide accurate salon response..." class="w-full text-xs border border-gray-300 rounded-lg p-2" required></textarea>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="window.closeModal('add-faq-modal')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs">Save FAQ</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
