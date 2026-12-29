<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminDashboardController extends Controller
{
    public function overview(Request $request)
    {
        abort_unless($request->user()?->hasPermission('reports.view'), 403, 'You do not have permission to view the dashboard.');
        $end = $request->date('end_date') ?? now();
        $start = $request->date('start_date') ?? $end->copy()->startOfMonth();
        abort_if($start->greaterThan($end), 422, 'The start date must be before the end date.');
        $members = DB::table('members');
        $attendance = $this->attendance($start, $end);
        $kpis = [
            ['key' => 'total_members', 'label' => 'Total members', 'value' => (clone $members)->count()],
            ['key' => 'churches', 'label' => 'Churches in scope', 'value' => Schema::hasTable('churches') ? DB::table('churches')->where('status', 'active')->count() : 1],
            ['key' => 'active_members', 'label' => 'Active members', 'value' => (clone $members)->where('status', 'active')->whereNull('archived_at')->count()],
            ['key' => 'families', 'label' => 'Families', 'value' => DB::table('families')->count()],
            ['key' => 'fellowships', 'label' => 'Active fellowships', 'value' => DB::table('fellowships')->where('status', 'active')->count()],
            ['key' => 'ministries', 'label' => 'Active ministries', 'value' => Schema::hasTable('ministries') ? DB::table('ministries')->where('status', 'active')->count() : 0],
            ['key' => 'service_attendance', 'label' => 'Attendance in period', 'value' => $attendance['unique_members']],
            ['key' => 'upcoming_events', 'label' => 'Upcoming events', 'value' => DB::table('events')->where('starts_at', '>=', now())->count()],
            ['key' => 'pending_applications', 'label' => 'Pending applications', 'value' => Schema::hasTable('account_approvals') ? DB::table('account_approvals')->where('decision', 'pending')->count() : 0],
            ['key' => 'pending_prayer_requests', 'label' => 'Pending prayer requests', 'value' => Schema::hasTable('prayer_requests') ? DB::table('prayer_requests')->whereIn('status', ['submitted', 'under_review'])->count() : 0],
            ['key' => 'active_volunteers', 'label' => 'Active volunteers', 'value' => Schema::hasTable('volunteer_profiles') ? DB::table('volunteer_profiles')->where('status', 'active')->count() : 0],
        ];
        return response()->json(['data' => [
            'kpis' => $kpis,
            'attendance' => $attendance,
            'member_status' => DB::table('members')->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->get(),
            'member_growth' => DB::table('members')->selectRaw("DATE_TRUNC('month', joined_at) as month, COUNT(*) as total")->whereNotNull('joined_at')->whereBetween('joined_at', [$start->copy()->startOfYear(), $end])->groupByRaw("DATE_TRUNC('month', joined_at)")->orderBy('month')->get(),
            'fellowships' => DB::table('fellowships')->leftJoin('fellowship_records', function ($join) use ($request) { $join->on('fellowships.id', '=', 'fellowship_records.fellowship_id')->where('fellowship_records.year', '=', $request->integer('year', now()->year)); })->select('fellowships.id', 'fellowships.name', 'fellowship_records.member_count', 'fellowship_records.year')->where('fellowships.status', 'active')->orderBy('fellowships.name')->limit(8)->get(),
            'recent_announcements' => DB::table('announcements')->select('id', 'title', 'category', 'status', 'published_at')->latest('created_at')->limit(5)->get(),
            'upcoming_events' => DB::table('events')->select('id', 'title', 'starts_at', 'ends_at', 'location', 'status')->where('starts_at', '>=', now())->orderBy('starts_at')->limit(6)->get(),
            'pending_tasks' => $this->pendingTasks(),
            'generated_at' => now()->toIso8601String(),
        ], 'meta' => ['start_date' => $start->toDateString(), 'end_date' => $end->toDateString()]]);
    }

    private function attendance($start, $end): array
    {
        if (Schema::hasTable('attendance_records') && Schema::hasTable('attendance_sessions')) {
            $q = DB::table('attendance_records')->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')->whereIn('attendance_records.status', ['present', 'late'])->whereBetween('attendance_sessions.session_date', [$start->toDateString(), $end->toDateString()]);
            return ['records' => (clone $q)->count(), 'unique_members' => (clone $q)->distinct('attendance_records.member_id')->count('attendance_records.member_id'), 'series' => $q->selectRaw("DATE(attendance_sessions.session_date) as day, COUNT(*) as records, COUNT(DISTINCT attendance_records.member_id) as unique_members")->groupByRaw('DATE(attendance_sessions.session_date)')->orderBy('day')->get()];
        }
        return ['records' => 0, 'unique_members' => 0, 'series' => []];
    }

    private function pendingTasks(): array
    {
        return [
            ['key' => 'account_approvals', 'title' => 'Member registrations awaiting approval', 'count' => Schema::hasTable('account_approvals') ? DB::table('account_approvals')->where('decision', 'pending')->count() : 0, 'href' => '/admin/users'],
            ['key' => 'draft_announcements', 'title' => 'Announcements awaiting publication', 'count' => DB::table('announcements')->where('status', 'draft')->count(), 'href' => '/admin/announcements'],
        ];
    }
}
