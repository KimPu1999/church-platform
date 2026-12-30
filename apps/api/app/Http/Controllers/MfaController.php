<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Services\SessionTracker;

class MfaController extends Controller
{
    public function enable(Request $request)
    {
        $data = $request->validate(['password' => 'required|string']);
        abort_unless($request->user()->account_status === 'active' && Hash::check($data['password'], $request->user()->password), 422, 'Password reauthentication failed.');
        $secret = $this->base32(random_bytes(20));
        $request->user()->forceFill(['mfa_secret' => Crypt::encryptString($secret), 'mfa_confirmed_at' => null, 'mfa_recovery_codes' => null, 'mfa_last_used_step' => null])->save();
        DB::table('security_events')->insert(['actor_id' => $request->user()->id, 'target_user_id' => $request->user()->id, 'event' => 'mfa.enrollment_started', 'ip_address' => $request->ip(), 'created_at' => now()]);
        return response()->json(['secret' => $secret, 'otpauth_uri' => 'otpauth://totp/Yangon%20Baptist%20Church:'.rawurlencode($request->user()->email).'?secret='.$secret.'&issuer=Yangon%20Baptist%20Church']);
    }

    public function confirm(Request $request)
    {
        $data = $request->validate(['code' => 'required|digits:6']);
        $user = $request->user();
        abort_unless($user->mfa_secret, 422, 'Start MFA enrollment first.');
        $step = $this->validTotpStep($user->mfa_secret, $data['code']);
        abort_unless($step !== null && ($user->mfa_last_used_step === null || $step > (int) $user->mfa_last_used_step), 422, 'The authenticator code is invalid or has already been used.');
        $codes = collect(range(1, 10))->map(fn () => strtoupper(Str::random(10)))->all();
        $user->forceFill(['mfa_confirmed_at' => now(), 'mfa_last_used_step' => $step, 'mfa_recovery_codes' => array_map(fn ($code) => Hash::make($code), $codes)])->save();
        DB::table('security_events')->insert(['actor_id' => $user->id, 'target_user_id' => $user->id, 'event' => 'mfa.enrolled', 'ip_address' => $request->ip(), 'created_at' => now()]);
        return response()->json(['message' => 'MFA enabled. Store these recovery codes safely; they are shown once.', 'recovery_codes' => $codes]);
    }

    public function challenge(Request $request)
    {
        $data = $request->validate(['challenge' => 'required|string', 'code' => 'required|string|max:20']);
        $challenge = DB::table('mfa_challenges')->where('token_hash', hash('sha256', $data['challenge']))->first();
        abort_unless($challenge, 401, 'MFA challenge expired.');
        abort_if($challenge->used_at || now()->greaterThan($challenge->expires_at), 401, 'MFA challenge expired.');
        abort_if($challenge->attempts >= 5, 429, 'Too many MFA attempts. Start login again.');
        $user = \App\Models\User::findOrFail($challenge->user_id);
        $recoveryIndex = null;
        $step = null;
        if (preg_match('/^\d{6}$/', $data['code'])) $step = $this->validTotpStep($user->mfa_secret, $data['code']);
        if ($step !== null && $user->mfa_last_used_step !== null && $step <= (int) $user->mfa_last_used_step) $step = null;
        if ($step === null) foreach ($user->mfa_recovery_codes ?? [] as $index => $hash) if (Hash::check($data['code'], $hash)) { $recoveryIndex = $index; break; }
        if ($step === null && $recoveryIndex === null) {
            DB::table('mfa_challenges')->where('id', $challenge->id)->increment('attempts');
            DB::table('security_events')->insert(['actor_id' => $user->id, 'target_user_id' => $user->id, 'event' => 'mfa.verification_failed', 'ip_address' => $request->ip(), 'created_at' => now()]);
            abort(422, 'The MFA code is invalid or has already been used.');
        }
        DB::transaction(function () use ($challenge, $user, $step, $recoveryIndex) {
            DB::table('mfa_challenges')->where('id', $challenge->id)->update(['used_at' => now(), 'updated_at' => now()]);
            $changes = [];
            if ($step !== null) $changes['mfa_last_used_step'] = $step;
            if ($recoveryIndex !== null) { $codes = $user->mfa_recovery_codes ?? []; unset($codes[$recoveryIndex]); $changes['mfa_recovery_codes'] = array_values($codes); }
            if ($changes) $user->forceFill($changes)->save();
        });
        auth()->login($user, true);
        $request->session()->regenerate();
        app(SessionTracker::class)->record($request, $user);
        DB::table('security_events')->insert(['actor_id' => $user->id, 'target_user_id' => $user->id, 'event' => $recoveryIndex !== null ? 'mfa.recovery_used' : 'mfa.verified', 'ip_address' => $request->ip(), 'created_at' => now()]);
        return response()->json(['message' => 'MFA verified.']);
    }

