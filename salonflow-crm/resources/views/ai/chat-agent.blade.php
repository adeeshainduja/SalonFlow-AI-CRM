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
                <span class="text-[10px] bg-gray-100 text-gray-600 font-bold px-1.5 py-0.5 rounded border border-gray-200">Not Connected</span>
            </div>

            <div class="space-y-2">
                @forelse($conversations as $c)
                    <div class="p-3 rounded-lg border border-gray-200 bg-gray-50/70 hover:bg-gray-100 cursor-pointer transition-colors"
                         onclick="selectChatThread('{{ $c['customer_name'] ?? ($c['caller'] ?? 'Client') }}', '{{ $c['intent'] ?? 'General' }}')">
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-bold text-gray-900 truncate">{{ $c['customer_name'] ?? ($c['caller'] ?? 'Client') }}</span>
                            <span class="text-[10px] text-gray-400">{{ $c['created_at'] ?? ($c['time'] ?? 'Recent') }}</span>
                        </div>
                        <p class="text-[11px] text-gray-500 line-clamp-1">{{ $c['intent'] ?? 'Inquiry' }}</p>
                        <div class="mt-2 flex items-center justify-between">
                            <x-status-badge :status="$c['status']" />
                            <span class="text-[10px] font-mono text-indigo-700 font-semibold">{{ $c['channel'] }}</span>
                        </div>
                    </div>
                @empty
                    <div class="py-12 text-center text-gray-400 text-xs">
                        <x-icon name="chat" class="w-6 h-6 mx-auto mb-1 text-gray-300" />
                        <p class="font-medium text-gray-600">No active chat sessions</p>
                        <p class="text-[10px] text-gray-400 mt-0.5">Inbound website & messaging inquiries will appear here.</p>
                    </div>
                @endforelse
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
                        <h4 id="chat-active-name" class="font-bold text-gray-900 text-xs">AI Chatbot Test Console</h4>
                        <p id="chat-active-channel" class="text-[10px] text-gray-400">Website Widget • Inbound Client</p>
                    </div>
                </div>
                <button type="button" onclick="takeoverConversation()" class="btn-secondary text-xs text-amber-800">
                    Takeover as Human Agent
                </button>
            </div>

            <!-- Messages Window -->
            <div id="chat-messages-container" class="flex-1 overflow-y-auto py-4 space-y-3 text-xs pr-1">
                <div class="flex items-start gap-2 max-w-md">
                    <div class="w-6 h-6 rounded-full bg-navy text-white text-[10px] flex items-center justify-center shrink-0">AI</div>
                    <div class="p-3 bg-gray-100 rounded-xl rounded-tl-none text-gray-800">
                        Welcome to {{ $currentTenant['name'] }}! Telephony & AI messaging services are currently initialized in standby. Type a message below to test response generation.
                    </div>
                </div>
            </div>

            <!-- Input Bar -->
            <div class="pt-3 border-t border-gray-200 flex items-center gap-2">
                <input type="text" id="chat-input-field" placeholder="Type a message or test query and press Enter..."
                       onkeydown="if(event.key === 'Enter') sendChatMessage()"
                       class="flex-1 text-xs border border-gray-300 rounded-lg p-2.5 focus:ring-1 focus:ring-navy">
                <button type="button" onclick="sendChatMessage()" class="btn-primary text-xs px-4">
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

        function takeoverConversation() {
            window.showToast('Human agent takeover active for this session.', 'warning');
        }

        async function sendChatMessage() {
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

            try {
                const res = await fetch('{{ route('ai.chat') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ message: val })
                });
                const data = await res.json();
                container.innerHTML += `
                    <div class="flex items-start gap-2 max-w-md">
                        <div class="w-6 h-6 rounded-full bg-navy text-white text-[10px] flex items-center justify-center shrink-0">AI</div>
                        <div class="p-3 bg-gray-100 rounded-xl rounded-tl-none text-gray-800">
                            ${data.reply || 'Integration standby.'}
                        </div>
                    </div>
                `;
                container.scrollTop = container.scrollHeight;
            } catch (e) {
                container.innerHTML += `
                    <div class="flex items-start gap-2 max-w-md">
                        <div class="w-6 h-6 rounded-full bg-red-600 text-white text-[10px] flex items-center justify-center shrink-0">!</div>
                        <div class="p-3 bg-red-50 text-red-700 rounded-xl rounded-tl-none">
                            Connection timeout. AI backend offline or credentials missing.
                        </div>
                    </div>
                `;
            }
        }
    </script>
    @endpush
</x-layouts.app>
