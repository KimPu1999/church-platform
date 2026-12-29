<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MissionManagementController extends Controller
{
    public function dashboard(Request $request)
    {
        $this->permission($request, 'missions.dashboard.view');
        $data = [
            'active_projects' => DB::table('mission_projects')->where('status', 'active')->count(),
            'active_missionaries' => DB::table('missionaries')->where('assignment_status', 'active')->count(),
            'upcoming_trips' => DB::table('mission_trips')->where('departure_date', '>=', today())->whereIn('status', ['approved', 'active'])->count(),
            'active_programs' => DB::table('mission_outreach_programs')->where('status', 'active')->count(),
            'charity_programs' => DB::table('mission_charity_programs')->where('status', 'active')->count(),
            'relief_distributions' => DB::table('mission_relief_distributions')->where('distribution_date', '>=', now()->startOfMonth())->count(),
            'pending_approvals' => DB::table('mission_projects')->whereIn('status', ['submitted', 'under_review'])->count(),
            'pending_relief_requests' => DB::table('mission_assistance_requests')->whereIn('status', ['submitted', 'under_review'])->count(),
            'volunteers' => DB::table('mission_trip_members')->where('status', 'active')->distinct('member_id')->count('member_id'),
            'low_stock_items' => DB::table('mission_relief_inventory_items')->whereColumn('quantity_on_hand', '<=', 'reorder_level')->where('status', 'active')->count(),
        ];
        $projects = DB::table('mission_projects')->leftJoin('mission_locations', 'mission_locations.id', '=', 'mission_projects.mission_location_id')->select('mission_projects.id', 'mission_projects.project_code', 'mission_projects.name', 'mission_projects.project_type', 'mission_projects.status', 'mission_projects.starts_on', 'mission_projects.ends_on', 'mission_locations.name as location_name')->latest('mission_projects.created_at')->limit(10)->get();
        $trips = DB::table('mission_trips')->where('departure_date', '>=', today())->orderBy('departure_date')->limit(8)->get();
        return response()->json(['data' => $data, 'projects' => $projects, 'trips' => $trips]);
    }

    public function projects(Request $request) { $this->permission($request, 'missions.projects.view'); $q = DB::table('mission_projects')->leftJoin('mission_locations', 'mission_locations.id', '=', 'mission_projects.mission_location_id')->select('mission_projects.*', 'mission_locations.name as location_name'); if ($request->filled('search')) $q->where('mission_projects.name', 'ilike', '%'.$request->string('search')->toString().'%'); if ($request->filled('status')) $q->where('mission_projects.status', $request->input('status')); return response()->json(['data' => $q->latest('mission_projects.created_at')->paginate(25)]); }
    public function storeProject(Request $request) { $this->permission($request, 'missions.projects.create'); $data = $request->validate(['name' => 'required|string|max:180', 'description' => 'nullable|string|max:5000', 'objectives' => 'nullable|string|max:5000', 'project_type' => 'required|string|max:60', 'mission_location_id' => 'nullable|exists:mission_locations,id', 'project_leader_id' => 'nullable|exists:members,id', 'finance_year_id' => 'nullable|exists:finance_years,id', 'fund_id' => 'nullable|exists:finance_funds,id', 'planned_budget' => 'nullable|numeric|min:0', 'starts_on' => 'nullable|date', 'ends_on' => 'nullable|date|after_or_equal:starts_on']); $data['project_code'] = 'MIS-PRJ-'.strtoupper(Str::random(7)); $data['slug'] = Str::slug($data['name']).'-'.strtolower(Str::random(5)); $data['status'] = 'draft'; $data['created_by'] = $request->user()->id; $id = DB::table('mission_projects')->insertGetId([...$data, 'created_at' => now(), 'updated_at' => now()]); return response()->json(['data' => DB::table('mission_projects')->find($id)], 201); }
    public function missionaries(Request $request) { $this->permission($request, 'missions.missionaries.view'); $q = DB::table('missionaries')->leftJoin('mission_locations', 'mission_locations.id', '=', 'missionaries.mission_location_id')->select('missionaries.id', 'missionaries.missionary_number', 'missionaries.display_name', 'missionaries.mission_role', 'missionaries.assignment_status', 'missionaries.public_profile_allowed', 'mission_locations.name as location_name'); if ($request->filled('status')) $q->where('assignment_status', $request->input('status')); return response()->json(['data' => $q->orderBy('display_name')->paginate(25)]); }
    public function storeMissionary(Request $request) { $this->permission($request, 'missions.missionaries.create'); $data = $request->validate(['member_id' => 'nullable|exists:members,id', 'display_name' => 'required|string|max:180', 'mission_role' => 'required|string|max:60', 'sending_church' => 'nullable|string|max:180', 'mission_location_id' => 'nullable|exists:mission_locations,id', 'starts_on' => 'nullable|date', 'ends_on' => 'nullable|date|after_or_equal:starts_on', 'preferred_language' => 'nullable|string|max:40', 'public_profile_allowed' => 'nullable|boolean']); $data['missionary_number'] = 'MIS-MSN-'.strtoupper(Str::random(7)); $data['assignment_status'] = 'pending_review'; $data['created_by'] = $request->user()->id; $id = DB::table('missionaries')->insertGetId([...$data, 'created_at' => now(), 'updated_at' => now()]); return response()->json(['data' => DB::table('missionaries')->find($id)], 201); }
    public function programs(Request $request) { $this->permission($request, 'missions.programs.view'); return response()->json(['data' => DB::table('mission_outreach_programs')->latest()->paginate(25)]); }
    public function trips(Request $request) { $this->permission($request, 'missions.trips.view'); return response()->json(['data' => DB::table('mission_trips')->latest('departure_date')->paginate(25)]); }
    public function activities(Request $request) { $this->permission($request, 'missions.activities.view'); return response()->json(['data' => DB::table('mission_outreach_activities')->latest('activity_date')->paginate(25)]); }
    public function charity(Request $request) { $this->permission($request, 'missions.charity.view'); return response()->json(['data' => DB::table('mission_charity_programs')->latest()->paginate(25)]); }
    public function relief(Request $request) { $this->permission($request, 'missions.relief.view'); return response()->json(['data' => ['inventory' => DB::table('mission_relief_inventory_items')->orderBy('name')->get(), 'distributions' => DB::table('mission_relief_distributions')->latest('distribution_date')->paginate(25)]]); }
    public function reports(Request $request) { $this->permission($request, 'missions.reports.view'); return response()->json(['data' => ['projects_by_status' => DB::table('mission_projects')->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->get(), 'activities_by_month' => DB::table('mission_outreach_activities')->selectRaw("DATE_TRUNC('month', activity_date) as month, COUNT(*) as total")->groupByRaw("DATE_TRUNC('month', activity_date)")->orderBy('month')->get(), 'charity_households_served' => DB::table('mission_charity_programs')->sum('served_households'), 'relief_households_reached' => DB::table('mission_relief_distributions')->sum('households_reached')]]); }
    public function publicProjects(Request $request) { $q = DB::table('mission_projects')->where('public_allowed', true)->whereIn('status', ['approved', 'active', 'completed'])->select(['id', 'project_code', 'name', 'slug', 'description', 'project_type', 'starts_on', 'ends_on', 'status']); if ($request->filled('type')) $q->where('project_type', $request->input('type')); return response()->json(['data' => $q->latest('starts_on')->paginate(20)]); }
    public function memberOpportunities(Request $request) { $this->permission($request, 'member.missions.view'); return response()->json(['data' => ['projects' => DB::table('mission_projects')->where('public_allowed', true)->whereIn('status', ['approved', 'active'])->select(['id', 'name', 'slug', 'project_type', 'starts_on', 'ends_on'])->latest('starts_on')->limit(20)->get(), 'trips' => DB::table('mission_trips')->whereIn('status', ['approved', 'active'])->where('departure_date', '>=', today())->select(['id', 'trip_code', 'name', 'departure_date', 'return_date', 'status'])->orderBy('departure_date')->limit(20)->get()]]); }
    private function permission(Request $request, string $permission): void { abort_unless($request->user()?->hasPermission($permission), 403, 'You do not have permission to access mission management.'); }
}
