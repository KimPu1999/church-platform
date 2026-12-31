<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AnalyticsController extends Controller
{
    public function overview(Request $request) { return $this->dashboard($request, false); }
    public function executive(Request $request) { return $this->dashboard($request, true); }

    public function membership(Request $request) { return $this->dataset($request, 'membership', 'analytics.membership.view'); }
    public function worship(Request $request) { return $this->dataset($request, 'worship', 'analytics.worship.view'); }
    public function ministries(Request $request) { return $this->dataset($request, 'ministries', 'analytics.ministries.view'); }
    public function volunteers(Request $request) { return $this->dataset($request, 'volunteers', 'analytics.volunteers.view'); }
    public function education(Request $request) { return $this->dataset($request, 'education', 'analytics.education.view'); }
    public function finance(Request $request) { return $this->dataset($request, 'finance', 'analytics.finance.view'); }
    public function assets(Request $request) { return $this->dataset($request, 'assets', 'analytics.assets.view'); }
    public function facilities(Request $request) { return $this->dataset($request, 'facilities', 'analytics.facilities.view'); }
    public function events(Request $request) { return $this->dataset($request, 'events', 'analytics.events.view'); }
    public function media(Request $request) { return $this->dataset($request, 'media', 'analytics.media.view'); }
    public function operations(Request $request) { return $this->dataset($request, 'operations', 'analytics.operations.view'); }
    public function security(Request $request) { return $this->dataset($request, 'security', 'analytics.security.view'); }

    public function metricDefinitions(Request $request)
    {
        $this->allow($request, 'analytics.overview.view');
        return response()->json(['data' => DB::table('analytics_metric_definitions')->where('status', 'active')->orderBy('source_module')->orderBy('name')->get()]);
    }

    public function dataQuality(Request $request)
    {
        $this->allow($request, 'analytics.data_quality.view');
        $results = DB::table('analytics_data_quality_results as r')->join('analytics_data_quality_checks as c', 'c.id', '=', 'r.check_id')->select('r.*', 'c.code', 'c.name')->latest('r.checked_at')->limit(50)->get();
        return response()->json(['data' => ['checks' => DB::table('analytics_data_quality_checks')->where('status', 'active')->get(), 'latest_results' => $results]]);
    }

    public function runDataQuality(Request $request)
    {
        $this->allow($request, 'analytics.data_quality.view');
        $checks = DB::table('analytics_data_quality_checks')->where('status', 'active')->get();
        $now = now(); $results = [];
        foreach ($checks as $check) {
            [$status, $issues, $summary] = match ($check->code) {
                'required_membership_status' => $this->qualityMembers(),
                'attendance_dates' => $this->qualityAttendance(),
                'finance_posted_amounts' => $this->qualityFinance(),
                default => ['not_checked', 0, 'This check requires an operator review against the configured facility source.'],
            };
            $id = DB::table('analytics_data_quality_results')->insertGetId(['check_id' => $check->id, 'status' => $status, 'issue_count' => $issues, 'summary' => $summary, 'run_by' => $request->user()->id, 'checked_at' => $now, 'created_at' => $now, 'updated_at' => $now]);
            $results[] = DB::table('analytics_data_quality_results')->find($id);
        }
        $this->audit($request, 'data_quality_check_run', 'analytics_data_quality_results', null, 'Read-only data quality checks executed.');
        return response()->json(['data' => $results]);
    }

    public function dashboards(Request $request)
    {
        $this->allow($request, 'analytics.overview.view');
        return response()->json(['data' => DB::table('analytics_dashboards')->where(fn ($q) => $q->where('visibility', 'shared')->orWhere('owner_id', $request->user()->id))->latest()->paginate(25)]);
    }

    public function storeDashboard(Request $request)
    {
        $this->allow($request, 'analytics.dashboards.manage');
        $data = $request->validate(['name' => 'required|string|max:180', 'name_my' => 'nullable|string|max:180', 'filters' => 'nullable|array', 'visibility' => 'required|in:private,shared']);
        $id = DB::table('analytics_dashboards')->insertGetId($data + ['reference' => 'YBC-DASH-'.strtoupper(Str::random(8)), 'owner_id' => $request->user()->id, 'filters' => json_encode($data['filters'] ?? []), 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, 'dashboard_created', 'analytics_dashboards', (string) $id, 'Dashboard metadata created.');
        return response()->json(['data' => DB::table('analytics_dashboards')->find($id)], 201);
    }

    public function reports(Request $request)
    {
        $this->allow($request, 'analytics.overview.view');
        return response()->json(['data' => DB::table('analytics_saved_reports')->where('owner_id', $request->user()->id)->latest()->paginate(25)]);
    }

    public function storeReport(Request $request)
    {
        $this->allow($request, 'analytics.reports.create');
        $data = $request->validate(['name' => 'required|string|max:180', 'description' => 'nullable|string|max:2000', 'dataset' => 'required|in:membership,worship,ministries,volunteers,education,finance,assets,facilities,events,media,operations,security', 'configuration' => 'required|array', 'visibility' => 'required|in:private,shared']);
        $required = 'analytics.'.($data['dataset'] === 'finance' ? 'finance' : $data['dataset']).'.view'; $this->allow($request, $required);
        $id = DB::table('analytics_saved_reports')->insertGetId($data + ['reference' => 'YBC-RPT-'.strtoupper(Str::random(8)), 'owner_id' => $request->user()->id, 'configuration' => json_encode($data['configuration']), 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, 'report_created', 'analytics_saved_reports', (string) $id, 'Approved dataset report definition created.');
        return response()->json(['data' => DB::table('analytics_saved_reports')->find($id)], 201);
    }

    public function previewReport(Request $request, int $id)
    {
        $this->allow($request, 'analytics.overview.view');
        $report = DB::table('analytics_saved_reports')->where(fn ($q) => $q->where('owner_id', $request->user()->id)->orWhere('visibility', 'shared'))->findOrFail($id);
        $required = 'analytics.'.($report->dataset === 'finance' ? 'finance' : $report->dataset).'.view'; $this->allow($request, $required);
        return $this->dataset($request, $report->dataset, $required, ['report' => ['id' => $report->id, 'name' => $report->name, 'configuration' => json_decode($report->configuration, true) ?: []]]);
    }

    public function exportReport(Request $request, int $id)
    {
        $this->allow($request, 'analytics.reports.export');
        $report = DB::table('analytics_saved_reports')->where(fn ($q) => $q->where('owner_id', $request->user()->id)->orWhere('visibility', 'shared'))->findOrFail($id);
        $request->validate(['format' => 'required|in:csv,xlsx,pdf']);
        $required = 'analytics.'.($report->dataset === 'finance' ? 'finance' : $report->dataset).'.view'; $this->allow($request, $required);
        $id = DB::table('analytics_export_records')->insertGetId(['reference' => 'YBC-EXP-'.strtoupper(Str::random(8)), 'requested_by' => $request->user()->id, 'dataset' => $report->dataset, 'format' => $request->string('format')->toString(), 'filters' => $report->configuration, 'status' => 'queued', 'expires_at' => now()->addDays(7), 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, 'report_export_requested', 'analytics_export_records', (string) $id, 'Private export queued; generation requires the approved worker.');
        return response()->json(['data' => DB::table('analytics_export_records')->find($id)], 202);
    }

    public function schedules(Request $request)
    {
        $this->allow($request, 'analytics.reports.schedule');
        return response()->json(['data' => DB::table('analytics_report_schedules as s')->join('analytics_saved_reports as r', 'r.id', '=', 's.report_id')->where('s.created_by', $request->user()->id)->select('s.*', 'r.name', 'r.dataset')->latest('s.created_at')->paginate(25)]);
    }

    public function storeSchedule(Request $request)
    {
        $this->allow($request, 'analytics.reports.schedule');
        $data = $request->validate(['report_id' => 'required|exists:analytics_saved_reports,id', 'frequency' => 'required|in:weekly,monthly,quarterly', 'timezone' => 'nullable|timezone', 'next_run_at' => 'nullable|date', 'recipients' => 'required|array|max:20', 'format' => 'required|in:csv,xlsx,pdf']);
        $report = DB::table('analytics_saved_reports')->where('owner_id', $request->user()->id)->findOrFail($data['report_id']);
        $id = DB::table('analytics_report_schedules')->insertGetId($data + ['created_by' => $request->user()->id, 'timezone' => $data['timezone'] ?? 'Asia/Yangon', 'status' => 'paused', 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, 'report_schedule_created', 'analytics_report_schedules', (string) $id, 'Schedule created in paused state pending operator activation.');
        return response()->json(['data' => DB::table('analytics_report_schedules')->find($id), 'report' => ['id' => $report->id, 'dataset' => $report->dataset]], 201);
    }

    public function auditLogs(Request $request)
    {
        $this->allow($request, 'analytics.security.view');
        return response()->json(['data' => DB::table('analytics_audit_logs')->latest()->paginate(50)]);
    }

    private function dashboard(Request $request, bool $executive)
    {
        $this->allow($request, $executive ? 'analytics.executive.view' : 'analytics.overview.view');
        $period = $this->period($request);
        $metrics = [];
        foreach (['active_members' => 'analytics.membership.view', 'new_members' => 'analytics.membership.view', 'worship_attendance' => 'analytics.worship.view', 'active_ministries' => 'analytics.ministries.view', 'education_enrollment' => 'analytics.education.view', 'registered_assets' => 'analytics.assets.view', 'open_incidents' => 'analytics.operations.view', 'open_security_alerts' => 'analytics.security.view'] as $code => $permission) {
            $metrics[$code] = $this->authorized($request, $permission) ? $this->metric($code, $period) : ['authorized' => false, 'value' => null, 'unit' => 'count'];
        }
        if ($this->authorized($request, 'analytics.events.view')) $metrics['upcoming_events'] = ['code' => 'upcoming_events'] + $this->metricValue(fn () => DB::table('events')->where('starts_at', '>=', now())->count());
        if ($this->authorized($request, 'analytics.hr.view')) $metrics['active_staff'] = ['code' => 'active_staff'] + $this->metricValue(fn () => DB::table('church_staff')->where('employment_status', 'active')->count());
        if ($this->authorized($request, 'analytics.finance.view')) {
            $metrics['posted_income'] = $this->metric('posted_income', $period); $metrics['posted_expenses'] = $this->metric('posted_expenses', $period);
        }
        return response()->json(['data' => ['period' => $period, 'timezone' => config('app.timezone', 'Asia/Yangon'), 'last_updated_at' => now()->toIso8601String(), 'metrics' => $metrics, 'insights' => $this->insights($metrics), 'data_quality' => DB::table('analytics_data_quality_results')->latest('checked_at')->limit(5)->get()]]);
    }

    private function dataset(Request $request, string $dataset, string $permission, array $extra = [])
    {
        $this->allow($request, $permission); $period = $this->period($request); $metrics = [];
        $codes = match ($dataset) {
            'membership' => ['active_members', 'new_members'], 'worship' => ['worship_attendance'], 'ministries' => ['active_ministries'],
            'education' => ['education_enrollment'], 'finance' => ['posted_income', 'posted_expenses'], 'assets' => ['registered_assets'],
            'operations' => ['open_incidents'], 'security' => ['open_security_alerts'], default => [],
        };
        foreach ($codes as $code) $metrics[$code] = $this->metric($code, $period);
        if ($dataset === 'events') $metrics = ['published_events' => $this->metricValue(fn () => DB::table('events')->where('is_public', true)->count()), 'upcoming_events' => $this->metricValue(fn () => DB::table('events')->where('starts_at', '>=', now())->count())];
        if ($dataset === 'media') $metrics = ['published_sermons' => $this->metricValue(fn () => DB::table('sermons')->where('is_public', true)->count()), 'published_albums' => $this->metricValue(fn () => DB::table('photo_albums')->count())];
        if ($dataset === 'volunteers') $metrics = ['confirmed_assignments' => $this->metricValue(fn () => Schema::hasTable('event_volunteer_assignments') ? DB::table('event_volunteer_assignments')->where('confirmation_status', 'confirmed')->count() : null), 'unfilled_roles' => $this->metricValue(fn () => Schema::hasTable('event_volunteer_shifts') ? DB::table('event_volunteer_shifts')->where('status', 'open')->count() : null)];
        if ($dataset === 'facilities') $metrics = ['confirmed_bookings' => $this->metricValue(fn () => Schema::hasTable('venue_bookings') ? DB::table('venue_bookings')->whereIn('status', ['approved', 'confirmed'])->where('booking_start_at', '>=', $period['start'])->where('booking_start_at', '<=', $period['end'].' 23:59:59')->count() : null)];
        return response()->json(['data' => $extra + ['dataset' => $dataset, 'period' => $period, 'metrics' => $metrics, 'definitions' => DB::table('analytics_metric_definitions')->whereIn('code', array_keys($metrics))->get()]]);
    }

    private function metric(string $code, array $period): array
    {
        $value = match ($code) {
            'active_members' => $this->metricValue(fn () => DB::table('members')->when(Schema::hasColumn('members', 'archived_at'), fn ($q) => $q->whereNull('archived_at'))->where('status', 'active')->count()),
            'new_members' => $this->metricValue(fn () => DB::table('members')->whereBetween('created_at', [$period['start'], $period['end'].' 23:59:59'])->count()),
            'worship_attendance' => $this->metricValue(fn () => Schema::hasTable('attendance_records') ? DB::table('attendance_records')->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')->where('attendance_records.status', 'present')->whereBetween('attendance_sessions.session_date', [$period['start'], $period['end']])->count() : null),
            'active_ministries' => $this->metricValue(fn () => DB::table('ministries')->where('status', 'active')->count()),
            'education_enrollment' => $this->metricValue(fn () => Schema::hasTable('education_enrollments') ? DB::table('education_enrollments')->where('approval_status', 'approved')->count() : null),
            'posted_income' => $this->metricValue(fn () => DB::table('finance_transactions')->where('status', 'posted')->whereBetween('created_at', [$period['start'], $period['end'].' 23:59:59'])->sum('amount'), 'MMK'),
            'posted_expenses' => $this->metricValue(fn () => DB::table('finance_expense_requests')->where('status', 'posted')->whereBetween('created_at', [$period['start'], $period['end'].' 23:59:59'])->sum('amount'), 'MMK'),
            'registered_assets' => $this->metricValue(fn () => DB::table('church_assets')->whereNull('archived_at')->count()),
            'open_incidents' => $this->metricValue(fn () => DB::table('security_incidents')->where('status', 'open')->count() + DB::table('launch_support_incidents')->where('status', 'open')->count()),
            'open_security_alerts' => $this->metricValue(fn () => DB::table('security_alerts')->where('status', 'open')->count()),
            default => ['authorized' => true, 'value' => null, 'unit' => 'count', 'available' => false],
        };
        return $value + ['code' => $code, 'period' => ['start' => $period['start'], 'end' => $period['end']], 'definition' => DB::table('analytics_metric_definitions')->where('code', $code)->value('calculation_definition')];
    }

    private function metricValue(\Closure $query, string $unit = 'count'): array
    {
        try { $value = $query(); return ['authorized' => true, 'available' => $value !== null, 'value' => $value, 'unit' => $unit, 'data_freshness' => now()->toIso8601String()]; } catch (\Throwable) { return ['authorized' => true, 'available' => false, 'value' => null, 'unit' => $unit, 'data_freshness' => null]; }
    }

    private function period(Request $request): array
    {
        $data = $request->validate(['start_date' => 'nullable|date', 'end_date' => 'nullable|date|after_or_equal:start_date']);
        $end = CarbonImmutable::parse($data['end_date'] ?? now(config('app.timezone', 'Asia/Yangon'))->toDateString());
        $start = CarbonImmutable::parse($data['start_date'] ?? $end->startOfYear()->toDateString());
        abort_if($start->diffInDays($end) > 366, 422, 'Analytics date ranges are limited to 366 days.');
        return ['start' => $start->toDateString(), 'end' => $end->toDateString()];
    }

    private function insights(array $metrics): array
    {
        $insights = [];
        if (($metrics['open_incidents']['value'] ?? null) > 0) $insights[] = ['title' => 'Operational items require review', 'metric_reference' => 'open_incidents', 'observed_change' => $metrics['open_incidents']['value'], 'explanation' => 'Open security and launch support incident records.'];
        if (($metrics['open_security_alerts']['value'] ?? null) > 0) $insights[] = ['title' => 'Security alerts are open', 'metric_reference' => 'open_security_alerts', 'observed_change' => $metrics['open_security_alerts']['value'], 'explanation' => 'Open alert count from the security alert register; no payloads are exposed.'];
        return $insights;
    }

    private function qualityMembers(): array { $count = DB::table('members')->whereNotIn('status', ['active', 'inactive', 'archived'])->count(); return [$count ? 'failed' : 'passed', $count, $count ? 'Unsupported member status values were found.' : 'All member statuses match the supported lifecycle vocabulary.']; }
    private function qualityAttendance(): array { $count = DB::table('attendance_records')->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('attendance_sessions')->whereColumn('attendance_sessions.id', 'attendance_records.attendance_session_id'))->count(); return [$count ? 'failed' : 'passed', $count, $count ? 'Attendance records reference missing sessions.' : 'Attendance records resolve to dated sessions.']; }
    private function qualityFinance(): array { $count = DB::table('finance_transactions')->where('status', 'posted')->whereNull('amount')->count(); return [$count ? 'failed' : 'passed', $count, $count ? 'Posted transactions have missing amounts.' : 'Posted transaction amounts are present.']; }
    private function authorized(Request $request, string $permission): bool { return $request->user()?->hasPermission($permission) ?? false; }
    private function allow(Request $request, string $permission): void { abort_unless($this->authorized($request, $permission), 403, 'You do not have permission to access this analytics dataset.'); }
    private function audit(Request $request, string $action, ?string $type, ?string $reference, string $summary): void { DB::table('analytics_audit_logs')->insert(['actor_id' => $request->user()->id, 'action' => $action, 'resource_type' => $type, 'resource_reference' => $reference, 'change_summary' => $summary, 'created_at' => now(), 'updated_at' => now()]); }
}
