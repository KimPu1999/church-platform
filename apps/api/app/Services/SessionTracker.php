<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SessionTracker
{
    public function record(Request $request, User $user): void
    {
        $sessionId = $request->session()->getId();
        if (!$sessionId) return;
        $hash = hash('sha256', $sessionId);
        DB::table('auth_sessions')->updateOrInsert(
            ['session_hash' => $hash],
            [
                'user_id' => $user->id,
                'device_name' => $this->deviceName($request->userAgent()),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'last_activity_at' => now(),
                'revoked_at' => null,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    public function revokeCurrent(Request $request, ?int $userId = null): void
    {
        $sessionId = $request->session()->getId();
        if (!$sessionId) return;
        $query = DB::table('auth_sessions')->where('session_hash', hash('sha256', $sessionId));
        if ($userId) $query->where('user_id', $userId);
        $query->update(['revoked_at' => now(), 'updated_at' => now()]);
    }

    private function deviceName(?string $userAgent): string
    {
        if (!$userAgent) return 'Unknown browser';
        return str_contains($userAgent, 'Mobile') ? 'Mobile browser' : 'Browser session';
    }
}
