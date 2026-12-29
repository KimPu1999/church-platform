<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportManagementController extends Controller
{
    public function overview(Request $request)
    {
        $this->permission($request, 'reports.view');
        $annual = DB::table('report_definitions')->where('key', 'annual_church_report')->value('id');
        return response()->json(['data' => [
            'total_report_types' => DB::table('report_definitions')->where('active', true)->count(),
            'generated_reports' => DB::table('report_runs')->where('status', 'completed')->count(),
            'reports_this_month' => DB::table('report_runs')->where('created_at', '>=', now()->startOfMonth())->count(),
            'annual_reports' => $annual ? DB::table('report_runs')->where('status', 'completed')->where('report_definition_id', $annual)->count() : 0,
            'pending_approvals' => DB::table('report_approval_requests')->where('decision', 'pending')->count(),
            'scheduled_reports' => DB::table('report_schedules')->where('active', true)->count(),
            'completed_exports' => DB::table('report_exports')->where('status', 'completed')->count(),
            'failed_jobs' => DB::table('report_runs')->where('status', 'failed')->count(),
        ], 'recent_runs' => DB::table('report_runs')->join('report_definitions', 'report_definitions.id', '=', 'report_runs.report_definition_id')->select('report_runs.*', 'report_definitions.name')->latest('report_runs.created_at')->limit(8)->get()]);
    }

    public function executive(Request $request)
    {
        $this->permission($request, 'reports.executive.view');
        return response()->json(['data' => [
            'members' => ['total' => DB::table('members')->count(), 'active' => DB::table('members')->where('status', 'active')->count(), 'inactive' => DB::table('members')->where('status', 'inactive')->count()],
            'families' => DB::table('families')->count(), 'fellowships' => DB::table('fellowships')->count(),
            'events' => DB::table('events')->whereNull('archived_at')->count(), 'announcements' => DB::table('announcements')->where('is_published', true)->count(),
            'sermons' => DB::table('sermons')->count(), 'finance' => ['income' => DB::table('finance_transactions')->where('status', 'posted')->sum('amount'), 'expenses' => DB::table('finance_expense_requests')->where('status', 'posted')->sum('amount')],
        ]]);
    }

    public function catalog(Request $request) { $this->permission($request, 'reports.view'); return response()->json(['data' => DB::table('report_definitions')->join('report_categories', 'report_categories.id', '=', 'report_definitions.category_id')->where('report_definitions.active', true)->select('report_definitions.*', 'report_categories.name as category_name')->orderBy('report_categories.display_order')->orderBy('report_definitions.name')->get()]); }
    public function runs(Request $request) { $this->permission($request, 'reports.view'); return response()->json(['data' => DB::table('report_runs')->join('report_definitions', 'report_definitions.id', '=', 'report_runs.report_definition_id')->select('report_runs.*', 'report_definitions.key', 'report_definitions.name')->latest('report_runs.created_at')->paginate(25)]); }
    public function generate(Request $request) { $this->permission($request, 'reports.generate'); $data = $request->validate(['report_key' => 'required|exists:report_definitions,key', 'reporting_start' => 'nullable|date', 'reporting_end' => 'nullable|date|after_or_equal:reporting_start', 'filters' => 'nullable|array']); $definition = DB::table('report_definitions')->where('key', $data['report_key'])->firstOrFail(); $id = DB::table('report_runs')->insertGetId(['report_definition_id' => $definition->id, 'requested_by' => $request->user()->id, 'reporting_start' => $data['reporting_start'] ?? null, 'reporting_end' => $data['reporting_end'] ?? null, 'filter_config' => json_encode($data['filters'] ?? []), 'status' => 'queued', 'created_at' => now(), 'updated_at' => now()]); return response()->json(['data' => DB::table('report_runs')->find($id)], 201); }
    public function run(Request $request, int $id) { $this->permission($request, 'reports.view'); return response()->json(['data' => DB::table('report_runs')->join('report_definitions', 'report_definitions.id', '=', 'report_runs.report_definition_id')->where('report_runs.id', $id)->select('report_runs.*', 'report_definitions.name', 'report_definitions.key')->firstOrFail()]); }
    public function export(Request $request, int $id) { $this->permission($request, 'reports.export'); $format = $request->validate(['format' => 'required|in:pdf,xlsx,csv'])['format']; $run = DB::table('report_runs')->where('id', $id)->firstOrFail(); $export = DB::table('report_exports')->insertGetId(['report_run_id' => $run->id, 'format' => $format, 'status' => 'queued', 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]); return response()->json(['data' => DB::table('report_exports')->find($export)], 202); }
    public function custom(Request $request) { $this->permission($request, 'reports.custom.manage'); return response()->json(['data' => DB::table('custom_report_definitions')->where('created_by', $request->user()->id)->latest()->paginate(25)]); }
    public function storeCustom(Request $request) { $this->permission($request, 'reports.custom.manage'); $data = $request->validate(['name' => 'required|string|max:180', 'description' => 'nullable|string|max:2000', 'configuration' => 'required|array']); $id = DB::table('custom_report_definitions')->insertGetId([...$data, 'configuration' => json_encode($data['configuration']), 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]); return response()->json(['data' => DB::table('custom_report_definitions')->find($id)], 201); }
    private function permission(Request $request, string $permission): void { abort_unless($request->user()?->hasPermission($permission), 403, 'You do not have permission to access reports.'); }
}
