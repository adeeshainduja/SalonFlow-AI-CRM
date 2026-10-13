<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    /**
     * Display the login page.
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    /**
     * Process authentication request with rate limiting.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['email']) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ])->onlyInput('email');
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::clear($throttleKey);

            $user = Auth::user();

            if ($user->status !== 'active') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'This account has been suspended or deactivated. Contact your administrator.',
                ]);
            }

            $request->session()->regenerate();

            // Set default tenant context
            if (!$user->isSuperAdmin()) {
                $tenant = $user->tenants()->wherePivot('status', 'active')->first();
                if ($tenant) {
                    session(['active_tenant_id' => $tenant->id]);
                    TenantContext::setTenant($tenant);

                    // Set active branch from staff assignment if present
                    $staff = $user->staff()->where('tenant_id', $tenant->id)->first();
                    if ($staff && $staff->branches()->exists()) {
                        session(['active_branch_id' => $staff->branches()->first()->id]);
                    }
                } else {
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    return back()->withErrors([
                        'email' => 'This account has no active company workspace assigned. Contact your administrator.',
                    ]);
                }
            }

            // Record audit log
            AuditService::log(
                action: 'user_login',
                entityType: 'User',
                entityId: $user->id,
                oldValues: null,
                newValues: ['ip' => $request->ip(), 'user_agent' => $request->userAgent()],
                tenantId: TenantContext::getTenantId(),
                userId: $user->id
            );

            return redirect()->intended(route('dashboard'));
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    /**
     * Change user password.
     */
    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = Auth::user();
        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ])->save();

        AuditService::log(
            action: 'password_changed',
            entityType: 'User',
            entityId: $user->id,
            oldValues: null,
            newValues: ['changed_at' => now()->toIso8601String()],
            tenantId: TenantContext::getTenantId(),
            userId: $user->id
        );

        return back()->with('success', 'Your password has been changed successfully.');
    }

    /**
     * Handle user logout.
     */
    public function logout(Request $request)
    {
        $user = Auth::user();

        if ($user) {
            AuditService::log(
                action: 'user_logout',
                entityType: 'User',
                entityId: $user->id,
                oldValues: null,
                newValues: null,
                tenantId: TenantContext::getTenantId(),
                userId: $user->id
            );
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been safely signed out.');
    }

    /**
     * Display the secure invitation & password setup page.
     */
    public function showSetPassword(Request $request, string $token)
    {
        $email = $request->query('email');
        $record = null;

        if ($email) {
            $record = DB::table('password_reset_tokens')->where('email', $email)->first();
        }

        // Search tokens if email was not in query string
        if (!$record) {
            $allTokens = DB::table('password_reset_tokens')->get();
            foreach ($allTokens as $candidate) {
                if ($candidate->token === $token || Hash::check($token, $candidate->token)) {
                    $record = $candidate;
                    break;
                }
            }
        }

        if (!$record) {
            abort(404, 'This invitation link is invalid or has expired.');
        }

        $user = User::where('email', $record->email)->firstOrFail();

        return view('auth.set-password', [
            'token' => $token,
            'email' => $user->email,
            'user' => $user,
        ]);
    }

    /**
     * Complete invitation password setup.
     */
    public function setPassword(Request $request, string $token)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (!$record) {
            return back()->withErrors(['email' => 'Invalid or expired setup token.']);
        }

        $isValid = ($record->token === $token) || Hash::check($token, $record->token);
        if (!$isValid) {
            return back()->withErrors(['password' => 'Invalid setup token for this account.']);
        }

        $user = User::where('email', $request->email)->firstOrFail();
        $user->forceFill([
            'password' => Hash::make($request->password),
            'email_verified_at' => now(),
            'status' => 'active',
        ])->save();

        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        // Record audit log
        AuditService::log(
            action: 'invitation_accepted_password_configured',
            entityType: 'User',
            entityId: $user->id,
            oldValues: null,
            newValues: ['email_verified_at' => now()->toDateTimeString()],
            tenantId: $user->tenants()->first()?->id,
            userId: $user->id
        );

        Auth::login($user);
        $request->session()->regenerate();

        $tenant = $user->tenants()->wherePivot('status', 'active')->first();
        if ($tenant) {
            session(['active_tenant_id' => $tenant->id]);
            TenantContext::setTenant($tenant);
        }

        if ($user->isSuperAdmin()) {
            return redirect()->route('super-admin.dashboard')->with('success', 'Your password has been configured successfully.');
        }

        return redirect()->route('dashboard')->with('success', 'Welcome to SalonFlow! Your account setup is complete.');
    }
}
