<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\User;
use App\Services\MemberAccountResolver;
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
            'linked' => DB::table('member_account_links')->where('status', 'active')->count(),
            'pending_invitations' => DB::table('member_invitations')->where('status', 'pending')->where('expires_at', '>', now())->count(),
        ]]);
    }

    public function status(Request $request, Member $member)
    {
        $this->admin($request);
        $user = $this->linkedUser($member);
        $link = DB::table('member_account_links')->where('member_id', $member->id)->latest('id')->first();
        $invitation = DB::table('member_invitations')->where('member_id', $member->id)->latest()->first();
        return response()->json(['data' => [
            'member' => $member,
            'user' => $user?->only(['id', 'name', 'email', 'account_status', 'email_verified_at', 'auth_role']),
            'link' => $link,
            'invitation' => $invitation,
        ]]);
    }

    public function linkExisting(Request $request, Member $member)
    {
        $this->admin($request);
        $data = $request->validate(['user_id' => 'nullable|integer|exists:users,id', 'email' => 'nullable|email|max:180', 'replace_existing' => 'nullable|boolean']);
        abort_unless(!empty($data['user_id']) || !empty($data['email']), 422, 'Provide the verified user account ID or email address to link.');
        $user = !empty($data['user_id']) ? User::findOrFail($data['user_id']) : User::where('email', $data['email'])->firstOrFail();
        abort_if($user->hasRole('super_admin') || $user->hasRole('church_admin') || $user->hasRole('pastor') || $user->hasRole('church_secretary') || $user->hasRole('media_admin') || $user->hasRole('finance_officer'), 422, 'Privileged administrator accounts cannot be linked as member identities.');
        abort_unless($user->email_verified_at, 422, 'The user email must be verified before linking a member profile.');
        abort_unless($user->account_status === 'active', 422, 'Only an active user account can be linked.');
        abort_if($member->church_id && $user->church_id && (int) $member->church_id !== (int) $user->church_id, 422, 'The account and member belong to different churches.');

        $replace = (bool) ($data['replace_existing'] ?? false);
        DB::transaction(function () use ($request, $member, $user, $replace) {
            $currentMemberLink = DB::table('member_account_links')->where('member_id', $member->id)->lockForUpdate()->first();
            $currentUserLink = DB::table('member_account_links')->where('user_id', $user->id)->lockForUpdate()->first();
            abort_if($currentMemberLink && $currentMemberLink->status !== 'revoked' && (int) $currentMemberLink->user_id !== $user->id && !$replace, 422, 'This member is already linked to another account.');
            abort_if($currentUserLink && $currentUserLink->status !== 'revoked' && (int) $currentUserLink->member_id !== $member->id && !$replace, 422, 'This account is already linked to another member.');
            abort_if($user->member_id && (int) $user->member_id !== $member->id && !$replace, 422, 'This account is already linked to another member.');

            if ($replace && $currentMemberLink && (int) $currentMemberLink->user_id !== $user->id) $this->revokeUserLink((int) $currentMemberLink->user_id, $request, 'Member account replaced.');
            if ($replace && $currentUserLink && (int) $currentUserLink->member_id !== $member->id) $this->revokeUserLink($user->id, $request, 'Member profile replaced.');

            $user->forceFill(['member_id' => $member->id])->save();
            DB::table('member_account_links')->updateOrInsert(['member_id' => $member->id], [
                'user_id' => $user->id, 'status' => 'active', 'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(), 'reason' => null, 'updated_at' => now(), 'created_at' => now(),
            ]);
            DB::table('security_events')->insert(['actor_id' => $request->user()->id, 'target_user_id' => $user->id, 'event' => 'member_portal.linked', 'metadata' => json_encode(['member_id' => $member->id]), 'ip_address' => $request->ip(), 'created_at' => now()]);
        });

        return response()->json(['message' => 'Verified member account linked.', 'data' => ['member' => $member->fresh(), 'user' => $user->fresh()->only(['id', 'email', 'account_status'])]]);
    }

    public function invite(Request $request, Member $member)
    {
        $this->admin($request);
        $data = $request->validate(['email' => 'required|email|max:180']);
        $existingLink = DB::table('member_account_links')->where('member_id', $member->id)->first();
        abort_if($existingLink && $existingLink->status === 'active', 422, 'This member already has active portal access.');
        $emailUser = User::where('email', $data['email'])->first();
        abort_if($emailUser && (!$existingLink || (int) $emailUser->id !== (int) $existingLink->user_id), 422, 'An account already uses this email. Verify it first, then use Link existing account.');
        abort_if(DB::table('member_invitations')->where('member_id', $member->id)->where('status', 'pending')->where('expires_at', '>', now())->exists(), 422, 'There is already a pending invitation for this member.');

        $rawToken = Str::random(64);
        $result = DB::transaction(function () use ($request, $member, $data, $rawToken, $emailUser) {
            $user = $emailUser ?: User::create([
                'name' => trim($member->first_name.' '.$member->last_name), 'email' => $data['email'],
                'password' => Hash::make(Str::random(64)), 'member_id' => $member->id,
                'church_id' => $member->church_id, 'role' => 'member', 'auth_role' => 'church_member', 'account_status' => 'pending',
            ]);
            $user->forceFill(['member_id' => $member->id, 'email' => $data['email'], 'account_status' => 'pending', 'auth_role' => 'church_member'])->save();
            DB::table('member_account_links')->updateOrInsert(['member_id' => $member->id], ['user_id' => $user->id, 'status' => 'pending', 'updated_at' => now(), 'created_at' => now()]);
            $id = DB::table('member_invitations')->insertGetId(['member_id' => $member->id, 'email' => $data['email'], 'token_hash' => hash('sha256', $rawToken), 'expires_at' => now()->addHours(48), 'invited_by' => $request->user()->id, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
            return [$user, DB::table('member_invitations')->find($id)];
        });

        return response()->json(['message' => 'Invitation created. Deliver the one-time activation link securely.', 'data' => ['email' => $data['email'], 'expires_at' => $result[1]->expires_at, 'activation_url' => rtrim(config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:3000')), '/').'/member/activate?token='.$rawToken]], 201);
    }

    public function activate(Request $request)
    {
        $data = $request->validate(['token' => 'required|string', 'password' => 'required|string|min:8|max:12|regex:/[A-Z]/|regex:/[a-z]/|regex:/[0-9]/|same:password_confirmation', 'password_confirmation' => 'required|string']);
        $invitation = DB::table('member_invitations')->where('token_hash', hash('sha256', $data['token']))->first();
        abort_unless($invitation, 422, 'This activation link is invalid.');
        abort_if($invitation->status !== 'pending' || $invitation->used_at || now()->greaterThan($invitation->expires_at), 422, 'This activation link has expired or was already used.');
        DB::transaction(function () use ($data, $invitation) {
            $link = DB::table('member_account_links')->where('member_id', $invitation->member_id)->first();
            $user = $link ? User::findOrFail($link->user_id) : User::where('member_id', $invitation->member_id)->firstOrFail();
            $user->forceFill(['password' => $data['password'], 'email_verified_at' => now(), 'account_status' => 'active'])->save();
            DB::table('member_account_links')->where('member_id', $invitation->member_id)->update(['status' => 'active', 'updated_at' => now()]);
            DB::table('member_invitations')->where('id', $invitation->id)->update(['status' => 'accepted', 'used_at' => now(), 'accepted_by' => $user->id, 'updated_at' => now()]);
        });
        return response()->json(['message' => 'Portal access activated. You can now sign in.']);
    }

    public function suspend(Request $request, Member $member)
    {
        $this->admin($request);
        $user = $this->linkedUser($member);
        abort_unless($user, 404, 'This member has no linked portal account.');
        DB::transaction(function () use ($request, $member, $user) {
            $user->forceFill(['account_status' => 'suspended', 'suspended_at' => now()])->save();
            DB::table('member_account_links')->where('member_id', $member->id)->update(['status' => 'suspended', 'updated_at' => now()]);
            $this->revokeSessions($user);
            DB::table('security_events')->insert(['actor_id' => $request->user()->id, 'target_user_id' => $user->id, 'event' => 'member_portal.suspended', 'ip_address' => $request->ip(), 'created_at' => now()]);
        });
        return response()->json(['message' => 'Member portal access suspended.']);
    }

    public function restore(Request $request, Member $member)
    {
        $this->admin($request);
        $user = $this->linkedUser($member);
        abort_unless($user, 404, 'This member has no linked portal account.');
        $user->forceFill(['account_status' => 'active', 'suspended_at' => null])->save();
        DB::table('member_account_links')->where('member_id', $member->id)->update(['status' => 'active', 'updated_at' => now()]);
        DB::table('security_events')->insert(['actor_id' => $request->user()->id, 'target_user_id' => $user->id, 'event' => 'member_portal.restored', 'ip_address' => $request->ip(), 'created_at' => now()]);
        return response()->json(['message' => 'Member portal access restored.']);
    }

    public function unlink(Request $request, Member $member)
    {
        $this->admin($request);
        $user = $this->linkedUser($member);
        abort_unless($user, 404, 'This member has no linked portal account.');
        DB::transaction(function () use ($request, $member, $user) { $this->revokeUserLink($user->id, $request, 'Member portal account unlinked.'); DB::table('member_account_links')->where('member_id', $member->id)->update(['status' => 'revoked', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'updated_at' => now()]); });
        return response()->json(['message' => 'Member portal account unlinked and sessions revoked.']);
    }

    public function revokeInvitation(Request $request, Member $member)
    {
        $this->admin($request);
        DB::table('member_invitations')->where('member_id', $member->id)->where('status', 'pending')->update(['status' => 'revoked', 'updated_at' => now()]);
        return response()->json(['message' => 'Pending invitations revoked.']);
    }

    private function linkedUser(Member $member): ?User { return app(MemberAccountResolver::class)->linkedUser($member); }
    private function revokeUserLink(int $userId, Request $request, string $reason): void
    {
        $user = User::find($userId);
        if (!$user) return;
        $user->forceFill(['member_id' => null])->save();
        DB::table('member_account_links')->where('user_id', $userId)->update(['status' => 'revoked', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'reason' => $reason, 'updated_at' => now()]);
        $this->revokeSessions($user);
    }
    private function revokeSessions(User $user): void { $user->tokens()->delete(); DB::table('auth_sessions')->where('user_id', $user->id)->whereNull('revoked_at')->update(['revoked_at' => now(), 'updated_at' => now()]); }
    private function admin(Request $request): void { abort_unless($request->user()?->hasPermission('members.manage_portal'), 403, 'You do not have permission to manage member portal access.'); }
}
