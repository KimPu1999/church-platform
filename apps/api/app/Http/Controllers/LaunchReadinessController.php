<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LaunchReadinessController extends Controller
{
    public function overview(Request $request)
    {
        $this->allow($request, 'launch.readiness.view');
        $checks = DB::table('launch_checklists')->get();
        return response()->json(['data' => [
            'kpis' => [
                'verified_modules' => $checks->where('status', 'verified')->count(),
                'pending_uat_scenarios' => DB::table('uat_scenarios')->whereNotIn('status', ['passed', 'verified'])->count(),
                'open_critical_defects' => DB::table('release_defects')->where('severity', 'critical')->whereNotIn('status', ['resolved', 'closed'])->count(),
                'configuration_pending' => DB::table('church_configuration_items')->whereNotIn('status', ['configured', 'verified'])->count(),
                'training_completion' => (int) (DB::table('launch_training_progress')->avg('completion_percent') ?? 0),
            ],
            'status' => $checks->where('release_blocker', true)->whereNotIn('status', ['verified'])->isEmpty() ? 'ready_with_conditions' : 'attention_required',
            'checklist_summary' => $checks->groupBy('status')->map->count(),
            'uat_summary' => DB::table('uat_scenarios')->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->get(),
            'defect_summary' => DB::table('release_defects')->select('severity', 'status', DB::raw('COUNT(*) as total'))->groupBy('severity', 'status')->get(),
            'recent_approvals' => DB::table('launch_approvals')->latest('created_at')->limit(8)->get(),
        ]]);
    }

    public function checklist(Request $request)
    {
        $this->allow($request, 'launch.readiness.view');
        return response()->json(['data' => DB::table('launch_checklists')->orderBy('category')->orderBy('id')->get()]);
    }

    public function updateChecklist(Request $request, int $id)
    {
        $this->allow($request, 'launch.readiness.manage');
        $data = $request->validate(['status' => 'required|in:verified,failed,partially_verified,not_tested,not_configured,manual_review_required', 'evidence' => 'nullable|string|max:10000', 'notes' => 'nullable|string|max:10000']);
        DB::table('launch_checklists')->whereKey($id)->update($data + ['checked_by' => $request->user()->id, 'checked_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('launch_checklists')->findOrFail($id)]);
    }

    public function scenarios(Request $request)
    {
        $this->allow($request, 'launch.uat.view');
        return response()->json(['data' => DB::table('uat_scenarios')->latest('module')->paginate(50)]);
    }

    public function runScenario(Request $request, int $id)
    {
        $this->allow($request, 'launch.uat.manage');
        $data = $request->validate(['status' => 'required|in:passed,failed,blocked,not_tested', 'notes' => 'nullable|string|max:10000', 'evidence' => 'nullable|string|max:10000']);
        $scenario = DB::table('uat_scenarios')->findOrFail($id);
        $now = now();
        DB::transaction(function () use ($request, $data, $scenario, $now) {
            DB::table('uat_test_runs')->insert(['scenario_id' => $scenario->id, 'status' => $data['status'], 'notes' => $data['notes'] ?? null, 'evidence' => $data['evidence'] ?? null, 'run_by' => $request->user()->id, 'started_at' => $now, 'completed_at' => $now, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('uat_scenarios')->where('id', $scenario->id)->update(['status' => $data['status'], 'evidence' => $data['evidence'] ?? null, 'last_run_at' => $now, 'last_run_by' => $request->user()->id, 'updated_at' => $now]);
        });
        return response()->json(['data' => DB::table('uat_scenarios')->findOrFail($id)]);
    }

    public function defects(Request $request)
    {
        $this->allow($request, 'launch.readiness.view');
        return response()->json(['data' => DB::table('release_defects')->latest()->paginate(50)]);
    }

    public function storeDefect(Request $request)
    {
        $this->allow($request, 'launch.defects.manage');
        $data = $request->validate(['title' => 'required|string|max:180', 'severity' => 'required|in:low,medium,high,critical', 'description' => 'required|string|max:10000', 'owner_role' => 'nullable|string|max:120']);
        $data += ['reference' => 'YBC-DEF-'.strtoupper(Str::random(8)), 'discovered_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()];
        $id = DB::table('release_defects')->insertGetId($data);
        return response()->json(['data' => DB::table('release_defects')->find($id)], 201);
    }

    public function updateDefect(Request $request, int $id)
    {
        $this->allow($request, 'launch.defects.manage');
        $data = $request->validate(['status' => 'required|in:open,accepted,risk_accepted,resolved,closed', 'resolution' => 'nullable|string|max:10000']);
        DB::table('release_defects')->whereKey($id)->update($data + ['resolved_at' => in_array($data['status'], ['resolved', 'closed'], true) ? now() : null, 'updated_at' => now()]);
        return response()->json(['data' => DB::table('release_defects')->findOrFail($id)]);
    }

    public function configuration(Request $request)
    {
        $this->allow($request, 'launch.configuration.manage');
        return response()->json(['data' => DB::table('church_configuration_items')->select(['id', 'reference', 'config_key', 'label', 'status', 'owner_role', 'notes', 'configured_at'])->latest()->get()]);
    }

    public function saveConfiguration(Request $request)
    {
        $this->allow($request, 'launch.configuration.manage');
        $data = $request->validate(['config_key' => 'required|string|max:120', 'label' => 'required|string|max:180', 'status' => 'required|in:pending,configured,verified,blocked', 'owner_role' => 'nullable|string|max:120', 'notes' => 'nullable|string|max:4000']);
        $id = DB::table('church_configuration_items')->where('config_key', $data['config_key'])->value('id');
        $payload = $data + ['configured_by' => $request->user()->id, 'configured_at' => in_array($data['status'], ['configured', 'verified'], true) ? now() : null, 'updated_at' => now()];
        if ($id) DB::table('church_configuration_items')->whereKey($id)->update($payload); else { $payload += ['reference' => 'YBC-CFG-'.strtoupper(Str::random(8)), 'created_at' => now()]; $id = DB::table('church_configuration_items')->insertGetId($payload); }
        return response()->json(['data' => DB::table('church_configuration_items')->find($id)]);
    }

    public function training(Request $request)
    {
        $this->allow($request, 'launch.training.view');
        return response()->json(['data' => DB::table('launch_training_progress')->latest()->get()]);
    }

    public function saveTraining(Request $request)
    {
        $this->allow($request, 'launch.training.manage');
        $data = $request->validate(['audience' => 'required|string|max:120', 'topic' => 'required|string|max:180', 'status' => 'required|in:not_started,in_progress,completed', 'completion_percent' => 'required|integer|min:0|max:100', 'notes' => 'nullable|string|max:4000']);
        $id = DB::table('launch_training_progress')->where(['audience' => $data['audience'], 'topic' => $data['topic']])->value('id');
        $payload = $data + ['owner_id' => $request->user()->id, 'updated_at' => now()];
        if ($id) DB::table('launch_training_progress')->whereKey($id)->update($payload); else { $payload += ['reference' => 'YBC-TRN-'.strtoupper(Str::random(8)), 'created_at' => now()]; $id = DB::table('launch_training_progress')->insertGetId($payload); }
        return response()->json(['data' => DB::table('launch_training_progress')->find($id)]);
    }

    public function approvals(Request $request)
    {
        $this->allow($request, 'launch.approvals.manage');
        return response()->json(['data' => DB::table('launch_approvals')->latest()->paginate(50)]);
    }

    public function storeApproval(Request $request)
    {
        $this->allow($request, 'launch.approvals.manage');
        $data = $request->validate(['area' => 'required|string|max:120', 'decision' => 'required|in:pending,approved,rejected,conditional', 'notes' => 'nullable|string|max:10000']);
        $id = DB::table('launch_approvals')->insertGetId($data + ['reference' => 'YBC-APR-'.strtoupper(Str::random(8)), 'approver_id' => $request->user()->id, 'decided_at' => $data['decision'] === 'pending' ? null : now(), 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('launch_approvals')->find($id)], 201);
    }

    public function releaseHistory(Request $request)
    {
        $this->allow($request, 'launch.readiness.view');
        return response()->json(['data' => DB::table('deployment_runs')->latest()->paginate(25)]);
    }

    public function monitoring(Request $request)
    {
        $this->allow($request, 'launch.monitoring.view');
        return response()->json(['data' => [
            'health_checks' => DB::table('system_health_checks')->latest('checked_at')->limit(20)->get(),
            'latest_backup' => DB::table('backup_runs')->latest('created_at')->first(),
            'open_security_incidents' => DB::table('security_incidents')->where('status', 'open')->count(),
            'open_support_incidents' => DB::table('launch_support_incidents')->where('status', 'open')->count(),
            'failed_jobs' => DB::table('failed_jobs')->count(),
        ]]);
    }

    public function supportIncidents(Request $request)
    {
        $this->allow($request, 'launch.support.manage');
        return response()->json(['data' => DB::table('launch_support_incidents')->latest()->paginate(50)]);
    }

    public function storeSupportIncident(Request $request)
    {
        $this->allow($request, 'launch.support.manage');
        $data = $request->validate(['title' => 'required|string|max:180', 'severity' => 'required|in:low,medium,high,critical', 'description' => 'required|string|max:10000', 'owner_role' => 'nullable|string|max:120']);
        $id = DB::table('launch_support_incidents')->insertGetId($data + ['reference' => 'YBC-SUP-'.strtoupper(Str::random(8)), 'reported_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('launch_support_incidents')->find($id)], 201);
    }

    public function updateSupportIncident(Request $request, int $id)
    {
        $this->allow($request, 'launch.support.manage');
        $data = $request->validate(['status' => 'required|in:open,investigating,resolved,closed']);
        DB::table('launch_support_incidents')->whereKey($id)->update($data + ['resolved_at' => in_array($data['status'], ['resolved', 'closed'], true) ? now() : null, 'updated_at' => now()]);
        return response()->json(['data' => DB::table('launch_support_incidents')->findOrFail($id)]);
    }

    private function allow(Request $request, string $permission): void
    {
        abort_unless($request->user()?->hasPermission($permission), 403, 'You do not have permission to access launch readiness.');
    }
}
