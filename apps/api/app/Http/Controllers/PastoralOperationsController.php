<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PastoralOperationsController extends Controller
{
    public function overview(Request $request)
    {
        $this->allow($request, 'pastoral.dashboard.view');
        $user = $request->user();
        $owned = DB::table('pastoral_cases')->where('owner_id', $user->id);
        return response()->json(['data' => [
            'active_care_cases' => (clone $owned)->whereIn('status', ['open', 'assigned', 'in_progress', 'awaiting_follow_up'])->count(),
            'new_care_requests' => DB::table('pastoral_care_requests')->whereIn('status', ['submitted', 'under_review'])->count(),
            'pending_assignments' => DB::table('pastoral_care_requests')->whereNull('assigned_pastor_id')->whereIn('status', ['submitted', 'under_review'])->count(),
            'upcoming_appointments' => DB::table('pastoral_appointments')->where('starts_at', '>=', now())->whereIn('status', ['requested', 'confirmed'])->count(),
            'scheduled_visits' => DB::table('pastoral_visits')->where('scheduled_at', '>=', now())->where('status', 'scheduled')->count(),
            'followups_due' => DB::table('pastoral_followups')->whereIn('status', ['open', 'in_progress'])->whereDate('due_on', '<=', now()->addDays(7))->count(),
            'completed_care_cases' => (clone $owned)->where('status', 'closed')->count(),
            'prayer_requests_awaiting_review' => DB::table('prayer_requests')->whereIn('status', ['submitted', 'under_review'])->count(),
            'care_team_available' => DB::table('pastoral_care_team_members')->where('status', 'active')->count(),
            'recent_activity' => DB::table('pastoral_care_audit_logs')->select(['action', 'resource_type', 'created_at'])->latest()->limit(8)->get(),
        ]]);
    }

    public function requests(Request $request)
    {
        $this->allow($request, 'pastoral.requests.manage');
        $q = DB::table('pastoral_care_requests')->select(['id', 'reference', 'category', 'preferred_contact_method', 'preferred_contact_time', 'consent_to_contact', 'priority', 'status', 'assigned_pastor_id', 'created_at', 'updated_at']);
        foreach (['status', 'category', 'priority'] as $filter) if ($request->filled($filter)) $q->where($filter, $request->input($filter));
        return response()->json(['data' => $q->latest()->paginate($this->perPage($request))]);
    }

    public function storeRequest(Request $request)
    {
        $this->allow($request, 'pastoral.requests.manage');
        $data = $request->validate(['member_id' => 'nullable|exists:members,id', 'category' => 'required|string|max:80', 'preferred_contact_method' => 'nullable|in:email,phone,in_app,visit', 'preferred_contact_time' => 'nullable|string|max:120', 'preferred_contact_window' => 'nullable|string|max:120', 'consent_to_contact' => 'required|boolean', 'priority' => 'nullable|in:low,normal,high,urgent', 'brief_description' => 'nullable|string|max:2000']);
        $id = DB::table('pastoral_care_requests')->insertGetId([...$data, 'reference' => 'YBC-CARE-'.Str::upper(Str::random(8)), 'requester_user_id' => $request->user()->id, 'status' => 'submitted', 'priority' => $data['priority'] ?? 'normal', 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, 'care_request_created', 'pastoral_care_requests', $id);
        return response()->json(['data' => DB::table('pastoral_care_requests')->where('id', $id)->first()], 201);
    }

    public function updateRequest(Request $request, int $careRequest)
    {
        $this->allow($request, 'pastoral.requests.manage');
        $row = DB::table('pastoral_care_requests')->where('id', $careRequest)->firstOrFail();
        $data = $request->validate(['status' => 'nullable|in:submitted,under_review,assigned,contact_scheduled,in_progress,follow-up,closed,withdrawn', 'priority' => 'nullable|in:low,normal,high,urgent', 'assigned_pastor_id' => 'nullable|exists:users,id']);
        DB::transaction(function () use ($request, $row, $data) {
            DB::table('pastoral_care_requests')->where('id', $row->id)->update([...$data, 'updated_at' => now()]);
            if (!empty($data['assigned_pastor_id'])) $this->ensureCaseAssignment($request, $row, (int) $data['assigned_pastor_id']);
        });
        $this->audit($request, 'care_request_updated', 'pastoral_care_requests', $row->id, ['fields' => array_keys($data)]);
        return response()->json(['data' => DB::table('pastoral_care_requests')->where('id', $row->id)->first()]);
    }

    public function cases(Request $request)
    {
        $this->allow($request, 'pastoral.cases.view');
        $user = $request->user();
        $q = DB::table('pastoral_cases')->select(['id', 'reference', 'category', 'priority', 'status', 'next_review_on', 'owner_id', 'created_at', 'closed_at']);
        if (!$user->hasPermission('pastoral.cases.manage')) $q->where(fn ($x) => $x->where('owner_id', $user->id)->orWhereIn('id', DB::table('pastoral_case_access')->where('user_id', $user->id)->where('status', 'active')->select('case_id')));
        if ($request->filled('status')) $q->where('status', $request->input('status'));
        return response()->json(['data' => $q->latest()->paginate($this->perPage($request))]);
    }

    public function caseHistory(Request $request, int $case)
    {
        $this->caseAccess($request, $case, 'pastoral.cases.view');
        return response()->json(['data' => [
            'assignments' => DB::table('pastoral_case_assignment_history')->where('case_id', $case)->latest()->get(),
            'statuses' => DB::table('pastoral_case_status_history')->where('case_id', $case)->latest()->get(),
            'followups' => DB::table('pastoral_followups')->where('case_id', $case)->latest()->get(),
            'visits' => DB::table('pastoral_visits')->where('case_id', $case)->latest()->get(),
        ]]);
    }

    public function appointments(Request $request)
    {
        $this->allow($request, 'pastoral.appointments.manage');
        $q = DB::table('pastoral_appointments')->select(['id', 'reference', 'case_id', 'appointment_type', 'starts_at', 'ends_at', 'location', 'status', 'pastor_id', 'created_at']);
        if (!$request->user()->hasPermission('pastoral.cases.manage')) $q->where(fn ($x) => $x->where('pastor_id', $request->user()->id)->orWhere('requester_user_id', $request->user()->id));
        if ($request->filled('from')) $q->where('starts_at', '>=', $request->date('from'));
        if ($request->filled('to')) $q->where('starts_at', '<=', $request->date('to')->endOfDay());
        return response()->json(['data' => $q->orderBy('starts_at')->paginate($this->perPage($request))]);
    }

    public function storeAppointment(Request $request)
    {
        $this->allow($request, 'pastoral.appointments.manage');
        $data = $request->validate(['case_id' => 'nullable|exists:pastoral_cases,id', 'requester_user_id' => 'nullable|exists:users,id', 'pastor_id' => 'nullable|exists:users,id', 'appointment_type' => 'required|string|max:80', 'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at', 'location' => 'nullable|string|max:180']);
        $pastor = $data['pastor_id'] ?? $request->user()->id;
        abort_if(DB::table('pastoral_appointments')->where('pastor_id', $pastor)->whereIn('status', ['requested', 'confirmed'])->where('starts_at', '<', $data['ends_at'])->where('ends_at', '>', $data['starts_at'])->exists(), 422, 'The counselor has a scheduling conflict.');
        $id = DB::table('pastoral_appointments')->insertGetId([...$data, 'pastor_id' => $pastor, 'reference' => 'YBC-APT-'.Str::upper(Str::random(8)), 'status' => 'confirmed', 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, 'appointment_created', 'pastoral_appointments', $id);
        return response()->json(['data' => DB::table('pastoral_appointments')->where('id', $id)->first()], 201);
    }

    public function visits(Request $request)
    {
        $this->allow($request, 'pastoral.visits.manage');
        $q = DB::table('pastoral_visits')->select(['id', 'case_id', 'visit_type', 'scheduled_at', 'location', 'status', 'assigned_to', 'created_at']);
        if (!$request->user()->hasPermission('pastoral.cases.manage')) $q->where('assigned_to', $request->user()->id);
        return response()->json(['data' => $q->orderBy('scheduled_at')->paginate($this->perPage($request))]);
    }

    public function storeVisit(Request $request)
    {
        $this->allow($request, 'pastoral.visits.manage');
        $data = $request->validate(['case_id' => 'required|exists:pastoral_cases,id', 'visit_type' => 'required|in:hospital,home,bereavement,elder_care,family_support', 'scheduled_at' => 'required|date', 'location' => 'nullable|string|max:180', 'assigned_to' => 'nullable|exists:users,id']);
        $this->caseAccess($request, (int) $data['case_id'], 'pastoral.cases.view');
        $id = DB::table('pastoral_visits')->insertGetId([...$data, 'assigned_to' => $data['assigned_to'] ?? $request->user()->id, 'status' => 'scheduled', 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, 'visit_scheduled', 'pastoral_visits', $id);
        return response()->json(['data' => DB::table('pastoral_visits')->where('id', $id)->first()], 201);
    }

    public function completeVisit(Request $request, int $visit)
    {
        $this->allow($request, 'pastoral.visits.manage');
        $row = DB::table('pastoral_visits')->where('id', $visit)->firstOrFail();
        $this->caseAccess($request, $row->case_id, 'pastoral.cases.view');
        $data = $request->validate(['follow_up_required' => 'nullable|boolean']);
        DB::table('pastoral_visits')->where('id', $visit)->update(['status' => 'completed', 'updated_at' => now()]);
        $this->audit($request, 'visit_completed', 'pastoral_visits', $visit, ['follow_up_required' => (bool) ($data['follow_up_required'] ?? false)]);
        return response()->json(['message' => 'Visit completed.']);
    }

    public function followups(Request $request)
    {
        $this->allow($request, 'pastoral.followups.manage');
        $q = DB::table('pastoral_followups')->select(['id', 'case_id', 'assigned_to', 'due_on', 'status', 'action_summary', 'created_at']);
        if (!$request->user()->hasPermission('pastoral.cases.manage')) $q->where('assigned_to', $request->user()->id);
        return response()->json(['data' => $q->orderBy('due_on')->paginate($this->perPage($request))]);
    }

    public function storeFollowup(Request $request)
    {
        $this->allow($request, 'pastoral.followups.manage');
        $data = $request->validate(['case_id' => 'required|exists:pastoral_cases,id', 'assigned_to' => 'nullable|exists:users,id', 'due_on' => 'required|date', 'action_summary' => 'nullable|string|max:1000']);
        $this->caseAccess($request, (int) $data['case_id'], 'pastoral.cases.view');
        $id = DB::table('pastoral_followups')->insertGetId([...$data, 'assigned_to' => $data['assigned_to'] ?? $request->user()->id, 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('pastoral_followups')->where('id', $id)->first()], 201);
    }

    public function teams(Request $request)
    {
        $this->allow($request, 'pastoral.teams.manage');
        return response()->json(['data' => DB::table('pastoral_care_teams')->where('status', 'active')->latest()->paginate($this->perPage($request))]);
    }

    public function storeTeam(Request $request)
    {
        $this->allow($request, 'pastoral.teams.manage');
        $data = $request->validate(['name' => 'required|string|max:180', 'team_type' => 'nullable|string|max:80', 'description' => 'nullable|string|max:2000', 'coordinator_id' => 'nullable|exists:users,id']);
        $id = DB::table('pastoral_care_teams')->insertGetId([...$data, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('pastoral_care_teams')->where('id', $id)->first()], 201);
    }

    public function safeguarding(Request $request)
    {
        $this->allow($request, 'pastoral.safeguarding.review');
        return response()->json(['data' => DB::table('pastoral_safeguarding_concerns')->select(['id', 'reference', 'case_id', 'urgency', 'status', 'referral_status', 'designated_reviewer_id', 'created_at'])->latest()->paginate($this->perPage($request))]);
    }

    public function storeSafeguarding(Request $request)
    {
        $this->allow($request, 'pastoral.safeguarding.review');
        $data = $request->validate(['case_id' => 'nullable|exists:pastoral_cases,id', 'urgency' => 'required|in:standard,urgent,immediate', 'concern' => 'required|string|max:10000']);
        $id = DB::table('pastoral_safeguarding_concerns')->insertGetId(['reference' => 'YBC-SAFE-'.Str::upper(Str::random(8)), 'case_id' => $data['case_id'] ?? null, 'reported_by' => $request->user()->id, 'urgency' => $data['urgency'], 'concern_ciphertext' => Crypt::encryptString($data['concern']), 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, 'safeguarding_concern_recorded', 'pastoral_safeguarding_concerns', $id);
        return response()->json(['data' => ['reference' => DB::table('pastoral_safeguarding_concerns')->where('id', $id)->value('reference'), 'status' => 'reported']], 201);
    }

    private function ensureCaseAssignment(Request $request, object $row, int $userId): int
    {
        $case = DB::table('pastoral_cases')->where('care_request_id', $row->id)->first();
        $caseId = $case?->id;
        if (!$caseId) $caseId = DB::table('pastoral_cases')->insertGetId(['reference' => 'YBC-CASE-'.Str::upper(Str::random(8)), 'care_request_id' => $row->id, 'member_id' => $row->member_id, 'category' => $row->category, 'owner_id' => $userId, 'status' => 'assigned', 'created_at' => now(), 'updated_at' => now()]);
        else DB::table('pastoral_cases')->where('id', $caseId)->update(['owner_id' => $userId, 'status' => 'assigned', 'updated_at' => now()]);
        DB::table('pastoral_case_access')->updateOrInsert(['case_id' => $caseId, 'user_id' => $userId], ['scope' => 'case', 'status' => 'active', 'granted_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('pastoral_case_assignment_history')->insert(['case_id' => $caseId, 'assigned_to' => $userId, 'action' => 'assigned', 'changed_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return $caseId;
    }

    private function caseAccess(Request $request, int $case, string $permission): void
    {
        $user = $request->user();
        abort_unless($user?->hasPermission($permission) || $user?->hasPermission('pastoral.cases.manage'), 403, 'You do not have permission to access this pastoral case.');
        abort_unless($user->hasPermission('pastoral.cases.manage') || DB::table('pastoral_cases')->where('id', $case)->where(fn ($q) => $q->where('owner_id', $user->id)->orWhereIn('id', DB::table('pastoral_case_access')->where('user_id', $user->id)->where('status', 'active')->select('case_id')))->exists(), 403, 'You do not have access to this pastoral case.');
    }

    private function allow(Request $request, string $permission): void { abort_unless($request->user()?->hasPermission($permission) || $request->user()?->hasPermission('pastoral.manage'), 403, 'You do not have permission to manage pastoral care.'); }
    private function audit(Request $request, string $action, string $type, ?int $id = null, array $metadata = []): void { DB::table('pastoral_care_audit_logs')->insert(['actor_id' => $request->user()?->id, 'action' => $action, 'resource_type' => $type, 'resource_id' => $id, 'metadata' => $metadata ? json_encode($metadata) : null, 'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now()]); }
    private function perPage(Request $request): int { return min(max($request->integer('per_page', 25), 1), 100); }
}
