<x-layouts.app :currentTenant="$currentTenant" :currentBranch="$currentBranch">
    <x-slot name="title">AI Web & Messaging Chat Agent</x-slot>

    <x-page-header title="AI Omnichannel Chat Agent" subtitle="Automated web widget concierge, WhatsApp, Instagram DM, and SMS auto-booking">
        <x-slot name="actions">
            <button type="button" onclick="window.showToast('Chat agent widget synced with online booking engine!', 'success')" class="btn-primary text-xs">
                Sync Channels
            </button>
        </x-slot>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Left 4 Cols: Active Conversations Thread -->
        <div class="lg:col-span-4 salon-card p-4 space-y-3">
            <div class="flex items-center justify-between pb-2 border-b border-gray-100">
                <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider">Active Inbound Chats</h3>
                <span class="text-[10px] bg-emerald-50 text-emerald-700 font-bold px-1.5 py-0.2 rounded border border-emerald-200">Online</span>
            </div>

            <div class="space-y-2">
                @foreach($conversations as $c)
                    <div class="p-3 rounded-lg border border-gray-200 bg-gray-50/70 hover:bg-gray-100 cursor-pointer transition-colors"
                         onclick="selectChatThread('{{ $c['caller'] }}', '{{ $c['intent'] }}')">
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-bold text-gray-900 truncate">{{ $c['caller'] }}</span>
                            <span class="text-[10px] text-gray-400">{{ $c['time'] }}</span>
                        </div>
                        <p class="text-[11px] text-gray-500 line-clamp-1">{{ $c['intent'] }}</p>
                        <div class="mt-2 flex items-center justify-between">
                            <x-status-badge :status="$c['status']" />
                            <span class="text-[10px] font-mono text-indigo-700 font-semibold">{{ $c['channel'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Right 8 Cols: Interactive Chat Simulator & Thread -->
        <div class="lg:col-span-8 salon-card p-5 flex flex-col h-[520px]">
            <!-- Header -->
            <div class="pb-3 border-b border-gray-200 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center font-bold text-xs">
                        AI
                    </div>
                    <div>
                        <h4 id="chat-active-name" class="font-bold text-gray-900 text-xs">Emily Zhang</h4>
                        <p id="chat-active-channel" class="text-[10px] text-gray-400">Website Widget • Inbound Client</p>
                    </div>
                </div>
                <button type="button" onclick="takeoverHumanDemo()" class="btn-secondary text-xs text-amber-800">
                    Takeover as Human Agent
                </button>
            </div>

            <!-- Messages Window -->
            <div id="chat-messages-container" class="flex-1 overflow-y-auto py-4 space-y-3 text-xs pr-1">
                <div class="flex items-start gap-2 max-w-md">
                    <div class="w-6 h-6 rounded-full bg-navy text-white text-[10px] flex items-center justify-center shrink-0">AI</div>
                    <div class="p-3 bg-gray-100 rounded-xl rounded-tl-none text-gray-800">
                        Hello Emily! Welcome to Salon Alpha. I am your concierge. How can I assist your beauty routine today?
                    </div>
                </div>

                <div class="flex items-start gap-2 max-w-md ml-auto justify-end">
                    <div class="p-3 bg-navy text-white rounded-xl rounded-tr-none">
                        Does the 24K Gold Cellular Anti-Aging Facial include extractions and LED canopy therapy?
                    </div>
                </div>

                <div class="flex items-start gap-2 max-w-md">
                    <div class="w-6 h-6 rounded-full bg-navy text-white text-[10px] flex items-center justify-center shrink-0">AI</div>
                    <div class="p-3 bg-gray-100 rounded-xl rounded-tl-none text-gray-800">
                        Yes! It includes deep ultrasonic cleansing, gentle extractions, pure micronized gold sheets, lymphatic drainage, and customized medical-grade LED canopy therapy. Would you like me to book this for you today at 1:00 PM with Chloe Bennett?
                    </div>
                </div>
            </div>

            <!-- Input Bar -->
            <div class="pt-3 border-t border-gray-200 flex items-center gap-2">
                <input type="text" id="chat-input-field" placeholder="Type a demo customer reply or press Enter..."
                       onkeydown="if(event.key === 'Enter') sendDemoChatMessage()"
                       class="flex-1 text-xs border border-gray-300 rounded-lg p-2.5 focus:ring-1 focus:ring-navy">
                <button type="button" onclick="sendDemoChatMessage()" class="btn-primary text-xs px-4">
                    Send
                </button>
            </div>
        </div>

    </div>

    @push('scripts')
    <script>
        function selectChatThread(name, intent) {
            document.getElementById('chat-active-name').innerText = name;
            document.getElementById('chat-active-channel').innerText = intent;
            window.showToast(`Switched active chat to ${name}`, 'info', 1000);
        }

        function takeoverHumanDemo() {
            window.showToast('AI paused: You have taken over live conversation as Front Desk Manager.', 'warning');
        }

        function sendDemoChatMessage() {
            const input = document.getElementById('chat-input-field');
            const val = input.value.trim();
            if (!val) return;

            const container = document.getElementById('chat-messages-container');
            container.innerHTML += `
                <div class="flex items-start gap-2 max-w-md ml-auto justify-end">
                    <div class="p-3 bg-navy text-white rounded-xl rounded-tr-none">
                        ${val}
                    </div>
                </div>
            `;
            input.value = '';
            container.scrollTop = container.scrollHeight;

            // AI response delay
            setTimeout(() => {
                container.innerHTML += `
                    <div class="flex items-start gap-2 max-w-md">
                        <div class="w-6 h-6 rounded-full bg-navy text-white text-[10px] flex items-center justify-center shrink-0">AI</div>
                        <div class="p-3 bg-gray-100 rounded-xl rounded-tl-none text-gray-800">
                            I understand! I have reserved that time on the salon calendar and sent a confirmation SMS with directions to your phone. Let me know if you need anything else!
                        </div>
                    </div>
                `;
                container.scrollTop = container.scrollHeight;
            }, 600);
        }
    </script>
    @endpush
</x-layouts.app>
