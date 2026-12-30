<?php
namespace App\Http\Controllers;

use App\Services\MemberAccountResolver;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function profile(Request $request) { $user = $request->user()->load(['roles', 'memberAccountLink']); $user->setRelation('member', app(MemberAccountResolver::class)->resolve($user)); return response()->json(['user' => $user]); }
    public function updateProfile(Request $request) { $data = $request->validate(['name' => 'sometimes|string|max:120', 'myanmar_name' => 'nullable|string|max:120', 'phone' => 'nullable|string|max:30', 'address' => 'nullable|string|max:500']); $request->user()->update($data); $user = $request->user()->fresh(['roles', 'memberAccountLink']); $user->setRelation('member', app(MemberAccountResolver::class)->resolve($user)); return response()->json(['user' => $user, 'message' => 'Profile updated.']); }
    public function sessions(Request $request) { return response()->json(['data' => \DB::table('auth_sessions')->where('user_id', $request->user()->id)->whereNull('revoked_at')->latest('last_activity_at')->get()]); }
    public function revokeSession(Request $request, int $id) { $session = \DB::table('auth_sessions')->where('id', $id)->where('user_id', $request->user()->id)->first(); abort_unless($session, 404); \DB::table('auth_sessions')->where('id', $id)->update(['revoked_at' => now(), 'updated_at' => now()]); return response()->noContent(); }
}
