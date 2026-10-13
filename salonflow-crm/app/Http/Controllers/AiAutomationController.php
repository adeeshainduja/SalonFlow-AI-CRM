<?php

namespace App\Http\Controllers;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\IntegrationSetting;
use App\Models\Tenant;
use App\Models\WebhookEvent;
use App\Services\AiBusinessAssistantService;
use App\Services\AuditService;
use App\Services\BookingService;
use App\Services\DemoDataProvider;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AiAutomationController extends Controller
{
    protected function getContext(Request $request): array
    {
        $tenant = TenantContext::getTenant();

        if (!$tenant) {
            $tenantId = $request->query('tenant_id', 1);
            $tenant = Tenant::find($tenantId) ?? Tenant::first();
            if ($tenant) {
                TenantContext::setTenant($tenant);
            }
        }

        if ($tenant) {
            $currentTenant = [
                'id' => $tenant->id,
                'slug' => $tenant->name,
                'name' => $tenant->business_name,
                'domain' => $tenant->name . '.salonflow.io',
                'currency' => $tenant->currency === 'EUR' ? '€' : ($tenant->currency === 'GBP' ? '£' : '$'),
                'currency_code' => $tenant->currency,
                'timezone' => $tenant->timezone,
                'phone' => $tenant->phone ?? '+1 (555) 000-0000',
                'email' => $tenant->email,
                'address' => $tenant->address ?? '',
                'logo' => $tenant->logo ?? '/images/logo-alpha.png',
                'branches_count' => $tenant->branches()->count(),
                'status' => $tenant->status,
                'created_at' => $tenant->created_at->format('Y-m-d'),
            ];

            $branches = $tenant->branches()->get()->map(function ($b) {
                return [
                    'id' => $b->id,
                    'tenant_id' => $b->tenant_id,
                    'name' => $b->name,
                    'code' => 'BR-' . $b->id,
                    'address' => $b->address ?? '',
                    'phone' => $b->phone ?? '',
                    'email' => $b->email ?? '',
                    'is_main' => (bool) $b->is_main_branch,
                    'staff_count' => $b->staff()->count(),
                    'chairs' => 8,
                    'status' => $b->status,
                    'hours' => '08:30 AM - 08:30 PM',
                ];
            })->toArray();

            if (empty($branches)) {
                $branches = DemoDataProvider::getBranches($tenant->id);
            }
        } else {
            $currentTenant = DemoDataProvider::getCurrentTenant(1);
            $branches = DemoDataProvider::getBranches(1);
        }

        $activeBranchId = session('active_branch_id');
        $currentBranch = null;
        if ($activeBranchId) {
            foreach ($branches as $b) {
                if ($b['id'] == $activeBranchId) {
                    $currentBranch = $b;
                    break;
                }
            }
        }
        if (!$currentBranch) {
            $currentBranch = $branches[0] ?? ['id' => 1, 'name' => 'Main Branch'];
        }

        return compact('currentTenant', 'branches', 'currentBranch');
    }

    public function commandCenter(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $helaIntegration = IntegrationSetting::where('tenant_id', $tenantId)
            ->where('provider', 'hela_voice')
            ->first();

        $helaConnected = $helaIntegration && $helaIntegration->is_active;

        $aiData = DemoDataProvider::getAiAssistantData();
        $conversations = DemoDataProvider::getAiConversations();

        $agents = [
            [
                'name' => 'AI Voice Receptionist (Hela Voice)',
                'type' => 'Telephony Voice Inbound',
                'model' => 'Neural Ultra-Low-Latency TTS & STT',
                'status' => $helaConnected ? 'Online & Answering' : 'Configured (Standby Mode)',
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

        return view('ai.command-center', array_merge($ctx, compact('aiData', 'conversations', 'agents', 'helaConnected')));
    }

    public function receptionist(Request $request)
    {
        $ctx = $this->getContext($request);

        $settings = [
            'greeting' => 'Thank you for calling Salon Alpha Luxury Spa. I am your AI concierge. How may I pamper you today?',
            'voice' => 'Nova (Warm, Elegant & Professional)',
            'languages' => ['English (US)', 'Spanish', 'French'],
            'booking_policy' => 'Require card hold for appointments over $150. Same-day appointments permitted up to 1 hour before slot.',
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

    public function chat(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $result = AiBusinessAssistantService::processQuery($tenantId, $validated['message']);

        return response()->json([
            'success' => true,
            'tool_used' => $result['tool_used'],
            'reply' => $result['response'],
            'data' => $result['data'],
        ]);
    }

    public function callWebhook(Request $request)
    {
        $provider = $request->header('X-AI-Provider', 'hela_voice');
        $payload = $request->all();

        $tenantId = $request->input('tenant_id', 1);

        $event = WebhookEvent::create([
            'tenant_id' => $tenantId,
            'provider' => $provider,
            'event_name' => $request->input('event', 'call_completed'),
            'payload' => $payload,
            'status' => 'processed',
            'attempts' => 1,
            'processed_at' => now(),
        ]);

        // If caller requested booking via telephony AI
        if (!empty($payload['booking_request'])) {
            $customerPhone = $payload['caller_phone'] ?? '+15550001111';
            $customer = Customer::firstOrCreate(
                ['tenant_id' => $tenantId, 'phone' => $customerPhone],
                ['first_name' => $payload['caller_name'] ?? 'Caller', 'last_name' => 'Guest']
            );

            // Log AI conversation
            $conv = AiConversation::create([
                'tenant_id' => $tenantId,
                'customer_id' => $customer->id,
                'channel' => 'Voice Call',
                'session_id' => $payload['call_id'] ?? 'CALL-' . uniqid(),
                'status' => 'completed',
                'summary' => $payload['summary'] ?? 'Customer booked treatment via automated Hela Voice assistant.',
                'started_at' => now()->subMinutes(2),
                'ended_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'event_id' => $event->id,
            'status' => 'acknowledged',
        ]);
    }

    public function executeWorkflow(int $workflow, Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];

        AuditService::log(
            action: 'workflow_manually_triggered',
            entityType: 'AutomationWorkflow',
            entityId: $workflow,
            oldValues: null,
            newValues: ['workflow_id' => $workflow, 'triggered_by' => auth()->id() ?? 1],
            tenantId: $tenantId,
            userId: auth()->id()
        );

        return back()->with('success', "Workflow #{$workflow} triggered successfully across active subscribers.");
    }
}
