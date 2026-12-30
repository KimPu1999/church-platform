<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MobileAuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $user = User::where('email', $data['email'])->first();
        if (!$user || !Hash::check($data['password'], $user->password)) throw ValidationException::withMessages(['email' => 'The provided credentials are incorrect.']);
        if ($user->account_status !== 'active') throw ValidationException::withMessages(['email' => 'This account is not active. Please contact the church office.']);
        if ($user->mfa_confirmed_at) {
            $challenge = $this->createChallenge($user, $request);
            return response()->json(['mfa_required' => true, 'challenge' => $challenge, 'message' => 'Enter your authenticator code.'], 202);
        }
        return response()->json(['data' => $this->tokenResponse($user, $request)]);
    }

    public function verifyMfa(Request $request)
    {
        $data = $request->validate(['challenge' => 'required|string', 'code' => 'required|string|max:20']);
        $challenge = DB::table('mfa_challenges')->where('token_hash', hash('sha256', $data['challenge']))->first();
        abort_unless($challenge, 401, 'MFA challenge expired.');
        abort_if($challenge->used_at || now()->greaterThan($challenge->expires_at), 401, 'MFA challenge expired.');
        abort_if($challenge->attempts >= 5, 429, 'Too many MFA attempts. Start login again.');
        $user = User::findOrFail($challenge->user_id);
        $step = preg_match('/^\d{6}$/', $data['code']) ? $this->validTotpStep($user->mfa_secret, $data['code']) : null;
        $recoveryIndex = null;
        if ($step === null) foreach ($user->mfa_recovery_codes ?? [] as $index => $hash) if (Hash::check($data['code'], $hash)) { $recoveryIndex = $index; break; }
        if ($step === null && $recoveryIndex === null) { DB::table('mfa_challenges')->where('id', $challenge->id)->increment('attempts'); throw ValidationException::withMessages(['code' => 'The MFA code is invalid or has already been used.']); }
        DB::transaction(function () use ($challenge, $user, $step, $recoveryIndex) {
            DB::table('mfa_challenges')->where('id', $challenge->id)->update(['used_at' => now(), 'updated_at' => now()]);
            $changes = [];
            if ($step !== null) $changes['mfa_last_used_step'] = $step;
            if ($recoveryIndex !== null) { $codes = $user->mfa_recovery_codes ?? []; unset($codes[$recoveryIndex]); $changes['mfa_recovery_codes'] = array_values($codes); }
            if ($changes) $user->forceFill($changes)->save();
        });
        return response()->json(['data' => $this->tokenResponse($user, $request)]);
    }

    public function me(Request $request) { return response()->json(['user' => $request->user()->load('roles')]); }
    public function logout(Request $request) { $request->user()->currentAccessToken()?->delete(); return response()->noContent(); }
    private function tokenResponse(User $user, Request $request): array { $token = $user->createToken('ybc-mobile', ['mobile:access'])->plainTextToken; DB::table('security_events')->insert(['actor_id' => $user->id, 'event' => 'mobile.login_succeeded', 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'created_at' => now()]); return ['token' => $token, 'user' => $user->load('roles')]; }
    private function createChallenge(User $user, Request $request): string { $raw = Str::random(64); $minutes = (int) (json_decode(DB::table('security_policies')->where('key', 'mfa.challenge_minutes')->value('value') ?? '5', true) ?: 5); DB::table('mfa_challenges')->where('user_id', $user->id)->whereNull('used_at')->update(['used_at' => now()]); DB::table('mfa_challenges')->insert(['user_id' => $user->id, 'token_hash' => hash('sha256', $raw), 'expires_at' => now()->addMinutes($minutes), 'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now()]); return $raw; }
    private function validTotpStep(?string $encrypted, string $code): ?int { if (!$encrypted) return null; $secret = Crypt::decryptString($encrypted); $counter = intdiv(time(), 30); foreach ([-1, 0, 1] as $offset) { $step = $counter + $offset; $binary = pack('N*', 0).pack('N*', $step); $hash = hash_hmac('sha1', $binary, $this->decode($secret), true); $index = ord($hash[19]) & 0xf; $number = ((ord($hash[$index]) & 0x7f) << 24) | ((ord($hash[$index + 1]) & 0xff) << 16) | ((ord($hash[$index + 2]) & 0xff) << 8) | (ord($hash[$index + 3]) & 0xff); if (hash_equals(str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT), $code)) return $step; } return null; }
    private function decode(string $value): string { $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits = ''; foreach (str_split(strtoupper($value)) as $char) $bits .= str_pad(decbin(strpos($alphabet, $char)), 5, '0', STR_PAD_LEFT); $output = ''; foreach (str_split($bits, 8) as $chunk) if (strlen($chunk) === 8) $output .= chr(bindec($chunk)); return $output; }
}
