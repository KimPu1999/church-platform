<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MemberPortalAccessController extends Controller
{
    public function overview(Request $request)
    {
        $this->admin($request);
        return response()->json(['data' => [
            'total' => Member::count(),
            'active' => Member::where('status', 'active')->count(),
            'linked' => User::whereNotNull('member_id')->count(),
            'pending_invitations' => DB::table('member_invitations')->where('status', 'pending')->where('expires_at', '>', now())->count(),
        ]]);
    }

    public function status(Request $request, Member $member)
    {
        $this->admin($request);
        $user = User::where('member_id', $member->id)->first();
        $invitation = DB::table('member_invitations')->where('member_id', $member->id)->latest()->first();
        return response()->json(['data' => ['member' => $member, 'user' => $user?->only(['id', 'email', 'account_status', 'email_verified_at']), 'invitation' => $invitation]]);
    }

    public function invite(Request $request, Member $member)
    {
        $this->admin($request);
        $data = $request->validate(['email' => 'required|email|max:180']);
        $existing = User::where('member_id', $member->id)->first();
        abort_if($existing?->account_status === 'active', 422, 'This member already has active portal access.');
        abort_if(DB::table('member_invitations')->where('member_id', $member->id)->where('status', 'pending')->where('expires_at', '>', now())->exists(), 422, 'There is already a pending invitation for this member.');

        $rawToken = Str::random(64);
        $result = DB::transaction(function () use ($request, $member, $data, $rawToken, $existing) {
            $user = $existing ?: User::create([
                'name' => trim($member->first_name.' '.$member->last_name),
                'email' => $data['email'],
                'password' => Hash::make(Str::random(64)),
                'member_id' => $member->id,
                'church_id' => $member->church_id,
                'role' => 'member',
                'auth_role' => 'church_member',
                'account_status' => 'pending',
            ]);
            $user->update(['email' => $data['email'], 'account_status' => 'pending', 'auth_role' => 'church_member']);
            DB::table('member_account_links')->updateOrInsert(['member_id' => $member->id], ['user_id' => $user->id, 'status' => 'pending', 'updated_at' => now(), 'created_at' => now()]);
            $id = DB::table('member_invitations')->insertGetId([
                'member_id' => $member->id, 'email' => $data['email'], 'token_hash' => hash('sha256', $rawToken),
                'expires_at' => now()->addHours(48), 'invited_by' => $request->user()->id, 'status' => 'pending',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            return [$user, DB::table('member_invitations')->find($id)];
        });

        return response()->json(['message' => 'Invitation created. Deliver the one-time activation link securely.', 'data' => [
            'email' => $data['email'], 'expires_at' => $result[1]->expires_at,
            'activation_url' => rtrim(config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:3000')), '/').'/member/activate?token='.$rawToken,
        ]], 201);
    }

    public function activate(Request $request)
    {
        $data = $request->validate(['token' => 'required|string', 'password' => 'required|string|min:8|max:12|regex:/[A-Z]/|regex:/[a-z]/|regex:/[0-9]/|same:password_confirmation', 'password_confirmation' => 'required|string']);
        $invitation = DB::table('member_invitations')->where('token_hash', hash('sha256', $data['token']))->first();
        abort_unless($invitation, 422, 'This activation link is invalid.');
        abort_if($invitation->status !== 'pending' || $invitation->used_at || now()->greaterThan($invitation->expires_at), 422, 'This activation link has expired or was already used.');
        DB::transaction(function () use ($data, $invitation) {
            $user = User::where('member_id', $invitation->member_id)->firstOrFail();
            $user->update(['password' => $data['password'], 'email_verified_at' => now(), 'account_status' => 'active']);
            DB::table('member_account_links')->where('member_id', $invitation->member_id)->update(['status' => 'active', 'updated_at' => now()]);
            DB::table('member_invitations')->where('id', $invitation->id)->update(['status' => 'accepted', 'used_at' => now(), 'accepted_by' => $user->id, 'updated_at' => now()]);
        });
        return response()->json(['message' => 'Portal access activated. You can now sign in.']);
    }

    public function suspend(Request $request, Member $member)
    {
        $this->admin($request);
        $user = User::where('member_id', $member->id)->firstOrFail();
        $user->update(['account_status' => 'suspended', 'suspended_at' => now()]);
        $user->tokens()->delete();
        return response()->json(['message' => 'Member portal access suspended.']);
    }

    public function restore(Request $request, Member $member)
    {
        $this->admin($request);
        User::where('member_id', $member->id)->update(['account_status' => 'active', 'suspended_at' => null]);
        return response()->json(['message' => 'Member portal access restored.']);
    }

    public function revokeInvitation(Request $request, Member $member)
    {
        $this->admin($request);
        DB::table('member_invitations')->where('member_id', $member->id)->where('status', 'pending')->update(['status' => 'revoked', 'updated_at' => now()]);
        return response()->json(['message' => 'Pending invitations revoked.']);
    }

    private function admin(Request $request): void
    {
        abort_unless($request->user()?->hasPermission('members.manage_portal'), 403, 'You do not have permission to manage member portal access.');
    }
}
