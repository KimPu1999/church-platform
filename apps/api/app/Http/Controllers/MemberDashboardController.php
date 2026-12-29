<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MemberDashboardController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->hasPermission('members.view'), 403, 'You do not have permission to view members.');
        $members = DB::table('members');
        $this->scopeChurch($members, $request, 'members');
        $monthStart = now()->startOfMonth();
        $yearStart = now()->startOfYear();
        $activeFellowships = DB::table('fellowships')->where('status', 'active')->count();
        $recent = (clone $members)->whereNull('archived_at')->select('id', 'member_no', 'first_name', 'last_name', 'status', 'joined_at', 'created_at')->latest('created_at')->limit(8)->get();
        return response()->json(['data' => [
            'total_members' => (clone $members)->whereNull('archived_at')->count(),
            'active_members' => (clone $members)->where('status', 'active')->whereNull('archived_at')->count(),
            'pending_members' => (clone $members)->where('status', 'pending')->whereNull('archived_at')->count(),
            'inactive_members' => (clone $members)->where('status', 'inactive')->whereNull('archived_at')->count(),
            'new_members_this_month' => (clone $members)->whereBetween('joined_at', [$monthStart, now()])->count(),
            'new_members_this_year' => (clone $members)->whereBetween('joined_at', [$yearStart, now()])->count(),
            'total_families' => DB::table('families')->count(),
            'active_fellowships' => $activeFellowships,
            'members_without_fellowship' => (clone $members)->whereNull('archived_at')->whereNotIn('id', DB::table('member_fellowship_memberships')->where('status', 'active')->select('member_id'))->count(),
            'recent_registrations' => $recent,
            'membership_status' => (clone $members)->select('status', DB::raw('COUNT(*) as total'))->whereNull('archived_at')->groupBy('status')->get(),
            'monthly_growth' => (clone $members)->selectRaw("DATE_TRUNC('month', joined_at) as month, COUNT(*) as total")->whereNotNull('joined_at')->whereBetween('joined_at', [$yearStart, now()])->groupByRaw("DATE_TRUNC('month', joined_at)")->orderBy('month')->get(),
            'fellowship_distribution' => DB::table('member_fellowship_memberships')->join('fellowships', 'fellowships.id', '=', 'member_fellowship_memberships.fellowship_id')->where('member_fellowship_memberships.status', 'active')->select('fellowships.name', DB::raw('COUNT(DISTINCT member_fellowship_memberships.member_id) as total'))->groupBy('fellowships.name')->orderByDesc('total')->get(),
            'pending_approvals' => Schema::hasTable('account_approvals') ? DB::table('account_approvals')->where('decision', 'pending')->count() : 0,
        ]]);
    }

    private function scopeChurch($query, Request $request, string $table): void
    {
        if (Schema::hasColumn($table, 'church_id') && $request->user()->church_id) $query->where($table.'.church_id', $request->user()->church_id);
    }
}
