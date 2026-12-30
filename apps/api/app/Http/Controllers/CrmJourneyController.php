<?php

namespace App\Http\Controllers;

use App\Services\MemberAccountResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CrmJourneyController extends Controller
{
    public function dashboard(Request $request)
    {
        $this->allow($request, 'crm.view');
        return response()->json(['data' => [
            'visitors' => DB::table('crm_visitors')->count(),
            'new_visitors' => DB::table('crm_visitors')->where('status', 'new')->count(),
            'active_journeys' => DB::table('crm_visitor_journeys')->where('status', 'active')->count(),
            'open_follow_ups' => DB::table('crm_follow_ups')->whereIn('status', ['open', 'in_progress'])->count(),
            'connection_requests' => DB::table('crm_connection_requests')->whereIn('status', ['submitted', 'in_progress'])->count(),
            'placement_requests' => DB::table('crm_fellowship_placement_requests')->whereIn('status', ['submitted', 'under_review'])->count(),
            'withdrawn_consents' => DB::table('crm_consent_records')->where('status', 'withdrawn')->count(),
        ]]);
    }

    public function visitors(Request $request)
    {
        $this->allow($request, 'crm.contacts.view');
        $query = DB::table('crm_visitors')->select(['id', 'reference', 'full_name', 'phone', 'email', 'visited_on', 'source', 'consent_status', 'status', 'assigned_to', 'created_at'])->latest();
        if ($request->filled('search')) { $term = '%'.$request->string('search')->toString().'%'; $query->where(fn ($q) => $q->where('full_name', 'ilike', $term)->orWhere('email', 'ilike', $term)->orWhere('phone', 'ilike', $term)->orWhere('reference', 'ilike', $term)); }
        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function publicVisitor(Request $request)
    {
        $data = $request->validate(['full_name' => 'required|string|max:180', 'phone' => 'nullable|string|max:40', 'email' => 'nullable|email|max:180', 'visited_on' => 'nullable|date', 'source' => 'nullable|string|max:100', 'preferred_language' => 'nullable|in:en,my', 'contact_consent' => 'accepted']);
        $visitor = DB::transaction(function () use ($data) {
            $id = DB::table('crm_visitors')->insertGetId(['reference' => 'YBC-VIS-'.strtoupper(Str::random(8)), 'full_name' => $data['full_name'], 'phone' => $data['phone'] ?? null, 'email' => $data['email'] ?? null, 'visited_on' => $data['visited_on'] ?? today(), 'source' => $data['source'] ?? 'public_website', 'consent_status' => 'granted', 'status' => 'new', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('crm_contacts')->insert(['reference' => 'YBC-CON-'.strtoupper(Str::random(8)), 'visitor_id' => $id, 'contact_type' => 'visitor', 'display_name' => $data['full_name'], 'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null, 'preferred_language' => $data['preferred_language'] ?? 'en', 'source' => 'public_website', 'created_at' => now(), 'updated_at' => now()]);
            $journey = DB::table('crm_visitor_journeys')->insertGetId(['visitor_id' => $id, 'stage' => 'registered', 'status' => 'active', 'started_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            DB::table('crm_journey_events')->insert(['journey_id' => $journey, 'event_type' => 'registered', 'to_stage' => 'registered', 'summary' => 'Visitor submitted the public welcome form.', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('crm_consent_records')->insert(['visitor_id' => $id, 'consent_type' => 'contact', 'status' => 'granted', 'source' => 'public_website', 'recorded_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            return $id;
        });
        return response()->json(['data' => ['reference' => DB::table('crm_visitors')->whereKey($visitor)->value('reference'), 'status' => 'received']], 201);
    }

    public function journeys(Request $request)
    {
        $this->allow($request, 'crm.journeys.manage');
        return response()->json(['data' => DB::table('crm_visitor_journeys')->join('crm_visitors', 'crm_visitors.id', '=', 'crm_visitor_journeys.visitor_id')->select('crm_visitor_journeys.*', 'crm_visitors.reference', 'crm_visitors.full_name', 'crm_visitors.email')->latest('crm_visitor_journeys.updated_at')->paginate($this->perPage($request))]);
    }

    public function journeyAction(Request $request, int $journey, string $action)
    {
        $this->allow($request, 'crm.journeys.manage');
        $stages = ['registered', 'welcomed', 'connected', 'placed', 'completed'];
        abort_unless(in_array($action, $stages, true), 422, 'Unsupported journey stage.');
        $row = DB::table('crm_visitor_journeys')->whereKey($journey)->firstOrFail();
        abort_if($row->status === 'completed', 422, 'This journey is already completed.');
        DB::transaction(function () use ($row, $action, $request) {
            DB::table('crm_visitor_journeys')->whereKey($row->id)->update(['stage' => $action, 'status' => $action === 'completed' ? 'completed' : 'active', 'completed_at' => $action === 'completed' ? now() : null, 'updated_at' => now()]);
            DB::table('crm_journey_events')->insert(['journey_id' => $row->id, 'event_type' => 'stage_changed', 'from_stage' => $row->stage, 'to_stage' => $action, 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        });
        return response()->json(['message' => 'Visitor journey updated.']);
    }

    public function followups(Request $request)
    {
        $this->allow($request, 'crm.followups.manage');
        return response()->json(['data' => DB::table('crm_follow_ups')->join('crm_visitors', 'crm_visitors.id', '=', 'crm_follow_ups.visitor_id')->select('crm_follow_ups.*', 'crm_visitors.full_name', 'crm_visitors.reference')->when($request->filled('status'), fn ($q) => $q->where('crm_follow_ups.status', $request->input('status')))->orderByRaw("CASE WHEN crm_follow_ups.status IN ('open','in_progress') THEN 0 ELSE 1 END")->orderBy('due_on')->paginate($this->perPage($request))]);
    }

    public function storeFollowup(Request $request)
    {
        $this->allow($request, 'crm.followups.manage');
        $data = $request->validate(['visitor_id' => 'required|exists:crm_visitors,id', 'follow_up_type' => 'required|string|max:60', 'due_on' => 'nullable|date', 'assigned_to' => 'nullable|exists:users,id', 'notes' => 'nullable|string|max:3000']);
        abort_if(DB::table('crm_follow_ups')->where('visitor_id', $data['visitor_id'])->where('follow_up_type', $data['follow_up_type'])->whereIn('status', ['open', 'in_progress'])->exists(), 422, 'An active follow-up of this type already exists.');
        $id = DB::table('crm_follow_ups')->insertGetId([...$data, 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('crm_follow_ups')->find($id)], 201);
    }

    public function followupAction(Request $request, int $followup, string $action)
    {
        $this->allow($request, 'crm.followups.manage');
        $row = DB::table('crm_follow_ups')->whereKey($followup)->firstOrFail();
        abort_unless(in_array($action, ['start', 'complete', 'cancel'], true), 422, 'Unsupported follow-up action.');
        $status = ['start' => 'in_progress', 'complete' => 'completed', 'cancel' => 'cancelled'][$action];
        DB::transaction(function () use ($row, $status, $request) { DB::table('crm_follow_ups')->whereKey($row->id)->update(['status' => $status, 'completed_at' => $status === 'completed' ? now() : null, 'updated_at' => now()]); if ($status === 'completed') DB::table('crm_followup_outcomes')->insert(['follow_up_id' => $row->id, 'outcome' => $request->input('outcome', 'completed'), 'summary' => $request->input('summary'), 'recorded_by' => $request->user()->id, 'recorded_at' => now(), 'created_at' => now(), 'updated_at' => now()]); });
        return response()->json(['message' => 'Follow-up updated.']);
    }

    public function connections(Request $request)
    {
        $this->allow($request, 'crm.connections.manage');
        return response()->json(['data' => DB::table('crm_connection_requests')->leftJoin('crm_visitors', 'crm_visitors.id', '=', 'crm_connection_requests.visitor_id')->select('crm_connection_requests.*', 'crm_visitors.full_name')->latest()->paginate($this->perPage($request))]);
    }

    public function storeConnection(Request $request)
    {
        $member = app(MemberAccountResolver::class)->resolve($request->user());
        $data = $request->validate(['subject' => 'required|string|max:180', 'message' => 'nullable|string|max:3000', 'preferred_contact_method' => 'nullable|in:email,phone,in_app', 'contact_consent' => 'accepted']);
        unset($data['contact_consent']);
        $id = DB::table('crm_connection_requests')->insertGetId([...$data, 'reference' => 'YBC-CON-'.strtoupper(Str::random(8)), 'member_id' => $member?->id, 'requester_user_id' => $request->user()->id, 'consent_status' => 'granted', 'status' => 'submitted', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('crm_connection_requests')->whereKey($id)->select(['id', 'reference', 'subject', 'status', 'created_at'])->first()], 201);
    }

    public function connectionAction(Request $request, int $connection, string $action)
    {
        $this->allow($request, 'crm.connections.manage');
        abort_unless(in_array($action, ['start', 'resolve', 'close'], true), 422, 'Unsupported connection action.');
        $status = ['start' => 'in_progress', 'resolve' => 'resolved', 'close' => 'closed'][$action];
        DB::table('crm_connection_requests')->whereKey($connection)->update(['status' => $status, 'assigned_to' => $request->input('assigned_to', $request->user()->id), 'updated_at' => now()]);
        return response()->json(['message' => 'Connection request updated.']);
    }

    public function placements(Request $request)
    {
        $this->allow($request, 'crm.placements.manage');
        return response()->json(['data' => DB::table('crm_fellowship_placement_requests')->join('members', 'members.id', '=', 'crm_fellowship_placement_requests.member_id')->select('crm_fellowship_placement_requests.*', 'members.member_no', 'members.first_name', 'members.last_name')->latest()->paginate($this->perPage($request))]);
    }

    public function storePlacement(Request $request)
    {
        $member = app(MemberAccountResolver::class)->resolve($request->user());
        abort_unless($member, 403, 'Your account is not linked to a member profile.');
        $data = $request->validate(['fellowship_id' => 'nullable|exists:fellowships,id', 'reason' => 'nullable|string|max:2000']);
        abort_if(DB::table('crm_fellowship_placement_requests')->where('member_id', $member->id)->whereIn('status', ['submitted', 'under_review'])->exists(), 422, 'You already have an active placement request.');
        $id = DB::table('crm_fellowship_placement_requests')->insertGetId([...$data, 'reference' => 'YBC-PLC-'.strtoupper(Str::random(8)), 'member_id' => $member->id, 'requested_by' => $request->user()->id, 'status' => 'submitted', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('crm_fellowship_placement_requests')->find($id)], 201);
    }

    public function placementAction(Request $request, int $placement, string $action)
    {
        $this->allow($request, 'crm.placements.manage');
        abort_unless(in_array($action, ['review', 'approve', 'reject'], true), 422, 'Unsupported placement action.');
        $status = ['review' => 'under_review', 'approve' => 'approved', 'reject' => 'rejected'][$action];
        DB::table('crm_fellowship_placement_requests')->whereKey($placement)->update(['status' => $status, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'updated_at' => now()]);
        return response()->json(['message' => 'Placement request updated.']);
    }

    public function memberTimeline(Request $request)
    {
        $member = app(MemberAccountResolver::class)->resolve($request->user());
        abort_unless($member, 403, 'Your account is not linked to a member profile.');
        return response()->json(['data' => ['member' => ['id' => $member->id, 'member_no' => $member->member_no, 'name' => trim($member->first_name.' '.$member->last_name)], 'placements' => DB::table('crm_fellowship_placement_requests')->where('member_id', $member->id)->select(['reference', 'status', 'created_at', 'reviewed_at'])->latest()->get(), 'connections' => DB::table('crm_connection_requests')->where('member_id', $member->id)->select(['reference', 'subject', 'status', 'created_at'])->latest()->get()]]);
    }

    public function preferences(Request $request)
    {
        $member = app(MemberAccountResolver::class)->resolve($request->user());
        return response()->json(['data' => DB::table('crm_contact_preferences')->where('user_id', $request->user()->id)->first() ?: ['welcome_contact' => true, 'event_contact' => true, 'fellowship_contact' => true, 'preferred_language' => 'en', 'preferred_method' => 'in_app', 'member_id' => $member?->id]]);
    }

    public function updatePreferences(Request $request)
    {
        $member = app(MemberAccountResolver::class)->resolve($request->user());
        $data = $request->validate(['welcome_contact' => 'sometimes|boolean', 'event_contact' => 'sometimes|boolean', 'fellowship_contact' => 'sometimes|boolean', 'preferred_language' => 'sometimes|in:en,my', 'preferred_method' => 'sometimes|in:email,phone,in_app']);
        DB::table('crm_contact_preferences')->updateOrInsert(['user_id' => $request->user()->id], [...$data, 'member_id' => $member?->id, 'created_at' => now(), 'updated_at' => now()]);
        return $this->preferences($request);
    }

    public function consents(Request $request)
    {
        return response()->json(['data' => DB::table('crm_consent_records')->where('user_id', $request->user()->id)->select(['id', 'consent_type', 'status', 'source', 'recorded_at'])->latest('recorded_at')->get()]);
    }

    public function storeConsent(Request $request)
    {
        $member = app(MemberAccountResolver::class)->resolve($request->user());
        $data = $request->validate(['consent_type' => 'required|string|max:80', 'status' => 'required|in:granted,withdrawn']);
        DB::table('crm_consent_records')->insert([...$data, 'user_id' => $request->user()->id, 'member_id' => $member?->id, 'source' => 'member_portal', 'recorded_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['message' => 'Consent preference recorded.']);
    }

    private function allow(Request $request, string $permission): void { abort_unless($request->user()?->hasPermission($permission) || $request->user()?->hasPermission('crm.manage'), 403, 'You do not have permission to access CRM.'); }
    private function perPage(Request $request): int { return min(max($request->integer('per_page', 25), 1), 100); }
}
