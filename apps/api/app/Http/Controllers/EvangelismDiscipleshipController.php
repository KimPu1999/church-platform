<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EvangelismDiscipleshipController extends Controller
{
    private const CONSENT_PURPOSES = ['support', 'follow_up', 'discipleship', 'mentor', 'progress', 'baptism', 'media', 'membership_handoff'];

    public function evangelismDashboard(Request $request)
    {
        $this->allow($request, 'evangelism.dashboard.view');
        return response()->json(['data' => ['kpis' => [
            'active_campaigns' => DB::table('evangelism_campaigns')->where('status', 'active')->count(),
            'upcoming_activities' => DB::table('evangelism_activities')->where('starts_at', '>=', now())->whereNotIn('status', ['cancelled', 'archived'])->count(),
            'active_teams' => DB::table('evangelism_teams')->where('status', 'active')->count(),
            'open_followups' => DB::table('evangelism_followups')->where('status', 'open')->where('consent_status', 'granted')->count(),
            'active_participants' => DB::table('discipleship_participants')->where('status', 'active')->count(),
            'active_learning_plans' => DB::table('discipleship_learning_plans')->whereIn('status', ['proposed', 'active'])->count(),
            'baptism_applications' => DB::table('baptism_applications')->whereIn('status', ['submitted', 'under_review', 'approved'])->count(),
            'upcoming_baptism_services' => DB::table('baptism_service_links')->where('scheduled_at', '>=', now())->where('status', 'planned')->count(),
        ], 'upcoming_activities' => DB::table('evangelism_activities')->where('starts_at', '>=', now())->where('public_visible', true)->orderBy('starts_at')->limit(8)->get(['id', 'reference', 'title', 'activity_type', 'starts_at', 'ends_at', 'venue'])]]);
    }

    public function campaigns(Request $request)
    {
        $this->allow($request, 'evangelism.campaigns.manage');
        $q = DB::table('evangelism_campaigns')->select(['id', 'reference', 'title', 'campaign_type', 'coordinator_id', 'starts_on', 'ends_on', 'status', 'public_visible', 'created_at'])->latest();
        if ($request->filled('status')) $q->where('status', $request->input('status'));
        return response()->json(['data' => $q->paginate($this->perPage($request))]);
    }

    public function storeCampaign(Request $request)
    {
        $this->allow($request, 'evangelism.campaigns.manage');
        $data = $request->validate(['title' => 'required|string|max:180', 'description' => 'nullable|string|max:5000', 'campaign_type' => 'required|in:community_outreach,personal_witness,church_planting,online,mission_event', 'coordinator_id' => 'nullable|exists:users,id', 'mission_program_id' => 'nullable|integer', 'event_id' => 'nullable|integer', 'starts_on' => 'nullable|date', 'ends_on' => 'nullable|date|after_or_equal:starts_on', 'public_visible' => 'nullable|boolean']);
        $id = DB::table('evangelism_campaigns')->insertGetId([...$data, 'reference' => 'EVG-CAMP-'.Str::upper(Str::random(8)), 'status' => 'draft', 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, 'campaign.created', 'evangelism_campaigns', $id);
        return response()->json(['data' => DB::table('evangelism_campaigns')->find($id)], 201);
    }

    public function campaignAction(Request $request, int $campaign, string $action)
    {
        $this->allow($request, 'evangelism.campaigns.manage');
        abort_unless(in_array($action, ['submit', 'approve', 'activate', 'archive'], true), 404);
        $updates = match ($action) { 'submit' => ['status' => 'under_review'], 'approve' => ['status' => 'approved'], 'activate' => ['status' => 'active'], default => ['status' => 'archived', 'public_visible' => false] };
        abort_unless(DB::table('evangelism_campaigns')->where('id', $campaign)->update([...$updates, 'updated_at' => now()]), 404, 'Campaign not found.');
        $this->audit($request, 'campaign.'.$action, 'evangelism_campaigns', $campaign);
        return response()->json(['data' => DB::table('evangelism_campaigns')->find($campaign)]);
    }

    public function activities(Request $request)
    {
        $this->allow($request, 'evangelism.activities.manage');
        return response()->json(['data' => DB::table('evangelism_activities')->select(['id', 'reference', 'campaign_id', 'title', 'activity_type', 'starts_at', 'ends_at', 'venue', 'status', 'public_visible', 'attendance_total'])->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))->latest('starts_at')->paginate($this->perPage($request))]);
    }

    public function storeActivity(Request $request)
    {
        $this->allow($request, 'evangelism.activities.manage');
        $data = $request->validate(['campaign_id' => 'nullable|exists:evangelism_campaigns,id', 'mission_activity_id' => 'nullable|integer', 'event_id' => 'nullable|integer', 'title' => 'required|string|max:180', 'activity_type' => 'required|string|max:60', 'starts_at' => 'required|date', 'ends_at' => 'nullable|date|after:starts_at', 'venue' => 'nullable|string|max:180', 'public_visible' => 'nullable|boolean', 'attendance_total' => 'nullable|integer|min:0', 'operational_notes' => 'nullable|string|max:5000']);
        $id = DB::table('evangelism_activities')->insertGetId([...$data, 'reference' => 'EVG-ACT-'.Str::upper(Str::random(8)), 'status' => 'scheduled', 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('evangelism_activities')->find($id)], 201);
    }

    public function teams(Request $request)
    {
        $this->allow($request, 'evangelism.teams.manage');
        return response()->json(['data' => DB::table('evangelism_teams')->select(['id', 'reference', 'campaign_id', 'name', 'leader_user_id', 'status', 'created_at'])->latest()->paginate($this->perPage($request))]);
    }

    public function storeTeam(Request $request)
    {
        $this->allow($request, 'evangelism.teams.manage');
        $data = $request->validate(['campaign_id' => 'nullable|exists:evangelism_campaigns,id', 'name' => 'required|string|max:180', 'leader_user_id' => 'nullable|exists:users,id', 'description' => 'nullable|string|max:3000']);
        $id = DB::table('evangelism_teams')->insertGetId([...$data, 'reference' => 'EVG-TEAM-'.Str::upper(Str::random(8)), 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('evangelism_teams')->find($id)], 201);
    }

    public function publicDiscovery()
    {
        return response()->json(['data' => ['campaigns' => DB::table('evangelism_campaigns')->where('status', 'active')->where('public_visible', true)->select(['reference', 'title', 'description', 'campaign_type', 'starts_on', 'ends_on'])->latest()->get(), 'activities' => DB::table('evangelism_activities')->where('status', 'scheduled')->where('public_visible', true)->where('starts_at', '>=', now())->select(['reference', 'title', 'activity_type', 'starts_at', 'ends_at', 'venue'])->orderBy('starts_at')->get(), 'resources' => DB::table('evangelism_resources')->where('review_status', 'approved')->where('public_visible', true)->select(['id', 'title', 'description', 'resource_type', 'language', 'external_url'])->latest()->get()]]);
    }

    public function publicSupportRequest(Request $request)
    {
        $data = $request->validate(['display_name' => 'required|string|max:180', 'contact_email' => 'nullable|email|max:180', 'contact_phone' => 'nullable|string|max:40', 'preferred_language' => 'nullable|string|max:20', 'requested_contact_type' => 'required|in:welcome_contact,bible_study_intro,mentor_intro,course_orientation,baptism_information,pastoral_referral', 'contact_consent' => 'required|accepted', 'support_summary' => 'nullable|string|max:2000']);
        $participantId = DB::table('discipleship_participants')->insertGetId(['reference' => 'DISC-'.Str::upper(Str::random(8)), 'display_name' => $data['display_name'], 'contact_email' => $data['contact_email'] ?? null, 'contact_phone' => $data['contact_phone'] ?? null, 'preferred_language' => $data['preferred_language'] ?? 'en', 'source' => 'public_support_request', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('discipleship_consents')->insert(['participant_id' => $participantId, 'purpose' => 'support', 'status' => 'granted', 'granted_at' => now(), 'source' => 'public_support_request', 'created_at' => now(), 'updated_at' => now()]);
        $id = DB::table('evangelism_followups')->insertGetId(['reference' => 'EVG-FU-'.Str::upper(Str::random(8)), 'participant_reference' => DB::table('discipleship_participants')->where('id', $participantId)->value('reference'), 'requested_contact_type' => $data['requested_contact_type'], 'consent_status' => 'granted', 'status' => 'open', 'restricted_notes' => $data['support_summary'] ?? null, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['message' => 'Your request was received. A church team member will contact you only for the support you requested.', 'reference' => DB::table('evangelism_followups')->where('id', $id)->value('reference')], 201);
    }

    public function participants(Request $request)
    {
        $this->allow($request, 'discipleship.reports.view');
        return response()->json(['data' => DB::table('discipleship_participants')->select(['id', 'reference', 'display_name', 'preferred_language', 'source', 'membership_created', 'status', 'created_at'])->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))->latest()->paginate($this->perPage($request))]);
    }

    public function registerParticipant(Request $request)
    {
        $this->allow($request, 'discipleship.plans.manage');
        $data = $request->validate(['user_id' => 'nullable|exists:users,id', 'member_id' => 'nullable|exists:members,id', 'display_name' => 'required|string|max:180', 'contact_email' => 'nullable|email|max:180', 'contact_phone' => 'nullable|string|max:40', 'preferred_language' => 'nullable|string|max:20', 'source' => 'nullable|string|max:60', 'consents' => 'nullable|array']);
        $id = DB::table('discipleship_participants')->insertGetId(['user_id' => $data['user_id'] ?? null, 'member_id' => $data['member_id'] ?? null, 'display_name' => $data['display_name'], 'contact_email' => $data['contact_email'] ?? null, 'contact_phone' => $data['contact_phone'] ?? null, 'preferred_language' => $data['preferred_language'] ?? 'en', 'source' => $data['source'] ?? 'staff_registration', 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        foreach (array_intersect($data['consents'] ?? [], self::CONSENT_PURPOSES) as $purpose) DB::table('discipleship_consents')->insert(['participant_id' => $id, 'purpose' => $purpose, 'status' => 'granted', 'granted_at' => now(), 'recorded_by' => $request->user()->id, 'source' => 'staff_registration', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('discipleship_participants')->find($id)], 201);
    }

    public function memberParticipant(Request $request)
    {
        $participant = $this->participantForUser($request);
        abort_unless($participant, 404, 'No discipleship participant profile is linked to this account.');
        return response()->json(['data' => ['participant' => $participant, 'consents' => DB::table('discipleship_consents')->where('participant_id', $participant->id)->select(['purpose', 'status', 'granted_at', 'withdrawn_at'])->get(), 'plans' => DB::table('discipleship_learning_plans')->where('participant_id', $participant->id)->latest()->get(['id', 'reference', 'pathway_id', 'stage_id', 'course_id', 'status', 'participant_accepted', 'target_date']), 'applications' => DB::table('baptism_applications')->where('participant_id', $participant->id)->latest()->get(['id', 'reference', 'status', 'submitted_at'])]]);
    }

    public function consent(Request $request, int $participant)
    {
        $this->allow($request, 'discipleship.plans.manage');
        $data = $request->validate(['purpose' => 'required|in:'.implode(',', self::CONSENT_PURPOSES), 'status' => 'required|in:granted,withdrawn']);
        DB::table('discipleship_consents')->updateOrInsert(['participant_id' => $participant, 'purpose' => $data['purpose']], ['status' => $data['status'], 'granted_at' => $data['status'] === 'granted' ? now() : null, 'withdrawn_at' => $data['status'] === 'withdrawn' ? now() : null, 'recorded_by' => $request->user()->id, 'updated_at' => now(), 'created_at' => now()]);
        if ($data['status'] === 'withdrawn' && in_array($data['purpose'], ['support', 'follow_up', 'mentor'], true)) DB::table('evangelism_followups')->where('participant_reference', DB::table('discipleship_participants')->where('id', $participant)->value('reference'))->update(['consent_status' => 'withdrawn', 'status' => 'closed', 'opted_out_at' => now(), 'updated_at' => now()]);
        return response()->json(['message' => 'Consent preference updated.']);
    }

    public function pathways(Request $request)
    {
        $this->allow($request, 'discipleship.pathways.manage');
        return response()->json(['data' => DB::table('discipleship_pathways')->select(['id', 'reference', 'name', 'description', 'language', 'public_visible', 'status', 'created_at'])->latest()->paginate($this->perPage($request))]);
    }

    public function storePathway(Request $request)
    {
        $this->allow($request, 'discipleship.pathways.manage');
        $data = $request->validate(['name' => 'required|string|max:180', 'description' => 'nullable|string|max:5000', 'language' => 'nullable|string|max:20', 'public_visible' => 'nullable|boolean']);
        $id = DB::table('discipleship_pathways')->insertGetId([...$data, 'reference' => 'PATH-'.Str::upper(Str::random(8)), 'status' => 'active', 'owner_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('discipleship_pathways')->find($id)], 201);
    }

    public function storeStage(Request $request, int $pathway)
    {
        $this->allow($request, 'discipleship.pathways.manage');
        $data = $request->validate(['title' => 'required|string|max:180', 'description' => 'nullable|string|max:3000', 'display_order' => 'required|integer|min:0', 'course_id' => 'nullable|exists:education_courses,id']);
        $id = DB::table('discipleship_pathway_stages')->insertGetId([...$data, 'pathway_id' => $pathway, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('discipleship_pathway_stages')->find($id)], 201);
    }

    public function plans(Request $request)
    {
        $this->allow($request, 'discipleship.reports.view');
        return response()->json(['data' => DB::table('discipleship_learning_plans')->join('discipleship_participants', 'discipleship_participants.id', '=', 'discipleship_learning_plans.participant_id')->leftJoin('discipleship_pathways', 'discipleship_pathways.id', '=', 'discipleship_learning_plans.pathway_id')->select(['discipleship_learning_plans.id', 'discipleship_learning_plans.reference', 'discipleship_learning_plans.participant_id', 'discipleship_participants.display_name', 'discipleship_pathways.name as pathway_name', 'discipleship_learning_plans.status', 'discipleship_learning_plans.participant_accepted', 'discipleship_learning_plans.target_date', 'discipleship_learning_plans.created_at'])->latest('discipleship_learning_plans.created_at')->paginate($this->perPage($request))]);
    }

    public function storePlan(Request $request)
    {
        $this->allow($request, 'discipleship.plans.manage');
        $data = $request->validate(['participant_id' => 'required|exists:discipleship_participants,id', 'pathway_id' => 'nullable|exists:discipleship_pathways,id', 'stage_id' => 'nullable|exists:discipleship_pathway_stages,id', 'course_id' => 'nullable|exists:education_courses,id', 'target_date' => 'nullable|date']);
        $this->requireConsent((int) $data['participant_id'], 'discipleship');
        $id = DB::table('discipleship_learning_plans')->insertGetId([...$data, 'reference' => 'PLAN-'.Str::upper(Str::random(8)), 'assigned_by' => $request->user()->id, 'status' => 'proposed', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('discipleship_learning_plans')->find($id)], 201);
    }

    public function acceptPlan(Request $request, int $plan)
    {
        $participant = $this->participantForUser($request); $row = DB::table('discipleship_learning_plans')->where('id', $plan)->firstOrFail(); abort_unless($participant && $row->participant_id === $participant->id, 403, 'You may only accept your own learning plan.');
        DB::table('discipleship_learning_plans')->where('id', $plan)->update(['participant_accepted' => true, 'accepted_at' => now(), 'status' => 'active', 'updated_at' => now()]);
        return response()->json(['message' => 'Learning plan accepted.']);
    }

    public function progress(Request $request, int $plan)
    {
        $row = DB::table('discipleship_learning_plans')->where('id', $plan)->firstOrFail(); $participant = $this->participantForUser($request); abort_unless($participant && $row->participant_id === $participant->id, 403, 'You may only update your own progress.');
        $this->requireConsent($participant->id, 'progress');
        $data = $request->validate(['event_type' => 'required|string|max:60', 'status' => 'nullable|string|max:40', 'participant_note' => 'nullable|string|max:4000', 'private_reflection' => 'nullable|string|max:8000']);
        $id = DB::table('discipleship_progress_events')->insertGetId([...$data, 'plan_id' => $plan, 'participant_id' => $participant->id, 'recorded_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('discipleship_progress_events')->where('id', $id)->select(['id', 'event_type', 'status', 'participant_note', 'reflection_private', 'created_at'])->first()], 201);
    }

    public function mentors(Request $request)
    {
        $this->allow($request, 'discipleship.mentors.manage');
        return response()->json(['data' => DB::table('discipleship_mentors')->join('users', 'users.id', '=', 'discipleship_mentors.user_id')->select(['discipleship_mentors.id', 'user_id', 'users.name', 'status', 'eligibility_confirmed', 'training_confirmed', 'safeguarding_cleared', 'workload_limit', 'created_at'])->latest('discipleship_mentors.created_at')->paginate($this->perPage($request))]);
    }

    public function storeMentor(Request $request)
    {
        $this->allow($request, 'discipleship.mentors.manage');
        $data = $request->validate(['user_id' => 'required|exists:users,id', 'member_id' => 'nullable|exists:members,id', 'workload_limit' => 'nullable|integer|min:1|max:20']);
        $id = DB::table('discipleship_mentors')->insertGetId([...$data, 'status' => 'pending_review', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('discipleship_mentors')->find($id)], 201);
    }

    public function assignMentor(Request $request)
    {
        $this->allow($request, 'discipleship.mentors.manage');
        $data = $request->validate(['participant_id' => 'required|exists:discipleship_participants,id', 'mentor_id' => 'required|exists:discipleship_mentors,id']);
        $this->requireConsent((int) $data['participant_id'], 'mentor');
        $id = DB::transaction(function () use ($data) {
            $mentor = DB::table('discipleship_mentors')->where('id', $data['mentor_id'])->lockForUpdate()->firstOrFail();
            abort_unless($mentor->status === 'active' && $mentor->eligibility_confirmed && $mentor->training_confirmed && $mentor->safeguarding_cleared, 422, 'The mentor is not eligible for assignment.');
            $load = DB::table('discipleship_mentor_assignments')->where('mentor_id', $mentor->id)->where('status', 'active')->count(); abort_if($load >= $mentor->workload_limit, 409, 'The mentor has reached their workload limit.');
            abort_if(DB::table('discipleship_mentor_assignments')->where('participant_id', $data['participant_id'])->whereIn('status', ['proposed', 'active'])->exists(), 409, 'The participant already has a mentor assignment.');
            return DB::table('discipleship_mentor_assignments')->insertGetId([...$data, 'status' => 'proposed', 'created_at' => now(), 'updated_at' => now()]);
        });
        return response()->json(['data' => DB::table('discipleship_mentor_assignments')->find($id)], 201);
    }

    public function mentorAssignmentAction(Request $request, int $assignment, string $action)
    {
        $this->allow($request, 'discipleship.assignments.approve');
        abort_unless(in_array($action, ['approve', 'withdraw'], true), 404);
        $row = DB::table('discipleship_mentor_assignments')->where('id', $assignment)->firstOrFail(); $status = $action === 'approve' ? 'active' : 'withdrawn';
        DB::table('discipleship_mentor_assignments')->where('id', $assignment)->update(['status' => $status, 'approved_by' => $request->user()->id, 'started_at' => $status === 'active' ? now() : null, 'ended_at' => $status === 'withdrawn' ? now() : null, 'updated_at' => now()]);
        return response()->json(['data' => DB::table('discipleship_mentor_assignments')->find($row->id)]);
    }

    public function storeSession(Request $request)
    {
        $this->allow($request, 'discipleship.sessions.manage');
        $data = $request->validate(['assignment_id' => 'required|exists:discipleship_mentor_assignments,id', 'starts_at' => 'required|date', 'ends_at' => 'nullable|date|after:starts_at', 'location' => 'nullable|string|max:180', 'participant_notes' => 'nullable|string|max:4000', 'private_notes' => 'nullable|string|max:4000']);
        $assignment = DB::table('discipleship_mentor_assignments')->where('id', $data['assignment_id'])->where('status', 'active')->firstOrFail();
        abort_if(DB::table('discipleship_sessions')->where('assignment_id', $assignment->id)->where('status', 'scheduled')->where('starts_at', $data['starts_at'])->exists(), 409, 'A session already exists at this time.');
        $id = DB::table('discipleship_sessions')->insertGetId([...$data, 'recorded_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('discipleship_sessions')->find($id)], 201);
    }

    public function readingPlans(Request $request)
    {
        $this->allow($request, 'discipleship.plans.manage');
        return response()->json(['data' => DB::table('discipleship_reading_plans')->select(['id', 'reference', 'title', 'language', 'description', 'status', 'public_visible'])->latest()->paginate($this->perPage($request))]);
    }

    public function storeReadingPlan(Request $request)
    {
        $this->allow($request, 'discipleship.plans.manage');
        $data = $request->validate(['title' => 'required|string|max:180', 'description' => 'nullable|string|max:3000', 'language' => 'nullable|string|max:20', 'public_visible' => 'nullable|boolean']);
        $id = DB::table('discipleship_reading_plans')->insertGetId([...$data, 'reference' => 'READ-'.Str::upper(Str::random(8)), 'status' => 'active', 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('discipleship_reading_plans')->find($id)], 201);
    }

    public function baptismPrograms(Request $request)
    {
        $this->allow($request, 'baptism.services.manage');
        return response()->json(['data' => DB::table('baptism_preparation_programs')->latest()->paginate($this->perPage($request))]);
    }

    public function storeBaptismProgram(Request $request)
    {
        $this->allow($request, 'baptism.services.manage');
        $data = $request->validate(['title' => 'required|string|max:180', 'description' => 'nullable|string|max:4000', 'pathway_id' => 'nullable|exists:discipleship_pathways,id', 'language' => 'nullable|string|max:20', 'public_visible' => 'nullable|boolean']);
        $id = DB::table('baptism_preparation_programs')->insertGetId([...$data, 'reference' => 'BAPT-PROG-'.Str::upper(Str::random(8)), 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('baptism_preparation_programs')->find($id)], 201);
    }

    public function baptismApplications(Request $request)
    {
        $this->allow($request, 'baptism.applications.review');
        return response()->json(['data' => DB::table('baptism_applications')->join('discipleship_participants', 'discipleship_participants.id', '=', 'baptism_applications.participant_id')->select(['baptism_applications.id', 'baptism_applications.reference', 'baptism_applications.participant_id', 'discipleship_participants.display_name', 'baptism_applications.program_id', 'baptism_applications.ceremony_request_id', 'baptism_applications.status', 'baptism_applications.consent_confirmed', 'baptism_applications.submitted_at'])->when($request->filled('status'), fn ($q) => $q->where('baptism_applications.status', $request->input('status')))->latest('baptism_applications.created_at')->paginate($this->perPage($request))]);
    }

    public function storeBaptismApplication(Request $request)
    {
        $this->allow($request, 'baptism.applications.review');
        $data = $request->validate(['participant_id' => 'required|exists:discipleship_participants,id', 'program_id' => 'nullable|exists:baptism_preparation_programs,id', 'applicant_statement' => 'nullable|string|max:6000', 'consent_confirmed' => 'required|accepted']);
        $this->requireConsent((int) $data['participant_id'], 'baptism');
        abort_if(DB::table('baptism_applications')->where('participant_id', $data['participant_id'])->whereIn('status', ['submitted', 'under_review', 'approved'])->exists(), 409, 'An active baptism application already exists for this participant.');
        $id = DB::table('baptism_applications')->insertGetId([...$data, 'reference' => 'BAPT-'.Str::upper(Str::random(8)), 'status' => 'submitted', 'submitted_by' => $request->user()->id, 'submitted_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('baptism_applications')->find($id)], 201);
    }

    public function reviewBaptismApplication(Request $request, int $application)
    {
        $this->allow($request, 'baptism.applications.review');
        $data = $request->validate(['decision' => 'required|in:approve,request_information,decline,withdraw', 'restricted_notes' => 'nullable|string|max:5000']);
        $status = ['approve' => 'approved', 'request_information' => 'information_requested', 'decline' => 'declined', 'withdraw' => 'withdrawn'][$data['decision']];
        DB::transaction(function () use ($request, $application, $data, $status) {
            $row = DB::table('baptism_applications')->where('id', $application)->lockForUpdate()->firstOrFail(); abort_if(in_array($row->status, ['completed', 'withdrawn'], true), 422, 'This application is closed.');
            DB::table('baptism_applications')->where('id', $application)->update(['status' => $status, 'updated_at' => now()]);
            DB::table('baptism_review_decisions')->insert(['application_id' => $application, 'reviewer_id' => $request->user()->id, 'decision' => $data['decision'], 'restricted_notes' => $data['restricted_notes'] ?? null, 'decided_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        });
        return response()->json(['message' => 'Baptism application updated.']);
    }

    public function baptismServices(Request $request)
    {
        $this->allow($request, 'baptism.services.manage');
        return response()->json(['data' => DB::table('baptism_service_links')->join('baptism_applications', 'baptism_applications.id', '=', 'baptism_service_links.application_id')->select(['baptism_service_links.*', 'baptism_applications.reference as application_reference'])->latest('scheduled_at')->paginate($this->perPage($request))]);
    }

    public function storeBaptismService(Request $request)
    {
        $this->allow($request, 'baptism.services.manage');
        $data = $request->validate(['application_id' => 'required|exists:baptism_applications,id', 'worship_service_id' => 'nullable|integer', 'ceremony_request_id' => 'nullable|exists:ceremony_requests,id', 'scheduled_at' => 'required|date', 'location' => 'nullable|string|max:180']);
        abort_unless(DB::table('baptism_applications')->where('id', $data['application_id'])->where('status', 'approved')->exists(), 422, 'Only approved applications can be scheduled.');
        abort_if(DB::table('baptism_service_links')->where('scheduled_at', $data['scheduled_at'])->where('status', 'planned')->exists(), 409, 'A baptism service link already exists at this time.');
        $id = DB::table('baptism_service_links')->insertGetId([...$data, 'status' => 'planned', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('baptism_service_links')->find($id)], 201);
    }

    public function completeBaptism(Request $request, int $application)
    {
        $this->allow($request, 'baptism.records.confirm');
        $data = $request->validate(['completed_on' => 'required|date|before_or_equal:today', 'ceremony_request_id' => 'nullable|exists:ceremony_requests,id', 'restricted_notes' => 'nullable|string|max:4000']);
        $id = DB::transaction(function () use ($request, $application, $data) {
            $row = DB::table('baptism_applications')->where('id', $application)->lockForUpdate()->firstOrFail(); abort_unless($row->status === 'approved', 422, 'Only approved applications can be completed.'); abort_if(DB::table('baptism_completion_records')->where('application_id', $application)->exists(), 409, 'Baptism completion is already recorded.');
            $id = DB::table('baptism_completion_records')->insertGetId(['application_id' => $application, 'ceremony_request_id' => $data['ceremony_request_id'] ?? $row->ceremony_request_id, 'completed_on' => $data['completed_on'], 'confirmed_by' => $request->user()->id, 'restricted_notes' => $data['restricted_notes'] ?? null, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('baptism_applications')->where('id', $application)->update(['status' => 'completed', 'updated_at' => now()]);
            return $id;
        });
        return response()->json(['data' => DB::table('baptism_completion_records')->find($id)], 201);
    }

    public function issueBaptismCertificate(Request $request, int $application)
    {
        $this->allow($request, 'baptism.certificates.issue');
        $id = DB::transaction(function () use ($request, $application) {
            $row = DB::table('baptism_applications')->where('id', $application)->lockForUpdate()->firstOrFail(); abort_unless($row->status === 'completed', 422, 'The baptism must be completed before issuing a certificate.'); abort_if(DB::table('baptism_certificate_links')->where('application_id', $application)->exists(), 409, 'A baptism certificate link already exists.');
            $certificateId = null;
            if ($row->ceremony_request_id && DB::table('ceremony_requests')->where('id', $row->ceremony_request_id)->where('status', 'completed')->exists()) {
                $memberId = DB::table('discipleship_participants')->where('id', $row->participant_id)->value('member_id');
                $certificateId = DB::table('church_certificates')->insertGetId(['certificate_number' => 'YBC-BAPT-'.Str::upper(Str::random(8)), 'ceremony_request_id' => $row->ceremony_request_id, 'member_id' => $memberId, 'certificate_type' => 'baptism', 'status' => 'issued', 'issued_at' => now(), 'issued_by' => $request->user()->id, 'verification_hash' => hash_hmac('sha256', (string) $row->reference, config('app.key')), 'created_at' => now(), 'updated_at' => now()]);
            }
            return DB::table('baptism_certificate_links')->insertGetId(['application_id' => $application, 'church_certificate_id' => $certificateId, 'issued_by' => $request->user()->id, 'status' => 'issued', 'created_at' => now(), 'updated_at' => now()]);
        });
        return response()->json(['data' => DB::table('baptism_certificate_links')->where('id', $id)->first()], 201);
    }

    public function membershipHandoff(Request $request)
    {
        $this->allow($request, 'baptism.records.confirm');
        $data = $request->validate(['participant_id' => 'required|exists:discipleship_participants,id', 'application_id' => 'nullable|exists:baptism_applications,id', 'participant_consent' => 'required|accepted']);
        $this->requireConsent((int) $data['participant_id'], 'membership_handoff');
        $id = DB::table('discipleship_membership_handoffs')->insertGetId([...$data, 'status' => 'proposed', 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('discipleship_membership_handoffs')->find($id)], 201);
    }

    public function reports(Request $request)
    {
        $this->allow($request, 'discipleship.reports.view');
        return response()->json(['data' => ['participants_by_source' => DB::table('discipleship_participants')->select('source')->selectRaw('COUNT(*) as total')->groupBy('source')->get(), 'plans_by_status' => DB::table('discipleship_learning_plans')->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->get(), 'applications_by_status' => DB::table('baptism_applications')->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->get(), 'followups_by_status' => DB::table('evangelism_followups')->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->get()]]);
    }

    private function requireConsent(int $participant, string $purpose): void
    {
        abort_unless(DB::table('discipleship_consents')->where('participant_id', $participant)->where('purpose', $purpose)->where('status', 'granted')->exists(), 422, 'Current participant consent is required for this action.');
    }

    private function participantForUser(Request $request): ?object
    {
        $memberId = app(\App\Services\MemberAccountResolver::class)->resolve($request->user())?->id;
        return DB::table('discipleship_participants')->where(fn ($q) => $q->where('user_id', $request->user()->id)->when($memberId, fn ($inner) => $inner->orWhere('member_id', $memberId)))->where('status', 'active')->first();
    }
}
