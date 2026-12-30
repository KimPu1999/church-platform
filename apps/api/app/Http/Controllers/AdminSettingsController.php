<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminSettingsController extends Controller
{
    private const DEFAULT_POLICIES = [
        'password.min_length' => 8,
        'password.max_length' => 12,
        'login.max_attempts' => 5,
        'session.idle_minutes' => 120,
        'session.max_minutes' => 43200,
        'mfa.required_roles' => ['super_admin'],
        'mfa.challenge_minutes' => 5,
    ];

    public function settings(Request $request)
    {
        $this->settingsPermission($request);
        $rows = DB::table('church_settings')->orderBy('key')->get()->mapWithKeys(fn ($row) => [$row->key => ['value' => json_decode($row->value, true), 'updated_at' => $row->updated_at]]);
        return response()->json(['data' => $rows]);
    }

    public function updateSettings(Request $request)
    {
        $this->settingsPermission($request);
        $data = $request->validate(['settings' => 'required|array|max:80']);
        $allowed = ['platform_name','church_name','church_abbreviation','church_description','default_language','timezone','date_format','time_format','ministry_year','fellowship_year','contact_email','contact_phone','church_address','website_url','maintenance_mode','primary_color','secondary_color','accent_color'];
        DB::transaction(function () use ($request, $data, $allowed) {
            foreach ($data['settings'] as $key => $value) {
                abort_unless(in_array($key, $allowed, true), 422, "Unsupported setting: {$key}");
                if ($key === 'default_language') abort_unless(in_array($value, ['en', 'my'], true), 422, 'Default language must be English or Myanmar.');
                if ($key === 'timezone') abort_unless(in_array($value, timezone_identifiers_list(), true), 422, 'Invalid timezone.');
                if (in_array($key, ['contact_email'], true) && $value !== null) validator(['value' => $value], ['value' => 'email'])->validate();
                if (in_array($key, ['maintenance_mode'], true)) $value = (bool) $value;
                DB::table('church_settings')->updateOrInsert(['key' => $key], ['value' => json_encode($value), 'updated_at' => now(), 'created_at' => now()]);
            }
        });
        return $this->settings($request);
    }

    public function policies(Request $request)
    {
        $this->settingsPermission($request);
        $stored = DB::table('security_policies')->get()->mapWithKeys(fn ($row) => [$row->key => json_decode($row->value, true)])->all();
        return response()->json(['data' => array_replace(self::DEFAULT_POLICIES, $stored)]);
    }

    public function updatePolicies(Request $request)
    {
        $this->settingsPermission($request);
        $policies = $request->validate(['policies' => 'required|array'])['policies'];
        $rules = [
            'password.min_length' => 'required|integer|min:8|max:64',
            'password.max_length' => 'required|integer|min:8|max:128',
            'login.max_attempts' => 'required|integer|min:3|max:20',
            'session.idle_minutes' => 'required|integer|min:5|max:1440',
            'session.max_minutes' => 'required|integer|min:30|max:129600',
            'mfa.required_roles' => 'required|array',
            'mfa.challenge_minutes' => 'required|integer|min:1|max:15',
        ];
        foreach ($rules as $key => $rule) {
            abort_unless(array_key_exists($key, $policies), 422, "Missing security policy: {$key}");
            validator(['value' => $policies[$key]], ['value' => $rule])->validate();
        }
        foreach ($policies['mfa.required_roles'] as $role) validator(['value' => $role], ['value' => 'string|exists:roles,slug'])->validate();
        abort_if($policies['password.min_length'] > $policies['password.max_length'], 422, 'Minimum password length cannot exceed maximum length.');
        $requiredRoles = $policies['mfa.required_roles'];
        if ($requiredRoles !== []) {
            $missingEnrollment = User::query()->where('account_status', 'active')->where(function ($query) use ($requiredRoles) {
                $query->whereIn('auth_role', $requiredRoles)->orWhereHas('roles', fn ($roles) => $roles->whereIn('slug', $requiredRoles));
            })->whereNull('mfa_confirmed_at')->exists();
            abort_if($missingEnrollment, 422, 'Every active account with a required role must enroll in MFA before this policy can be enabled.');
        }
        foreach ($policies as $key => $value) {
            abort_unless(array_key_exists($key, self::DEFAULT_POLICIES), 422, "Unsupported security policy: {$key}");
            DB::table('security_policies')->updateOrInsert(['key' => $key], ['value' => json_encode($value), 'updated_by' => $request->user()->id, 'updated_at' => now(), 'created_at' => now()]);
        }
        return $this->policies($request);
    }

    public function auditLogs(Request $request)
    {
        abort_unless($request->user()?->hasPermission('audit.view'), 403, 'You do not have permission to view audit logs.');
        $query = DB::table('audit_logs')->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')->select('audit_logs.*', 'users.name as actor_name', 'users.email as actor_email')->when($request->filled('search'), fn ($q) => $q->where('audit_logs.action', 'ilike', '%'.$request->string('search').'%'))->when($request->filled('from'), fn ($q) => $q->whereDate('audit_logs.created_at', '>=', $request->date('from')))->when($request->filled('to'), fn ($q) => $q->whereDate('audit_logs.created_at', '<=', $request->date('to')))->latest('audit_logs.created_at');
        return response()->json(['data' => $query->paginate(min($request->integer('per_page', 50), 100))]);
    }

    private function settingsPermission(Request $request): void
    {
        abort_unless($request->user()?->hasPermission('settings.manage'), 403, 'You do not have permission to manage platform settings.');
    }
}
