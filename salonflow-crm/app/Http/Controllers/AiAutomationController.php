<?php

namespace App\Http\Controllers;

use App\Services\DemoDataProvider;
use Illuminate\Http\Request;

class AiAutomationController extends Controller
{
    protected function getContext(Request $request): array
    {
        $tenantId = $request->query('tenant_id', 1);
        $currentTenant = DemoDataProvider::getCurrentTenant($tenantId);
        $branches = DemoDataProvider::getBranches($currentTenant['id']);
        $currentBranch = $branches[0];

        return compact('currentTenant', 'branches', 'currentBranch');
    }

    public function commandCenter(Request $request)
    {
        $ctx = $this->getContext($request);
        $aiData = DemoDataProvider::getAiAssistantData();
        $conversations = DemoDataProvider::getAiConversations();

        $agents = [
            [
                'name' => 'AI Voice Receptionist',
                'type' => 'Telephony Voice Inbound',
                'model' => 'Neural Ultra-Low-Latency TTS & STT',
                'status' => 'Online & Answering',
                'calls_today' => 42,
                'accuracy' => '98.2%',
                'avg_duration' => '1m 45s',
                'deflection_rate' => '92.8%',
            ],
            [
                'name' => 'AI Web Concierge',
                'type' => 'Website & Booking Widget',
                'model' => 'SalonFlow Smart Reasoning v3',
                'status' => 'Online & Active',
                'calls_today' => 64,
                'accuracy' => '99.1%',
                'avg_duration' => '45s',
                'deflection_rate' => '94.5%',
            ],
            [
                'name' => 'AI WhatsApp & SMS Agent',
                'type' => 'Omnichannel Messaging',
                'model' => 'SalonFlow Conversational v2',
                'status' => 'Online & Active',
                'calls_today' => 28,
                'accuracy' => '97.5%',
                'avg_duration' => '30s',
                'deflection_rate' => '89.2%',
            ],
        ];

        return view('ai.command-center', array_merge($ctx, compact('aiData', 'conversations', 'agents')));
    }

    public function receptionist(Request $request)
    {
        $ctx = $this->getContext($request);

        $settings = [
            'greeting' => 'Thank you for calling Salon Alpha Luxury Spa. I am your AI concierge. How may I pamper you today?',
            'voice' => 'Nova (Warm, Elegant & Professional)',
            'languages' => ['English (US)', 'Spanish', 'French'],
            'booking_policy' => 'Require credit card hold for appointments over $150. Same-day appointments permitted up to 1 hour before slot.',
            'max_buffer_minutes' => 15,
            'escalation_phone' => '+1 (555) 111-2222 (Front Desk Manager)',
        ];

        $faqs = [
            ['question' => 'What is your cancellation policy?', 'answer' => 'We kindly request at least 24 hours notice. Cancellations with less than 24h notice may incur a 50% reservation fee.'],
            ['question' => 'Is parking available at the Downtown branch?', 'answer' => 'Yes, complimentary valet parking is provided for appointments exceeding 60 minutes in our Glamour Blvd garage.'],
            ['question' => 'Do you use organic and cruelty-free hair products?', 'answer' => 'All our hair and facial products are 100% cruelty-free, formaldehyde-free, and certified organic.'],
        ];

        return view('ai.receptionist', array_merge($ctx, compact('settings', 'faqs')));
    }

    public function callAgent(Request $request)
    {
        $ctx = $this->getContext($request);
        $conversations = array_filter(DemoDataProvider::getAiConversations(), fn($c) => $c['channel'] === 'Voice Call');

        return view('ai.call-agent', array_merge($ctx, compact('conversations')));
    }

    public function chatAgent(Request $request)
    {
        $ctx = $this->getContext($request);
        $conversations = array_filter(DemoDataProvider::getAiConversations(), fn($c) => in_array($c['channel'], ['Web Chat', 'WhatsApp']));

        return view('ai.chat-agent', array_merge($ctx, compact('conversations')));
    }

    public function conversations(Request $request)
    {
        $ctx = $this->getContext($request);
        $conversations = DemoDataProvider::getAiConversations();

        return view('ai.conversations', array_merge($ctx, compact('conversations')));
    }

    public function workflows(Request $request)
    {
        $ctx = $this->getContext($request);

        $workflows = [
            [
                'id' => 1,
                'name' => 'Automated Appointment Reminder (24h Before)',
                'trigger' => '24 hours prior to scheduled appointment start',
                'conditions' => 'Appointment status == "Confirmed"',
                'actions' => 'Send personalized SMS + WhatsApp with confirmation link & map directions',
                'executions_count' => 142,
                'status' => 'Active',
            ],
            [
                'id' => 2,
                'name' => 'Post-Treatment Review & Care Guide Follow-up',
                'trigger' => '3 hours after appointment status set to "Completed"',
                'conditions' => 'First-time service or VIP customer',
                'actions' => 'Send SMS with product aftercare tips & Google Review feedback link',
                'executions_count' => 89,
                'status' => 'Active',
            ],
            [
                'id' => 3,
                'name' => 'Abandoned Online Booking Recovery',
                'trigger' => 'Customer leaves booking funnel at step 4 without confirmation',
                'conditions' => 'Phone or email captured in form',
                'actions' => 'Wait 30 minutes; send friendly reminder with preserved slot hold for 2 hours',
                'executions_count' => 34,
                'status' => 'Active',
            ],
            [
                'id' => 4,
                'name' => 'Client Birthday VIP Surprise Voucher',
                'trigger' => '7 days before customer registered birth date',
                'conditions' => 'Customer loyalty points > 100',
                'actions' => 'Generate unique $25 treatment voucher valid during birthday month',
                'executions_count' => 21,
                'status' => 'Active',
            ],
        ];

        return view('ai.workflows', array_merge($ctx, compact('workflows')));
    }
}
