<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Member;
use App\Services\SessionTracker;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'myanmar_name' => 'nullable|string|max:120', 'email' => 'required|email:rfc|max:180|unique:users,email', 'phone' => 'nullable|string|max:30', 'date_of_birth' => 'nullable|date', 'gender' => 'nullable|string|max:30', 'address' => 'nullable|string|max:500', 'password' => ['required', 'confirmed', PasswordRule::min(8)->max(12)->letters()->mixedCase()->numbers()], 'privacy_consent' => 'accepted']);
        $user = DB::transaction(function () use ($data) { $user = User::create([...$data, 'password' => Hash::make($data['password']), 'auth_role' => 'church_member', 'account_status' => 'pending']); unset($data['password'], $data['privacy_consent']); DB::table('account_approvals')->insert(['user_id' => $user->id, 'decision' => 'pending', 'created_at' => now(), 'updated_at' => now()]); DB::table('security_events')->insert(['target_user_id' => $user->id, 'event' => 'account.registered', 'ip_address' => request()->ip(), 'created_at' => now()]); return $user; });
        event(new Registered($user));
        return response()->json(['message' => 'Registration received. Please verify your email and wait for account approval.', 'user' => $user], 201);
    }
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|string', 'password' => 'required|string', 'remember' => 'boolean']);
        $identifier = trim($data['email']);
        $user = User::where('email', $identifier)->first();
        if (!$user) {
            $memberId = Member::where('member_no', $identifier)->value('id');
            if ($memberId) {
                $user = User::where('member_id', $memberId)->first();
                if (!$user && DB::getSchemaBuilder()->hasTable('user_member_links')) $user = User::whereIn('id', DB::table('user_member_links')->where('member_id', $memberId)->pluck('user_id'))->first();
            }
        }
        if (!$user || !Hash::check($data['password'], $user->password)) { DB::table('security_events')->insert(['event' => 'auth.login_failed', 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'metadata' => json_encode(['identifier' => $data['email']]), 'created_at' => now()]); throw ValidationException::withMessages(['email' => 'The provided credentials are incorrect.']); }
        if ($user->account_status !== 'active') throw ValidationException::withMessages(['email' => 'This account is not active. Please contact the church office.']);
        $requiredRoles = json_decode(DB::table('security_policies')->where('key', 'mfa.required_roles')->value('value') ?? '[]', true) ?: [];
        $requiresMfa = collect($requiredRoles)->contains(fn ($role) => $user->hasRole($role));
        if ($requiresMfa && !$user->mfa_confirmed_at) throw ValidationException::withMessages(['email' => 'MFA enrollment is required for this account before sign in.']);
        if ($user->mfa_confirmed_at) {
            $rawChallenge = Str::random(64);
            $minutes = (int) (json_decode(DB::table('security_policies')->where('key', 'mfa.challenge_minutes')->value('value') ?? '5', true) ?: 5);
            DB::table('mfa_challenges')->where('user_id', $user->id)->whereNull('used_at')->update(['used_at' => now()]);
            DB::table('mfa_challenges')->insert(['user_id' => $user->id, 'token_hash' => hash('sha256', $rawChallenge), 'expires_at' => now()->addMinutes($minutes), 'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now()]);
            return response()->json(['mfa_required' => true, 'challenge' => $rawChallenge, 'message' => 'Enter your authenticator code.'], 202);
        }
        $request->session()->regenerate(); auth()->login($user, (bool) ($data['remember'] ?? false)); app(SessionTracker::class)->record($request, $user); $user->forceFill(['last_login_at' => now()])->save(); DB::table('security_events')->insert(['actor_id' => $user->id, 'event' => 'auth.login_succeeded', 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'created_at' => now()]);
        return response()->json(['user' => $user->load('roles'), 'redirect' => $this->redirectFor($user)]);
    }
    public function me(Request $request) { return response()->json(['user' => $request->user()->load('roles')]); }
    public function logout(Request $request) { $user = $request->user(); if ($user) { app(SessionTracker::class)->revokeCurrent($request, $user->id); DB::table('security_events')->insert(['actor_id' => $user->id, 'event' => 'auth.logout', 'ip_address' => $request->ip(), 'created_at' => now()]); } Auth::guard('web')->logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return response()->noContent(); }
    public function forgotPassword(Request $request) { $request->validate(['email' => 'required|email']); Password::sendResetLink($request->only('email')); return response()->json(['message' => 'If that email is registered, a password reset link will be sent.']); }
    public function resetPassword(Request $request) { $data = $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', PasswordRule::min(8)->max(12)->letters()->mixedCase()->numbers()]]); $status = Password::reset($data, function (User $user, string $password) { $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save(); $user->tokens()->delete(); DB::table('auth_sessions')->where('user_id', $user->id)->whereNull('revoked_at')->update(['revoked_at' => now(), 'updated_at' => now()]); DB::table('security_events')->insert(['target_user_id' => $user->id, 'event' => 'auth.password_reset', 'created_at' => now()]); }); if ($status !== Password::PASSWORD_RESET) throw ValidationException::withMessages(['email' => __($status)]); return response()->json(['message' => 'Password reset successfully.']); }
    public function changePassword(Request $request) { $data = $request->validate(['current_password' => 'required', 'password' => ['required', 'confirmed', PasswordRule::min(8)->max(12)->letters()->mixedCase()->numbers()]]); abort_unless(Hash::check($data['current_password'], $request->user()->password), 422, 'Current password is incorrect.'); $request->user()->update(['password' => Hash::make($data['password'])]); $request->user()->tokens()->delete(); DB::table('auth_sessions')->where('user_id', $request->user()->id)->whereNull('revoked_at')->update(['revoked_at' => now(), 'updated_at' => now()]); DB::table('security_events')->insert(['actor_id' => $request->user()->id, 'event' => 'auth.password_changed', 'ip_address' => $request->ip(), 'created_at' => now()]); return response()->json(['message' => 'Password changed successfully.']); }
    public function resendVerification(Request $request) { $request->user()->sendEmailVerificationNotification(); return response()->json(['message' => 'Verification email sent.']); }
    private function redirectFor(User $user): string { return match (true) { $user->hasRole('super_admin'), $user->hasRole('church_admin'), $user->hasRole('pastor'), $user->hasRole('church_secretary'), $user->hasRole('media_admin'), $user->hasRole('finance_officer') => '/admin/dashboard', $user->hasRole('fellowship_leader') => '/fellowship/dashboard', default => '/member/dashboard' }; }

    public function workspaces(Request $request)
    {
        $user = $request->user();
        $workspaces = [
            ['key' => 'member', 'name' => 'Member Portal', 'description' => 'Your church profile, membership and personal services.', 'href' => '/member/dashboard', 'allowed' => $user->hasPermission('member.portal.view') || $user->hasRole('church_member')],
            ['key' => 'fellowship', 'name' => 'Fellowship Workspace', 'description' => 'Lead the fellowships assigned to you.', 'href' => '/fellowship/dashboard', 'allowed' => $user->hasRole('fellowship_leader')],
            ['key' => 'pastor', 'name' => 'Pastor Workspace', 'description' => 'Review assigned pastoral and membership workflows.', 'href' => '/admin/membership', 'allowed' => $user->hasRole('pastor')],
            ['key' => 'admin', 'name' => 'Administration', 'description' => 'Authorized church administration tools.', 'href' => '/admin/dashboard', 'allowed' => $user->hasPermission('users.view') || $user->hasRole('super_admin') || $user->hasRole('church_admin') || $user->hasRole('pastor') || $user->hasRole('church_secretary') || $user->hasRole('media_admin') || $user->hasRole('finance_officer')],
            ['key' => 'security', 'name' => 'Security Administration', 'description' => 'Identity, access, audit and recovery controls.', 'href' => '/admin/security', 'allowed' => $user->hasPermission('security.overview.view')],
            ['key' => 'finance', 'name' => 'Finance Workspace', 'description' => 'Restricted finance records and approvals.', 'href' => '/admin/finance', 'allowed' => $user->hasPermission('finance.view_dashboard')],
            ['key' => 'hr', 'name' => 'HR Workspace', 'description' => 'Restricted staff and HR operations.', 'href' => '/admin/hr', 'allowed' => $user->hasPermission('hr.view')],
        ];
        return response()->json(['data' => collect($workspaces)->filter('allowed')->map(fn ($workspace) => collect($workspace)->except('allowed')->all())->values()]);
    }
}
