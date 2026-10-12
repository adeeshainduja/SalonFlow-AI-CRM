<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">AI Voice Call Agent Logs</x-slot>

    <x-page-header title="Telephony Voice Calls & Logs" subtitle="Audio recordings, AI speech-to-text transcripts, and intent classifications">
        <x-slot name="actions">
            <button type="button" onclick="window.openModal('test-ai-agent-modal')" class="btn-primary text-xs">
                <x-icon name="phone" class="w-3.5 h-3.5" /> Launch Call Simulator
            </button>
        </x-slot>
    </x-page-header>

    <div class="salon-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 border-b border-gray-200 text-gray-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="px-5 py-3.5">Caller / Phone</th>
                        <th class="px-5 py-3.5">Call Timestamp</th>
                        <th class="px-5 py-3.5">Duration</th>
                        <th class="px-5 py-3.5">Primary Intent</th>
                        <th class="px-5 py-3.5">Sentiment Score</th>
                        <th class="px-5 py-3.5">Outcome</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    @foreach($conversations as $call)
                        <tr class="hover:bg-gray-50/75 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap font-bold text-gray-900">
                                {{ $call['caller'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-500 text-[11px]">
                                {{ $call['time'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-gray-800">
                                {{ $call['duration'] }}
                            </td>
                            <td class="px-5 py-3.5 text-gray-700 font-medium">
                                {{ $call['intent'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-emerald-700 font-bold">
                                {{ $call['sentiment'] }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$call['status']" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1">
                                <button type="button" onclick="previewCallAudio('{{ $call['caller'] }}')" class="btn-secondary text-[11px] px-2.5 py-1">
                                    ▶ Audio & Transcript
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Call Audio Player Modal -->
    <x-modal id="call-audio-modal" title="Call Audio Recording & Transcript" maxWidth="max-w-md" subtitle="Full audio playback with stereo neural voice separation">
        <div class="space-y-4 text-xs">
            <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg space-y-2">
                <span class="text-gray-500 font-semibold" id="audio-caller-title">Caller: +1 555-892-1201</span>
                <!-- Audio Waveform player -->
                <div class="flex items-center gap-2 pt-1">
                    <button type="button" onclick="window.showToast('Playing synthetic neural voice audio...', 'info')" class="w-8 h-8 rounded-full bg-navy text-white flex items-center justify-center font-bold">
                        ▶
                    </button>
                    <div class="flex-1 bg-gray-200 h-2 rounded-full overflow-hidden">
                        <div class="bg-indigo-600 h-2 w-1/3 rounded-full"></div>
                    </div>
                    <span class="font-mono text-[10px] text-gray-500">0:45 / 2:18</span>
                </div>
            </div>
            <p class="text-gray-600 leading-relaxed text-[11px]">
                "Good morning! Thank you for calling Salon Alpha Luxury Spa. I am your AI concierge. Marcus Vance has availability starting at 10:00 AM for the Signature Balayage & Gloss..."
            </p>
        </div>
        <x-slot name="footer">
            <button type="button" onclick="window.closeModal('call-audio-modal')" class="btn-secondary text-xs">Close</button>
        </x-slot>
    </x-modal>

    @push('scripts')
    <script>
        function previewCallAudio(caller) {
            document.getElementById('audio-caller-title').innerText = caller;
            window.openModal('call-audio-modal');
        }
    </script>
    @endpush
</x-layouts.app>