    public function recoveryCodes(Request $request)
    {
        $data = $request->validate(['password' => 'required|string']);
        $user = $request->user();
        abort_unless($user->mfa_confirmed_at && Hash::check($data['password'], $user->password), 422, 'Password reauthentication failed.');
        $codes = collect(range(1, 10))->map(fn () => strtoupper(Str::random(10)))->all();
        $user->forceFill(['mfa_recovery_codes' => array_map(fn ($code) => Hash::make($code), $codes)])->save();
        DB::table('security_events')->insert(['actor_id' => $user->id, 'target_user_id' => $user->id, 'event' => 'mfa.recovery_codes_regenerated', 'ip_address' => $request->ip(), 'created_at' => now()]);
        return response()->json(['message' => 'Recovery codes regenerated. Store them safely; they are shown once.', 'recovery_codes' => $codes]);
    }

    public function disable(Request $request)
    {
        $data = $request->validate(['password' => 'required|string']);
        $user = $request->user();
        abort_unless(Hash::check($data['password'], $user->password), 422, 'Password reauthentication failed.');
        $required = json_decode(DB::table('security_policies')->where('key', 'mfa.required_roles')->value('value') ?? '[]', true) ?: [];
        abort_if(collect($required)->contains(fn ($role) => $user->hasRole($role)), 422, 'MFA is required for your role and cannot be disabled.');
        $user->forceFill(['mfa_secret' => null, 'mfa_recovery_codes' => null, 'mfa_confirmed_at' => null, 'mfa_last_used_step' => null])->save();
        DB::table('security_events')->insert(['actor_id' => $user->id, 'target_user_id' => $user->id, 'event' => 'mfa.disabled', 'ip_address' => $request->ip(), 'created_at' => now()]);
        return response()->json(['message' => 'MFA disabled.']);
    }

    private function validTotpStep(?string $encrypted, string $code): ?int
    {
        if (!$encrypted) return null;
        $secret = Crypt::decryptString($encrypted);
        $counter = intdiv(time(), 30);
        foreach ([-1, 0, 1] as $offset) {
            $step = $counter + $offset;
            $binary = pack('N*', 0).pack('N*', $step);
            $hash = hash_hmac('sha1', $binary, $this->decode($secret), true);
            $index = ord($hash[19]) & 0xf;
            $number = ((ord($hash[$index]) & 0x7f) << 24) | ((ord($hash[$index + 1]) & 0xff) << 16) | ((ord($hash[$index + 2]) & 0xff) << 8) | (ord($hash[$index + 3]) & 0xff);
            if (hash_equals(str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT), $code)) return $step;
        }
        return null;
    }

    private function base32(string $bytes): string { $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits = ''; foreach (str_split($bytes) as $byte) $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT); $result = ''; foreach (str_split($bits, 5) as $chunk) $result .= $alphabet[bindec(str_pad($chunk, 5, '0'))]; return $result; }
    private function decode(string $value): string { $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits = ''; foreach (str_split(strtoupper($value)) as $char) $bits .= str_pad(decbin(strpos($alphabet, $char)), 5, '0', STR_PAD_LEFT); $output = ''; foreach (str_split($bits, 8) as $chunk) if (strlen($chunk) === 8) $output .= chr(bindec($chunk)); return $output; }
}
