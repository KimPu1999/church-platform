<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'myanmar_name' => 'nullable|string|max:120', 'email' => 'required|email:rfc|max:180|unique:users,email', 'phone' => 'nullable|string|max:30', 'date_of_birth' => 'nullable|date', 'gender' => 'nullable|string|max:30', 'address' => 'nullable|string|max:500', 'member_id' => 'nullable|string|max:30', 'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->mixedCase()->numbers()], 'privacy_consent' => 'accepted']);
        $user = DB::transaction(function () use ($data) { $user = User::create([...$data, 'password' => Hash::make($data['password']), 'auth_role' => 'church_member', 'account_status' => 'pending']); unset($data['password'], $data['privacy_consent'], $data['member_id']); DB::table('account_approvals')->insert(['user_id' => $user->id, 'decision' => 'pending', 'created_at' => now(), 'updated_at' => now()]); DB::table('security_events')->insert(['target_user_id' => $user->id, 'event' => 'account.registered', 'ip_address' => request()->ip(), 'created_at' => now()]); return $user; });
        event(new Registered($user));
        return response()->json(['message' => 'Registration received. Please verify your email and wait for account approval.', 'user' => $user], 201);
    }
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|string', 'password' => 'required|string', 'remember' => 'boolean']);
        $user = User::where('email', $data['email'])->orWhereHas('member', fn ($q) => $q->where('member_no', $data['email']))->first();
        if (!$user || !Hash::check($data['password'], $user->password)) { DB::table('security_events')->insert(['event' => 'auth.login_failed', 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'metadata' => json_encode(['identifier' => $data['email']]), 'created_at' => now()]); throw ValidationException::withMessages(['email' => 'The provided credentials are incorrect.']); }
        if ($user->account_status !== 'active') throw ValidationException::withMessages(['email' => 'This account is not active. Please contact the church office.']);
        if ($user->mfa_confirmed_at && in_array($user->auth_role, ['super_admin', 'church_admin', 'pastor', 'church_secretary', 'finance_officer'], true)) { $request->session()->put('mfa_pending_user_id', $user->id); return response()->json(['mfa_required' => true, 'message' => 'Enter your authenticator code.'], 202); }
        $request->session()->regenerate(); auth()->login($user, (bool) ($data['remember'] ?? false)); $user->forceFill(['last_login_at' => now()])->save(); DB::table('security_events')->insert(['actor_id' => $user->id, 'event' => 'auth.login_succeeded', 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'created_at' => now()]);
        return response()->json(['user' => $user->load('roles'), 'redirect' => $this->redirectFor($user)]);
    }
    public function me(Request $request) { return response()->json(['user' => $request->user()->load('roles')]); }
    public function logout(Request $request) { $user = $request->user(); if ($user) DB::table('security_events')->insert(['actor_id' => $user->id, 'event' => 'auth.logout', 'ip_address' => $request->ip(), 'created_at' => now()]); auth()->logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return response()->noContent(); }
    public function forgotPassword(Request $request) { $request->validate(['email' => 'required|email']); Password::sendResetLink($request->only('email')); return response()->json(['message' => 'If that email is registered, a password reset link will be sent.']); }
    public function resetPassword(Request $request) { $data = $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->mixedCase()->numbers()]]); $status = Password::reset($data, function (User $user, string $password) { $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save(); $user->tokens()->delete(); DB::table('security_events')->insert(['target_user_id' => $user->id, 'event' => 'auth.password_reset', 'created_at' => now()]); }); if ($status !== Password::PASSWORD_RESET) throw ValidationException::withMessages(['email' => __($status)]); return response()->json(['message' => 'Password reset successfully.']); }
    public function changePassword(Request $request) { $data = $request->validate(['current_password' => 'required', 'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->mixedCase()->numbers()]]); abort_unless(Hash::check($data['current_password'], $request->user()->password), 422, 'Current password is incorrect.'); $request->user()->update(['password' => Hash::make($data['password'])]); $request->user()->tokens()->delete(); DB::table('security_events')->insert(['actor_id' => $request->user()->id, 'event' => 'auth.password_changed', 'ip_address' => $request->ip(), 'created_at' => now()]); return response()->json(['message' => 'Password changed successfully.']); }
    public function resendVerification(Request $request) { $request->user()->sendEmailVerificationNotification(); return response()->json(['message' => 'Verification email sent.']); }
    private function redirectFor(User $user): string { return match (true) { $user->hasRole('super_admin'), $user->hasRole('church_admin') => '/admin/dashboard', $user->hasRole('pastor') => '/pastor/dashboard', $user->hasRole('church_secretary') => '/secretary/dashboard', $user->hasRole('fellowship_leader') => '/fellowship/dashboard', default => '/member/dashboard' }; }
}
