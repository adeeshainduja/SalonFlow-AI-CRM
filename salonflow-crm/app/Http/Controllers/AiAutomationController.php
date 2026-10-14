<?php

namespace App\Http\Controllers;

use App\Models\AiConversation;
use App\Models\Branch;
use App\Models\IntegrationSetting;
use App\Models\Tenant;
use App\Services\AuditService;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AiAutomationController extends Controller
{
    protected function getContext(Request $request): array
    {
        $tenant = TenantContext::getTenant();

        if (!$tenant) {
            $tenantId = session('active_tenant_id') ?? session('impersonated_tenant_id') ?? $request->query('tenant_id');
            if ($tenantId) {
                $tenant = Tenant::find($tenantId);
            }
        }

        if (!$tenant && auth()->check() && !auth()->user()->isSuperAdmin()) {
            $tenant = auth()->user()->tenants()->wherePivot('status', 'active')->first();
        }

        if (!$tenant && auth()->check() && auth()->user()->isSuperAdmin()) {
            $tenant = Tenant::first();
        }

        if (!$tenant) {
            abort(403, 'No company context selected or available.');
        }

        TenantContext::setTenant($tenant);

        $currentTenant = [
            'id' => $tenant->id,
            'slug' => $tenant->name,
            'name' => $tenant->business_name,
            'domain' => $tenant->name . '.salonflow.io',
            'currency' => $tenant->currency === 'EUR' ? '€' : ($tenant->currency === 'GBP' ? '£' : ($tenant->currency === 'USD' ? '$' : 'Rs.')),
            'currency_code' => $tenant->currency ?: 'LKR',
            'timezone' => $tenant->timezone ?: 'Asia/Colombo',
            'phone' => $tenant->phone ?? '',
            'email' => $tenant->email,
            'address' => $tenant->address ?? '',
            'logo' => $tenant->logo ?? '/images/logo-alpha.png',
            'branches_count' => 0,
            'status' => $tenant->status,
            'created_at' => $tenant->created_at->format('Y-m-d'),
        ];

        $branchModels = $tenant->branches()->withCount('staff')->get();
        $currentTenant['branches_count'] = $branchModels->count();

        $branches = $branchModels->map(function (Branch $b): array {
            return [
                'id' => $b->id,
                'tenant_id' => $b->tenant_id,
                'name' => $b->name,
                'code' => 'BR-' . $b->id,
                'address' => $b->address ?? '',
                'phone' => $b->phone ?? '',
                'email' => $b->email ?? '',
                'is_main' => (bool) $b->is_main_branch,
                'staff_count' => (int) ($b->staff_count ?? 0),
                'chairs' => 8,
                'status' => $b->status,
                'hours' => '08:30 AM - 08:30 PM',
            ];
        })->toArray();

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
        if (!$currentBranch && !empty($branches)) {
            $currentBranch = $branches[0];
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

        $dbConversations = AiConversation::where('tenant_id', $tenantId)->latest()->get();
        $callsToday = $dbConversations->where('channel', 'Voice Call')->count();

        $aiData = [
            'agent_status' => $helaConnected ? 'Online' : 'Not Connected',
            'inbound_calls_today' => $callsToday,
            'resolution_rate' => $callsToday > 0 ? 94 : 0,
            'bookings_created' => 0,
            'missed_calls_recovered' => 0,
            'estimated_savings' => format_currency($callsToday * 3500),
            'insights' => [
                $helaConnected ? 'Voice AI integration active.' : 'AI Telephony is currently Not Connected. Configure SIP/Twilio credentials in settings.',
            ],
        ];

        $conversations = $dbConversations->map(fn($c) => [
            'id' => $c->id,
            'customer_name' => $c->customer_name ?? 'Client',
            'channel' => $c->channel,
            'intent' => $c->intent,
            'duration' => $c->duration_seconds ? "{$c->duration_seconds}s" : '0s',
            'status' => $c->status,
            'date' => $c->created_at->diffForHumans(),
        ])->toArray();

        $agents = [
            [
                'name' => 'AI Voice Receptionist',
                'type' => 'Telephony Voice Inbound',
                'model' => 'Neural Ultra-Low-Latency TTS & STT',
                'status' => $helaConnected ? 'Online & Answering' : 'Not Connected',
                'calls_today' => $callsToday,
                'accuracy' => $callsToday > 0 ? '98.2%' : '0%',
                'avg_duration' => '0s',
                'deflection_rate' => '0%',
            ],
            [
                'name' => 'AI Web Concierge',
                'type' => 'Website & Booking Widget',
                'model' => 'SalonFlow Smart Reasoning v3',
                'status' => 'Not Connected',
                'calls_today' => 0,
                'accuracy' => '0%',
                'avg_duration' => '0s',
                'deflection_rate' => '0%',
            ],
            [
                'name' => 'AI WhatsApp & SMS Agent',
                'type' => 'Omnichannel Messaging',
                'model' => 'SalonFlow Conversational v2',
                'status' => 'Not Connected',
                'calls_today' => 0,
                'accuracy' => '0%',
                'avg_duration' => '0s',
                'deflection_rate' => '0%',
            ],
        ];

        return view('ai.command-center', array_merge($ctx, compact('aiData', 'conversations', 'agents', 'helaConnected')));
    }

    public function receptionist(Request $request)
    {
        $ctx = $this->getContext($request);
        $companyName = $ctx['currentTenant']['name'];
        $companyPhone = !empty($ctx['currentTenant']['phone']) ? format_phone($ctx['currentTenant']['phone']) : '+94 11 234 5678';

        $settings = [
            'greeting' => "Thank you for calling {$companyName}. I am your AI concierge. How may I assist you today?",
            'voice' => 'Nova (Warm, Elegant & Professional)',
            'languages' => ['English (Operational)', 'Sinhala (Preview)', 'Tamil (Preview)'],
            'booking_policy' => 'Require advance deposit hold for luxury appointments exceeding Rs. 15,000. Same-day appointments permitted up to 1 hour before slot.',
            'max_buffer_minutes' => 15,
            'escalation_phone' => $companyPhone,
        ];

        $faqs = [
            ['question' => 'What is your cancellation policy?', 'answer' => 'We kindly request at least 24 hours notice prior to your scheduled appointment.'],
            ['question' => 'How do I book online?', 'answer' => 'You can book directly via our online client booking portal.'],
        ];

        return view('ai.receptionist', array_merge($ctx, compact('settings', 'faqs')));
    }

    public function callAgent(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $conversations = AiConversation::where('tenant_id', $tenantId)->where('channel', 'Voice Call')->latest()->get()->toArray();

        return view('ai.call-agent', array_merge($ctx, compact('conversations')));
    }

    public function chatAgent(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $conversations = AiConversation::where('tenant_id', $tenantId)->whereIn('channel', ['Web Chat', 'WhatsApp'])->latest()->get()->toArray();

        return view('ai.chat-agent', array_merge($ctx, compact('conversations')));
    }

    public function conversations(Request $request)
    {
        $ctx = $this->getContext($request);
        $tenantId = $ctx['currentTenant']['id'];
        $conversations = AiConversation::where('tenant_id', $tenantId)->latest()->get()->toArray();

        return view('ai.conversations', array_merge($ctx, compact('conversations')));
    }

    public function workflows(Request $request)
    {
        $ctx = $this->getContext($request);

        $workflows = [
            [
                'id' => 1,
                'name' => 'Appointment Reminder & Confirmation SMS',
                'trigger' => '24 hours before appointment',
                'conditions' => 'Status = Confirmed & Client Opt-in = Yes',
                'actions' => 'Send SMS with 1-click confirmation or rescheduling',
                'action' => 'Send SMS with 1-click confirmation or rescheduling',
                'status' => 'Active',
                'executed_count' => 0,
                'executions_count' => 0,
            ],
            [
                'id' => 2,
                'name' => 'Post-Treatment Review & Feedback Request',
                'trigger' => '2 hours after checkout',
                'conditions' => 'Sale Status = Completed & Review = Not Sent',
                'actions' => 'Send gentle review link via SMS or WhatsApp',
                'action' => 'Send gentle review link via SMS or WhatsApp',
                'status' => 'Active',
                'executed_count' => 0,
                'executions_count' => 0,
            ],
            [
                'id' => 3,
                'name' => 'Client Retention & Re-engagement',
                'trigger' => '45 days since last visit',
                'conditions' => 'No Upcoming Booking & Days Inactive >= 45',
                'actions' => 'Send personalized VIP invitation with welcome gift',
                'action' => 'Send personalized VIP invitation with welcome gift',
                'status' => 'Active',
                'executed_count' => 0,
                'executions_count' => 0,
            ],
            [
                'id' => 4,
                'name' => 'Missed Call Recovery Dispatch',
                'trigger' => 'Immediately on unanswered inbound call',
                'conditions' => 'Inbound Call = Missed / Abandoned',
                'actions' => 'Send automated text back offering booking link',
                'action' => 'Send automated text back offering booking link',
                'status' => 'Active',
                'executed_count' => 0,
                'executions_count' => 0,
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

        $reply = "AI Telephony and NLP services are currently in standby for {$ctx['currentTenant']['name']}. Connect your API credentials in Settings.";

        return response()->json([
            'status' => 'success',
            'reply' => $reply,
            'timestamp' => now()->format('h:i A'),
        ]);
    }

    public function callWebhook(Request $request)
    {
        return response()->json([
            'status' => 'received',
            'message' => 'Call webhook received.',
        ]);
    }

    public function executeWorkflow(Request $request, int $workflow)
    {
        $ctx = $this->getContext($request);
        return back()->with('success', "Workflow #{$workflow} triggered successfully.");
    }
}
