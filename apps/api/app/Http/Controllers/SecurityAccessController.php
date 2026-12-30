<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SecurityAccessController extends Controller
{
    public function dashboard(Request $request)
    {
        $this->authorizeSecurity($request);

        $administratorRoles = ['super_admin', 'church_admin', 'pastor', 'church_secretary', 'media_admin', 'finance_officer'];
        $latestBackup = DB::table('backup_runs')->latest('created_at')->first();
        $mfaPolicy = DB::table('security_policies')->where('key', 'mfa.required_roles')->value('value');

        return response()->json(['data' => [
            'statistics' => [
                'active_users' => DB::table('users')->where('account_status', 'active')->count(),
                'administrators' => DB::table('users')->where('account_status', 'active')->whereIn('auth_role', $administratorRoles)->count(),
                'mfa_enabled' => DB::table('users')->where('account_status', 'active')->whereNotNull('mfa_confirmed_at')->count(),
                'active_sessions' => $this->activeSessionCount(),
            ],
            'recent_login_activity' => $this->recentLoginActivity(),
            'security_alerts' => DB::table('security_alerts')->where('status', 'open')->latest('created_at')->limit(8)->get(['id', 'alert_code', 'title', 'severity', 'status', 'description', 'created_at']),
            'pending_access_reviews' => DB::table('account_approvals')->where('decision', 'pending')->count(),
            'suspended_accounts' => DB::table('users')->where('account_status', 'suspended')->latest('suspended_at')->limit(8)->get(['id', 'name', 'email', 'auth_role', 'suspended_at', 'suspension_reason']),
            'backup' => $latestBackup ? [
                'available' => true,
                'status' => $latestBackup->status,
                'backup_type' => $latestBackup->backup_type,
                'created_at' => $latestBackup->created_at,
                'completed_at' => $latestBackup->completed_at,
                'size_bytes' => $latestBackup->size_bytes,
                'verification_status' => DB::table('backup_verifications')->where('backup_run_id', $latestBackup->id)->latest('verified_at')->value('status'),
            ] : ['available' => false, 'status' => 'not_configured'],
            'recent_permission_changes' => DB::table('audit_logs')->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')->where(function ($query) {
                $query->where('audit_logs.action', 'ilike', '%role%')->orWhere('audit_logs.action', 'ilike', '%permission%');
            })->latest('audit_logs.created_at')->limit(8)->get(['audit_logs.id', 'audit_logs.action', 'audit_logs.created_at', 'users.name as actor_name']),
            'configuration' => [
                'authentication' => 'configured',
                'authorization' => 'configured',
                'mfa' => $mfaPolicy ? 'configured' : 'needs_configuration',
                'audit_logging' => 'configured',
                'private_storage' => config('filesystems.default') ? 'configured' : 'not_verified',
                'https' => app()->environment('production') ? (request()->isSecure() ? 'configured' : 'needs_configuration') : 'not_verified',
                'backup' => $latestBackup ? 'configured' : 'needs_configuration',
            ],
        ]]);
    }

    public function loginActivity(Request $request)
    {
        $this->authorizeSecurity($request, 'audit.view');
        return response()->json(['data' => $this->recentLoginActivity($request->integer('per_page', 25), $request->string('search')->toString())]);
    }

    private function recentLoginActivity(int $limit = 8, string $search = '')
    {
        return DB::table('security_events')->leftJoin('users as actors', 'actors.id', '=', 'security_events.actor_id')->leftJoin('users as targets', 'targets.id', '=', 'security_events.target_user_id')->where('security_events.event', 'like', 'auth.%')->when($search !== '', function ($query) use ($search) {
            $query->where(function ($nested) use ($search) {
                $nested->where('security_events.event', 'ilike', "%{$search}%")->orWhere('actors.name', 'ilike', "%{$search}%")->orWhere('targets.name', 'ilike', "%{$search}%");
            });
        })->latest('security_events.created_at')->limit(min(max($limit, 1), 100))->get(['security_events.id', 'security_events.event', 'security_events.created_at', 'actors.name as actor_name', 'targets.name as target_name'])->map(fn ($event) => [
            'id' => $event->id,
            'event' => $event->event,
            'result' => str_contains($event->event, 'failed') ? 'failed' : 'success',
            'actor_name' => $event->actor_name,
            'target_name' => $event->target_name,
            'created_at' => $event->created_at,
        ]);
    }

    private function activeSessionCount(): int
    {
        $authSessions = DB::table('auth_sessions')->whereNull('revoked_at')->count();
        $tokens = DB::table('personal_access_tokens')->where(function ($query) {
            $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
        })->count();
        return $authSessions + $tokens;
    }

    private function authorizeSecurity(Request $request, string $permission = 'users.view'): void
    {
        abort_unless($request->user()?->hasPermission($permission) && $request->user()->hasPermission('audit.view'), 403, 'You do not have permission to access Security & Access Management.');
    }
}
