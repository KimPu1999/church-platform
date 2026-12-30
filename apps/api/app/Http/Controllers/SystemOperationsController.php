<?php

namespace App\Http\Controllers;

use App\Services\SystemHealth\SystemHealthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SystemOperationsController extends Controller
{
    public function __construct(private readonly SystemHealthService $health) {}

    public function dashboard(Request $request)
    {
        $this->allow($request);
        return response()->json(['data' => [
            'health' => $this->snapshot($request),
            'latest_backup' => DB::table('backup_runs')->latest('created_at')->first(),
            'backup_counts' => DB::table('backup_runs')->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->get(),
            'open_alerts' => DB::table('security_alerts')->where('status', 'open')->count(),
            'open_incidents' => DB::table('security_incidents')->where('status', 'open')->count(),
            'latest_deployment' => DB::table('deployment_runs')->latest('created_at')->first(),
        ]]);
    }

    public function health(Request $request) { $this->allow($request); return response()->json(['data' => $this->snapshot($request)]); }
    public function check(Request $request) { $this->allow($request); return response()->json(['data' => $this->snapshot($request, true)]); }
    public function services(Request $request) { $this->allow($request); return response()->json(['data' => $this->health->check()]); }

    public function alerts(Request $request) { $this->allow($request); return response()->json(['data' => DB::table('security_alerts')->latest()->paginate(25)]); }
    public function updateAlert(Request $request, int $id)
    {
        $this->allow($request); $status = $request->validate(['status' => 'required|in:open,acknowledged,resolved'])['status'];
        DB::table('security_alerts')->where('id', $id)->update(['status' => $status, 'resolved_at' => $status === 'resolved' ? now() : null, 'resolved_by' => $status === 'resolved' ? $request->user()->id : null, 'updated_at' => now()]);
        return response()->json(['data' => DB::table('security_alerts')->find($id)]);
    }

    public function resolveAlert(Request $request, int $id)
    {
        $request->merge(['status' => 'resolved']);
        return $this->updateAlert($request, $id);
    }

    public function backups(Request $request) { $this->allow($request); return response()->json(['data' => DB::table('backup_runs')->latest()->paginate(25)]); }
    public function requestBackup(Request $request)
    {
        $this->allow($request); $type = $request->validate(['backup_type' => 'required|in:postgres,media,full'])['backup_type'];
        $id = DB::table('backup_runs')->insertGetId(['backup_type' => $type, 'status' => 'queued', 'storage_class' => 'private', 'requested_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('backup_runs')->find($id), 'message' => 'Backup request queued for the deployment worker.'], 202);
    }
    public function backup(Request $request, int $id) { $this->allow($request); return response()->json(['data' => DB::table('backup_runs')->findOrFail($id), 'verifications' => DB::table('backup_verifications')->where('backup_run_id', $id)->latest()->get()]); }
    public function verifyBackup(Request $request, int $id)
    {
        $this->allow($request); $run = DB::table('backup_runs')->findOrFail($id);
        $status = $run->status === 'succeeded' && filled($run->sha256) ? 'verified' : 'not_verified';
        $verification = DB::table('backup_verifications')->insertGetId(['backup_run_id' => $id, 'status' => $status, 'details' => json_encode(['reason' => $status === 'verified' ? 'Recorded checksum is present.' : 'Backup has not completed with a recorded checksum.']), 'verified_at' => now(), 'verified_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('backup_verifications')->find($verification)], $status === 'verified' ? 200 : 422);
    }

    public function schedules(Request $request) { $this->allow($request); return response()->json(['data' => DB::table('backup_schedules')->latest()->paginate(25)]); }
    public function storeSchedule(Request $request)
    {
        $this->allow($request); $data = $request->validate(['name' => 'required|string|max:120', 'backup_type' => 'required|in:postgres,media,full', 'frequency' => 'required|in:hourly,daily,weekly,monthly', 'retention_days' => 'required|integer|min:1|max:3650']);
        $data += ['destination_class' => 'private', 'active' => true, 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()];
        $id = DB::table('backup_schedules')->insertGetId($data); return response()->json(['data' => DB::table('backup_schedules')->find($id)], 201);
    }

    public function restoreTests(Request $request) { $this->allow($request); return response()->json(['data' => DB::table('backup_verifications')->latest()->paginate(25)]); }
    public function requestRestoreTest(Request $request) { $this->allow($request); return response()->json(['data' => ['status' => 'planned', 'message' => 'Restore tests must run against an isolated database by an operator.']], 202); }
    public function incidents(Request $request) { $this->allow($request); return response()->json(['data' => DB::table('security_incidents')->latest()->paginate(25)]); }
    public function storeIncident(Request $request)
    {
        $this->allow($request); $data = $request->validate(['title' => 'required|string|max:180', 'severity' => 'required|in:low,medium,high,critical', 'description' => 'required|string|max:10000']);
        $data += ['incident_reference' => 'YBC-INC-'.strtoupper(Str::random(8)), 'reported_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()];
        $id = DB::table('security_incidents')->insertGetId($data); return response()->json(['data' => DB::table('security_incidents')->find($id)], 201);
    }
    public function logs(Request $request) { $this->allow($request); return response()->json(['data' => DB::table('audit_logs')->latest('created_at')->paginate(50)]); }
    public function readiness(Request $request)
    {
        $this->allow($request); $health = $this->health->check(); $latest = DB::table('backup_runs')->where('status', 'succeeded')->latest('completed_at')->first();
        $checks = ['debug_disabled' => !config('app.debug'), 'database_ok' => ($health['postgresql']['status'] ?? null) === 'ok', 'storage_writable' => ($health['storage']['status'] ?? null) === 'ok', 'verified_backup_recorded' => $latest !== null];
        return response()->json(['data' => ['status' => !in_array(false, $checks, true) ? 'ready' : 'attention_required', 'checks' => $checks, 'health' => $health, 'latest_verified_backup' => $latest]]);
    }
    public function settings(Request $request)
    {
        $this->allow($request); return response()->json(['data' => DB::table('system_settings')->orderBy('key')->get()->mapWithKeys(fn ($row) => [$row->key => json_decode($row->value ?? 'null', true)])]);
    }
    public function updateSettings(Request $request)
    {
        $this->allow($request); $data = $request->validate(['maintenance_mode' => 'nullable|boolean', 'backup_retention_days' => 'nullable|integer|min:1|max:3650', 'health_check_interval' => 'nullable|integer|min:30|max:86400']);
        foreach ($data as $key => $value) DB::table('system_settings')->updateOrInsert(['key' => $key], ['value' => json_encode($value), 'updated_by' => $request->user()->id, 'updated_at' => now(), 'created_at' => now()]);
        return $this->settings($request);
    }

    private function snapshot(Request $request, bool $persist = false): array
    {
        $data = $this->health->check();
        if ($persist) foreach ($data as $service => $details) if (is_array($details) && isset($details['status'])) DB::table('system_health_checks')->insert(['service' => $service, 'status' => $details['status'], 'details' => json_encode($details), 'checked_at' => now(), 'checked_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return $data;
    }
    private function allow(Request $request): void { abort_unless($request->user()?->hasPermission('system_health.view') || $request->user()?->hasPermission('reports.view'), 403, 'You do not have permission to manage system operations.'); }
}
