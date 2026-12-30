<?php
namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminUserController extends Controller
{
    public function index(Request $request) { $query = User::with('roles')->when($request->search, fn ($q, $search) => $q->where(fn ($q) => $q->where('name', 'ilike', "%{$search}%")->orWhere('email', 'ilike', "%{$search}%")))->when($request->status, fn ($q, $status) => $q->where('account_status', $status))->latest(); return response()->json(['data' => $query->paginate(min($request->integer('per_page', 20), 100))]); }
    public function store(Request $request) { abort_unless($request->user()->hasPermission('users.create'), 403); $data = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email|unique:users,email', 'auth_role' => 'required|exists:roles,slug']); abort_if($data['auth_role'] === 'super_admin' && !$request->user()->hasRole('super_admin'), 403, 'Only a Super Admin can create another Super Admin.'); $user = User::create([...$data, 'password' => str()->random(32), 'account_status' => 'pending']); $user->roles()->sync([Role::where('slug', $data['auth_role'])->value('id')]); return response()->json(['data' => $user->load('roles')], 201); }
    public function show(User $user) { return response()->json(['data' => $user->load(['roles', 'member'])]); }
    public function update(Request $request, User $user) { abort_unless($request->user()->hasPermission('users.update'), 403); $data = $request->validate(['name' => 'sometimes|string|max:120', 'auth_role' => 'sometimes|exists:roles,slug', 'account_status' => 'sometimes|in:pending,active,suspended,rejected,archived']); if (($data['auth_role'] ?? null) === 'super_admin' && !$request->user()->hasRole('super_admin')) abort(403, 'Only a Super Admin can assign the Super Admin role.'); if ($user->hasRole('super_admin') && $request->user()->id !== $user->id && (($data['account_status'] ?? null) === 'suspended' || (($data['auth_role'] ?? null) && $data['auth_role'] !== 'super_admin')) && User::where('auth_role', 'super_admin')->where('account_status', 'active')->count() <= 1) abort(422, 'The last active Super Admin is protected.'); $user->update($data); if (isset($data['auth_role'])) { $user->roles()->sync([Role::where('slug', $data['auth_role'])->value('id')]); } return response()->json(['data' => $user->fresh(['roles', 'member'])]); }
    public function approve(Request $request, User $user) { abort_unless($request->user()->hasPermission('users.update'), 403); $user->update(['account_status' => 'active']); DB::table('account_approvals')->where('user_id', $user->id)->latest('id')->limit(1)->update(['decision' => 'approved', 'reviewer_id' => $request->user()->id, 'reviewed_at' => now(), 'reason' => $request->input('reason')]); return response()->json(['message' => 'Account approved.']); }
    public function suspend(Request $request, User $user) { abort_unless($request->user()->hasPermission('users.suspend'), 403); abort_if($user->hasRole('super_admin') && User::where('auth_role', 'super_admin')->where('account_status', 'active')->count() <= 1, 422, 'The last active Super Admin cannot be suspended.'); $user->update(['account_status' => 'suspended', 'suspended_at' => now(), 'suspension_reason' => $request->input('reason')]); $user->tokens()->delete(); return response()->json(['message' => 'Account suspended.']); }
    public function activate(Request $request, User $user) { abort_unless($request->user()->hasPermission('users.suspend'), 403); $user->update(['account_status' => 'active', 'suspended_at' => null, 'suspension_reason' => null]); return response()->json(['message' => 'Account activated.']); }
    public function roles(Request $request) { abort_unless($request->user()->hasPermission('roles.view'), 403); return response()->json(['data' => Role::with('permissions')->orderBy('name')->get()]); }
    public function permissions(Request $request) { abort_unless($request->user()->hasPermission('roles.view'), 403); return response()->json(['data' => Permission::orderBy('slug')->get()]); }
    public function auditLogs(Request $request) { abort_unless($request->user()->hasPermission('audit.view'), 403); return response()->json(['data' => DB::table('security_events')->latest('created_at')->paginate(50)]); }
}
