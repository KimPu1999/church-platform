<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class SecurityAdministrationController extends Controller
{
    public function accounts(Request $request)
    {
        $this->allow($request, 'security.accounts.view');
        $query = User::with('roles')->select(['id', 'name', 'email', 'auth_role', 'account_status', 'email_verified_at', 'last_login_at', 'mfa_confirmed_at', 'created_at'])
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($inner) => $inner->where('name', 'ilike', '%'.$request->string('search').'%')->orWhere('email', 'ilike', '%'.$request->string('search').'%')))
            ->when($request->filled('status'), fn ($q) => $q->where('account_status', $request->string('status')))
            ->latest('created_at');
        $page = $query->paginate(min(max($request->integer('per_page', 25), 1), 100));
        $page->getCollection()->transform(fn (User $user) => [
            'id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'auth_role' => $user->auth_role,
            'account_status' => $user->account_status, 'email_verified_at' => $user->email_verified_at,
            'last_login_at' => $user->last_login_at, 'mfa_enabled' => (bool) $user->mfa_confirmed_at,
            'roles' => $user->roles->map(fn ($role) => ['name' => $role->name, 'slug' => $role->slug]),
        ]);
        return response()->json(['data' => $page]);
    }

    public function invitations(Request $request)
    {
        $this->allow($request, 'security.accounts.invite');
        return response()->json(['data' => DB::table('user_invitations')->select(['id', 'reference', 'email', 'role_slug', 'portal', 'status', 'invited_by', 'expires_at', 'accepted_at', 'revoked_at', 'created_at'])->latest()->paginate(min($request->integer('per_page', 25), 100))]);
    }

    public function createInvitation(Request $request)
    {
        $this->allow($request, 'security.accounts.invite');
        $data = $request->validate(['email' => 'required|email|max:180', 'role_slug' => 'required|exists:roles,slug', 'portal' => 'nullable|string|max:80', 'expires_in_hours' => 'nullable|integer|min:1|max:168']);
        abort_if($data['role_slug'] === 'super_admin' && !$request->user()->hasRole('super_admin'), 403, 'Only a Super Admin may invite another Super Admin.');
        $rawToken = Str::random(64);
        $id = DB::table('user_invitations')->insertGetId([
            'reference' => 'YBC-INV-'.strtoupper(Str::random(8)), 'email' => strtolower($data['email']), 'role_slug' => $data['role_slug'],
            'portal' => $data['portal'] ?? null, 'token_hash' => hash('sha256', $rawToken), 'invited_by' => $request->user()->id,
            'expires_at' => now()->addHours($data['expires_in_hours'] ?? 72), 'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('security_events')->insert(['actor_id' => $request->user()->id, 'event' => 'account.invitation_created', 'metadata' => json_encode(['invitation_id' => $id, 'role' => $data['role_slug']]), 'ip_address' => $request->ip(), 'created_at' => now()]);
        return response()->json(['data' => ['invitation' => DB::table('user_invitations')->find($id), 'invitation_token' => $rawToken]], 201);
    }

    public function revokeInvitation(Request $request, int $id)
    {
        $this->allow($request, 'security.accounts.invite');
        $updated = DB::table('user_invitations')->where('id', $id)->where('status', 'pending')->update(['status' => 'revoked', 'revoked_at' => now(), 'updated_at' => now()]);
        abort_unless($updated, 404, 'Pending invitation not found.');
        return response()->json(['message' => 'Invitation revoked.']);
    }

    public function acceptInvitation(Request $request)
    {
        $data = $request->validate(['token' => 'required|string', 'name' => 'required|string|max:120', 'password' => ['required', 'confirmed', Password::min(8)->max(64)->letters()->mixedCase()->numbers()]]);
        return DB::transaction(function () use ($request, $data) {
            $invitation = DB::table('user_invitations')->where('token_hash', hash('sha256', $data['token']))->lockForUpdate()->first();
            abort_unless($invitation && $invitation->status === 'pending' && now()->lessThan($invitation->expires_at), 422, 'This invitation is invalid or expired.');
            abort_if(User::where('email', $invitation->email)->exists(), 422, 'An account already exists for this invitation.');
            $user = User::create(['name' => $data['name'], 'email' => $invitation->email, 'password' => Hash::make($data['password']), 'auth_role' => $invitation->role_slug, 'role' => $invitation->role_slug, 'account_status' => 'active', 'email_verified_at' => now()]);
            $roleId = Role::where('slug', $invitation->role_slug)->value('id');
            if ($roleId) $user->roles()->sync([$roleId]);
            DB::table('user_invitations')->where('id', $invitation->id)->update(['status' => 'accepted', 'accepted_at' => now(), 'updated_at' => now()]);
            DB::table('security_events')->insert(['target_user_id' => $user->id, 'event' => 'account.invitation_accepted', 'ip_address' => $request->ip(), 'created_at' => now()]);
            return response()->json(['message' => 'Invitation accepted. You may now sign in.', 'data' => ['user_id' => $user->id]], 201);
        });
    }

    public function serviceAccounts(Request $request)
    {
        $this->allow($request, 'security.service_accounts.manage');
        return response()->json(['data' => DB::table('service_accounts')->select(['id', 'reference', 'name', 'client_id', 'scopes', 'status', 'expires_at', 'last_used_at', 'created_at'])->latest()->paginate(min($request->integer('per_page', 25), 100))]);
    }

    public function createServiceAccount(Request $request)
    {
        $this->allow($request, 'security.service_accounts.manage');
        $data = $request->validate(['name' => 'required|string|max:120', 'scopes' => 'nullable|array', 'expires_at' => 'nullable|date|after:today']);
        $secret = Str::random(64);
        $id = DB::table('service_accounts')->insertGetId([
            'reference' => 'YBC-SVC-'.strtoupper(Str::random(8)), 'name' => $data['name'], 'client_id' => 'ybc_'.Str::lower(Str::random(20)),
            'secret_hash' => hash('sha256', $secret), 'scopes' => json_encode($data['scopes'] ?? []), 'status' => 'active', 'expires_at' => $data['expires_at'] ?? null,
            'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('security_events')->insert(['actor_id' => $request->user()->id, 'event' => 'service_account.created', 'metadata' => json_encode(['service_account_id' => $id]), 'ip_address' => $request->ip(), 'created_at' => now()]);
        return response()->json(['data' => ['account' => DB::table('service_accounts')->select(['id', 'reference', 'name', 'client_id', 'scopes', 'status', 'expires_at'])->find($id), 'secret' => $secret]], 201);
    }

    public function revokeServiceAccount(Request $request, int $id)
    {
        $this->allow($request, 'security.service_accounts.manage');
        DB::table('service_accounts')->where('id', $id)->update(['status' => 'revoked', 'updated_at' => now()]);
        return response()->json(['message' => 'Service account revoked.']);
    }

    private function allow(Request $request, string $permission): void
    {
        abort_unless($request->user()?->hasPermission($permission), 403, 'You do not have permission to manage security administration.');
    }
}
