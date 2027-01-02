<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FamilyFellowshipOperationsController extends Controller
{
    public function familyDashboard(Request $request)
    {
        $this->allow($request, 'family.dashboard.view');
        return response()->json(['data' => [
            'kpis' => [
                'registered_households' => DB::table('families')->whereNull('archived_at')->count(),
                'active_programs' => DB::table('family_ministry_programs')->whereIn('status', ['open', 'active'])->count(),
                'children_enrolled' => DB::table('family_ministry_enrollments')->whereIn('status', ['approved', 'enrolled'])->count(),
                'youth_participants' => DB::table('family_ministry_enrollments')->whereNotNull('youth_user_id')->whereIn('status', ['approved', 'enrolled'])->count(),
                'todays_classes' => DB::table('family_class_sessions')->whereDate('starts_at', today())->count(),
                'children_checked_in' => DB::table('family_child_checkins')->whereDate('checked_in_at', today())->whereNull('checked_out_at')->count(),
                'upcoming_youth_events' => DB::table('family_ministry_events')->where('event_type', 'like', '%youth%')->where('starts_at', '>=', now())->where('status', '!=', 'archived')->count(),
                'pending_guardian_consents' => DB::table('family_consent_records')->where('status', 'pending')->count(),
                'assigned_teachers' => DB::table('family_ministry_classes')->whereNotNull('lead_teacher_id')->where('status', 'active')->count(),
                'upcoming_workshops' => DB::table('family_ministry_events')->where('event_type', 'like', '%workshop%')->where('starts_at', '>=', now())->count(),
            ],
            'schedule' => DB::table('family_class_sessions')->join('family_ministry_classes', 'family_ministry_classes.id', '=', 'family_class_sessions.class_id')->select('family_class_sessions.id', 'family_class_sessions.starts_at', 'family_class_sessions.ends_at', 'family_ministry_classes.title', 'family_ministry_classes.classroom')->whereDate('starts_at', today())->orderBy('starts_at')->limit(12)->get(),
            'privacy' => 'Dashboard responses omit child identities, care instructions, contact details, incident descriptions, and safeguarding notes.',
        ]]);
    }

    public function households(Request $request)
    {
        $this->allow($request, 'family.households.manage');
        return response()->json(['data' => DB::table('families')->whereNull('archived_at')->select('id', 'family_no', 'name', 'display_name', 'preferred_language', 'registration_status', 'created_at')->latest()->paginate($this->perPage($request))]);
    }

    public function programs(Request $request)
    {
        $this->allow($request, 'family.programs.manage');
        return response()->json(['data' => DB::table('family_ministry_programs')->latest()->paginate($this->perPage($request))]);
    }

    public function storeProgram(Request $request)
    {
        $this->allow($request, 'family.programs.manage');
        $data = $request->validate(['title' => 'required|string|max:180', 'description' => 'nullable|string|max:4000', 'program_type' => 'required|in:nursery,preschool,children_sunday_school,children_worship,vbs,children_choir,family_bible,youth_fellowship,youth_worship,youth_bible_study,youth_camp,youth_workshop,youth_outreach,mentoring,family_program', 'min_age' => 'nullable|integer|min:0|max:30', 'max_age' => 'nullable|integer|min:0|max:30|gte:min_age', 'capacity' => 'nullable|integer|min:1', 'schedule' => 'nullable|string|max:180', 'venue' => 'nullable|string|max:180', 'language' => 'nullable|string|max:20', 'status' => 'nullable|in:draft,open,active,paused,completed,archived']);
        $id = DB::table('family_ministry_programs')->insertGetId([...$data, 'reference' => 'FAM-PROG-'.strtoupper(Str::random(8)), 'coordinator_id' => $request->user()->id, 'status' => $data['status'] ?? 'draft', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('family_ministry_programs')->find($id)], 201);
    }

    public function children(Request $request)
    {
        $this->allow($request, 'family.children.manage');
        $q = DB::table('family_child_profiles')->select('id', 'child_reference', 'member_id', 'family_id', 'preferred_name', 'preferred_language', 'status', 'created_at');
        if ($request->filled('family_id')) $q->where('family_id', $request->integer('family_id'));
        if ($request->filled('status')) $q->where('status', $request->string('status'));
        return response()->json(['data' => $q->latest()->paginate($this->perPage($request))]);
    }

    public function storeChild(Request $request)
    {
        $this->allow($request, 'family.children.manage');
        $data = $request->validate(['member_id' => 'nullable|exists:members,id', 'family_id' => 'nullable|exists:families,id', 'preferred_name' => 'required|string|max:180', 'legal_name' => 'nullable|string|max:180', 'date_of_birth' => 'nullable|date|before:today', 'preferred_language' => 'nullable|string|max:20', 'care_instructions' => 'nullable|string|max:4000']);
        $id = DB::table('family_child_profiles')->insertGetId(['child_reference' => 'YBC-CH-'.strtoupper(Str::random(8)), 'member_id' => $data['member_id'] ?? null, 'family_id' => $data['family_id'] ?? null, 'preferred_name' => $data['preferred_name'], 'legal_name_ciphertext' => isset($data['legal_name']) ? Crypt::encryptString($data['legal_name']) : null, 'date_of_birth' => $data['date_of_birth'] ?? null, 'preferred_language' => $data['preferred_language'] ?? 'en', 'care_instructions_ciphertext' => isset($data['care_instructions']) ? Crypt::encryptString($data['care_instructions']) : null, 'created_by' => $request->user()->id, 'status' => 'pending_guardian_verification', 'created_at' => now(), 'updated_at' => now()]);
        $this->auditFamily($request, 'child.created', 'child', $id);
        return response()->json(['data' => DB::table('family_child_profiles')->find($id)], 201);
    }

    public function guardians(Request $request, int $child)
    {
        $this->allow($request, 'family.guardians.verify');
        return response()->json(['data' => DB::table('family_guardian_relationships')->where('child_id', $child)->select('id', 'child_id', 'adult_member_id', 'adult_user_id', 'relationship_type', 'verification_status', 'consent_authority', 'pickup_permission', 'emergency_contact_permission', 'starts_on', 'ends_on', 'reviewed_at')->latest()->get()]);
    }

    public function storeGuardian(Request $request, int $child)
    {
        $this->allow($request, 'family.guardians.verify');
        $data = $request->validate(['adult_member_id' => 'nullable|exists:members,id', 'adult_user_id' => 'nullable|exists:users,id', 'relationship_type' => 'required|string|max:60', 'consent_authority' => 'nullable|boolean', 'pickup_permission' => 'nullable|boolean', 'emergency_contact_permission' => 'nullable|boolean', 'starts_on' => 'nullable|date', 'ends_on' => 'nullable|date|after_or_equal:starts_on']);
        abort_unless(($data['adult_member_id'] ?? null) || ($data['adult_user_id'] ?? null), 422, 'An adult member or user is required.');
        $id = DB::table('family_guardian_relationships')->insertGetId([...$data, 'child_id' => $child, 'verification_status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('family_guardian_relationships')->find($id)], 201);
    }

    public function verifyGuardian(Request $request, int $guardian)
    {
        $this->allow($request, 'family.guardians.verify');
        $updated = DB::table('family_guardian_relationships')->where('id', $guardian)->update(['verification_status' => 'verified', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'updated_at' => now()]);
        abort_unless($updated, 404, 'Guardian relationship not found.');
        $this->auditFamily($request, 'guardian.verified', 'guardian', $guardian);
        return response()->json(['message' => 'Guardian relationship verified.']);
    }

    public function enroll(Request $request, int $program)
    {
        $this->allow($request, 'family.enrollments.manage');
        $data = $request->validate(['child_id' => 'nullable|exists:family_child_profiles,id', 'youth_user_id' => 'nullable|exists:users,id', 'guardian_id' => 'nullable|exists:family_guardian_relationships,id']);
        abort_unless(($data['child_id'] ?? null) || ($data['youth_user_id'] ?? null), 422, 'A child or youth participant is required.');
        $programRow = DB::table('family_ministry_programs')->where('id', $program)->lockForUpdate()->firstOrFail();
        abort_if($programRow->capacity && DB::table('family_ministry_enrollments')->where('program_id', $program)->whereIn('status', ['approved', 'enrolled'])->count() >= $programRow->capacity, 409, 'This family ministry program is at capacity.');
        $id = DB::table('family_ministry_enrollments')->insertGetId(['program_id' => $program, 'child_id' => $data['child_id'] ?? null, 'youth_user_id' => $data['youth_user_id'] ?? null, 'guardian_id' => $data['guardian_id'] ?? null, 'status' => 'pending_review', 'requested_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('family_ministry_enrollments')->find($id)], 201);
    }

    public function approveEnrollment(Request $request, int $enrollment)
    {
        $this->allow($request, 'family.enrollments.manage');
        $updated = DB::table('family_ministry_enrollments')->where('id', $enrollment)->where('status', 'pending_review')->update(['status' => 'enrolled', 'approved_at' => now(), 'updated_at' => now()]);
        abort_unless($updated, 422, 'Enrollment is not awaiting review.');
        return response()->json(['message' => 'Enrollment approved.']);
    }

    public function classes(Request $request)
    {
        $this->allow($request, 'family.programs.manage');
        return response()->json(['data' => DB::table('family_ministry_classes')->latest()->paginate($this->perPage($request))]);
    }

    public function storeClass(Request $request)
    {
        $this->allow($request, 'family.programs.manage');
        $data = $request->validate(['program_id' => 'required|exists:family_ministry_programs,id', 'title' => 'required|string|max:180', 'age_group' => 'nullable|string|max:80', 'classroom' => 'nullable|string|max:120', 'capacity' => 'nullable|integer|min:1', 'lead_teacher_id' => 'nullable|exists:users,id', 'supervision_requirements' => 'nullable|array']);
        $id = DB::table('family_ministry_classes')->insertGetId([...$data, 'reference' => 'FAM-CLASS-'.strtoupper(Str::random(8)), 'supervision_requirements' => isset($data['supervision_requirements']) ? json_encode($data['supervision_requirements']) : null, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('family_ministry_classes')->find($id)], 201);
    }

    public function checkin(Request $request, int $session)
    {
        $this->allow($request, 'family.checkin.record');
        $data = $request->validate(['child_id' => 'required|exists:family_child_profiles,id', 'guardian_relationship_id' => 'nullable|exists:family_guardian_relationships,id']);
        DB::transaction(function () use ($request, $session, $data) {
            $sessionRow = DB::table('family_class_sessions')->where('id', $session)->lockForUpdate()->firstOrFail();
            $enrolled = DB::table('family_ministry_enrollments')->join('family_ministry_classes', 'family_ministry_classes.program_id', '=', 'family_ministry_enrollments.program_id')->where('family_ministry_classes.id', $sessionRow->class_id)->where('child_id', $data['child_id'])->whereIn('family_ministry_enrollments.status', ['approved', 'enrolled'])->exists();
            abort_unless($enrolled, 422, 'The child is not actively enrolled in this class program.');
            abort_if(DB::table('family_child_checkins')->where('child_id', $data['child_id'])->where('session_id', $session)->exists(), 409, 'This child is already checked in.');
            if (!empty($data['guardian_relationship_id'])) abort_unless(DB::table('family_guardian_relationships')->where('id', $data['guardian_relationship_id'])->where('child_id', $data['child_id'])->where('verification_status', 'verified')->where('consent_authority', true)->exists(), 403, 'Verified guardian authority is required.');
            DB::table('family_child_checkins')->insert(['reference' => 'CHK-'.strtoupper(Str::random(8)), 'child_id' => $data['child_id'], 'session_id' => $session, 'guardian_relationship_id' => $data['guardian_relationship_id'] ?? null, 'recorded_by' => $request->user()->id, 'status' => 'checked_in', 'checked_in_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        });
        return response()->json(['message' => 'Child check-in recorded.']);
    }

    public function requestPickup(Request $request, int $checkin)
    {
        $this->allow($request, 'family.pickup.verify');
        $row = DB::table('family_child_checkins')->where('id', $checkin)->whereNull('checked_out_at')->firstOrFail();
        $data = $request->validate(['authorization_id' => 'required|exists:family_pickup_authorizations,id']);
        abort_unless(DB::table('family_pickup_authorizations')->where('id', $data['authorization_id'])->where('child_id', $row->child_id)->where('status', 'active')->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))->exists(), 403, 'Current pickup authorization is required.');
        $id = DB::table('family_child_release_records')->insertGetId(['reference' => 'REL-'.strtoupper(Str::random(8)), 'checkin_id' => $checkin, 'authorization_id' => $data['authorization_id'], 'status' => 'verification_pending', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => ['id' => $id, 'status' => 'verification_pending']], 201);
    }

    public function releaseChild(Request $request, int $release)
    {
        $this->allow($request, 'family.pickup.release');
        DB::transaction(function () use ($request, $release) {
            $row = DB::table('family_child_release_records')->where('id', $release)->lockForUpdate()->firstOrFail();
            abort_unless($row->status === 'verification_pending', 409, 'This release request is no longer open.');
            $valid = DB::table('family_pickup_authorizations')->where('id', $row->authorization_id)->where('status', 'active')->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))->exists();
            abort_unless($valid, 403, 'Pickup authorization has expired or been revoked.');
            DB::table('family_child_release_records')->where('id', $row->id)->update(['status' => 'released', 'verified_by' => $request->user()->id, 'verification_method' => 'authorized_staff', 'released_at' => now(), 'updated_at' => now()]);
            DB::table('family_child_checkins')->where('id', $row->checkin_id)->update(['status' => 'checked_out', 'checked_out_at' => now(), 'updated_at' => now()]);
        });
        return response()->json(['message' => 'Child release recorded after current authorization verification.']);
    }

    public function consent(Request $request, int $child)
    {
        $this->allow($request, 'family.consents.manage');
        $data = $request->validate(['guardian_relationship_id' => 'required|exists:family_guardian_relationships,id', 'program_id' => 'nullable|exists:family_ministry_programs,id', 'purpose' => 'required|string|max:80', 'status' => 'required|in:granted,withdrawn', 'expires_at' => 'nullable|date']);
        abort_unless(DB::table('family_guardian_relationships')->where('id', $data['guardian_relationship_id'])->where('child_id', $child)->where('verification_status', 'verified')->where('consent_authority', true)->exists(), 403, 'Verified guardian consent authority is required.');
        $id = DB::table('family_consent_records')->insertGetId([...$data, 'reference' => 'CONS-'.strtoupper(Str::random(8)), 'child_id' => $child, 'granted_at' => $data['status'] === 'granted' ? now() : null, 'withdrawn_at' => $data['status'] === 'withdrawn' ? now() : null, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('family_consent_records')->find($id)], 201);
    }

    public function youthGroups(Request $request)
    {
        $this->allow($request, 'family.youth.manage');
        return response()->json(['data' => DB::table('family_youth_groups')->latest()->paginate($this->perPage($request))]);
    }

    public function storeYouthGroup(Request $request)
    {
        $this->allow($request, 'family.youth.manage');
        $data = $request->validate(['program_id' => 'nullable|exists:family_ministry_programs,id', 'name' => 'required|string|max:180', 'leader_id' => 'nullable|exists:users,id', 'schedule' => 'nullable|string|max:180', 'venue' => 'nullable|string|max:180', 'capacity' => 'nullable|integer|min:1']);
        $id = DB::table('family_youth_groups')->insertGetId([...$data, 'reference' => 'YTH-GRP-'.strtoupper(Str::random(8)), 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('family_youth_groups')->find($id)], 201);
    }

    public function familyEvents(Request $request)
    {
        $this->allow($request, 'family.programs.manage');
        return response()->json(['data' => DB::table('family_ministry_events')->where('starts_at', '>=', now()->subDay())->latest('starts_at')->paginate($this->perPage($request))]);
    }

    public function storeFamilyEvent(Request $request)
    {
        $this->allow($request, 'family.programs.manage');
        $data = $request->validate(['title' => 'required|string|max:180', 'event_type' => 'required|string|max:80', 'description' => 'nullable|string|max:4000', 'starts_at' => 'required|date', 'ends_at' => 'nullable|date|after:starts_at', 'venue' => 'nullable|string|max:180', 'capacity' => 'nullable|integer|min:1', 'requires_guardian_consent' => 'nullable|boolean']);
        $id = DB::table('family_ministry_events')->insertGetId([...$data, 'reference' => 'FAM-EVT-'.strtoupper(Str::random(8)), 'coordinator_id' => $request->user()->id, 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('family_ministry_events')->find($id)], 201);
    }

    public function restrictedIncident(Request $request)
    {
        $this->allow($request, 'family.incidents.review');
        $data = $request->validate(['child_id' => 'nullable|exists:family_child_profiles,id', 'event_id' => 'nullable|exists:family_ministry_events,id', 'category' => 'required|string|max:80', 'description' => 'required|string|max:10000']);
        $description = $data['description'];
        unset($data['description']);
        $id = DB::table('family_restricted_incidents')->insertGetId([...$data, 'reference' => 'FAM-INC-'.strtoupper(Str::random(8)), 'description_ciphertext' => Crypt::encryptString($description), 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => ['id' => $id, 'reference' => DB::table('family_restricted_incidents')->where('id', $id)->value('reference'), 'status' => 'submitted']], 201);
    }

    public function familyReports(Request $request)
    {
        $this->allow($request, 'family.reports.view');
        return response()->json(['data' => ['households' => DB::table('families')->whereNull('archived_at')->count(), 'children' => DB::table('family_child_profiles')->whereNotIn('status', ['archived', 'withdrawn'])->count(), 'program_enrollments' => DB::table('family_ministry_enrollments')->whereIn('status', ['approved', 'enrolled'])->count(), 'checkins' => DB::table('family_child_checkins')->whereBetween('checked_in_at', [$request->date('from') ?? now()->subMonths(12), $request->date('to') ?? now()])->count(), 'completed_pickups' => DB::table('family_child_release_records')->where('status', 'released')->count(), 'privacy_note' => 'Reports suppress child identities, care information, incidents and small-group breakdowns.']]);
    }

    public function fellowshipDashboard(Request $request)
    {
        $this->allow($request, 'fellowship.dashboard.view');
        return response()->json(['data' => [
            'kpis' => [
                'total_groups' => DB::table('fellowships')->whereNull('archived_at')->count(),
                'active_small_groups' => DB::table('fellowships')->whereIn('group_type', ['church_small_group', 'bible_study_group'])->where('status', 'active')->count(),
                'active_home_cells' => DB::table('fellowships')->where('group_type', 'home_cell_group')->where('status', 'active')->count(),
                'registered_participants' => DB::table('member_fellowship_memberships')->where('status', 'active')->count(),
                'new_join_requests' => DB::table('fellowship_join_requests')->whereIn('status', ['submitted', 'under_review'])->count(),
                'upcoming_meetings' => DB::table('fellowship_meetings')->where('meeting_date', '>=', today())->whereIn('status', ['scheduled', 'confirmed'])->count(),
                'group_leaders' => DB::table('fellowship_leadership_terms')->where('status', 'active')->count(),
                'formation_requests' => DB::table('fellowship_formation_proposals')->whereIn('status', ['submitted', 'under_review'])->count(),
            ],
            'privacy' => 'Fellowship aggregates exclude private addresses, pastoral referrals, confidential notes and person-level spiritual rankings.',
        ]]);
    }

    public function groups(Request $request)
    {
        $this->allow($request, 'fellowship.groups.manage');
        $q = DB::table('fellowships')->whereNull('archived_at')->select('id', 'fellowship_no', 'name', 'group_type', 'visibility', 'language', 'capacity', 'meeting_day', 'meeting_location', 'status', 'created_at');
        if ($request->filled('group_type')) $q->where('group_type', $request->string('group_type'));
        if ($request->filled('status')) $q->where('status', $request->string('status'));
        return response()->json(['data' => $q->latest()->paginate($this->perPage($request))]);
    }

    public function storeGroup(Request $request)
    {
        $this->allow($request, 'fellowship.groups.manage');
        $data = $request->validate(['name' => 'required|string|max:180', 'description' => 'nullable|string|max:4000', 'group_type' => 'required|string|max:60', 'visibility' => 'required|in:private,members,public', 'language' => 'nullable|string|max:20', 'capacity' => 'nullable|integer|min:1', 'meeting_day' => 'nullable|string|max:30', 'meeting_location' => 'nullable|string|max:180', 'online_meeting_reference' => 'nullable|string|max:255', 'category_id' => 'nullable|exists:fellowship_categories,id']);
        $id = DB::table('fellowships')->insertGetId([...$data, 'fellowship_no' => 'YBC-FEL-'.strtoupper(Str::random(8)), 'status' => 'pending_approval', 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->auditFellowship($request, 'group.created', $id);
        return response()->json(['data' => DB::table('fellowships')->find($id)], 201);
    }

    public function publicGroups()
    {
        return response()->json(['data' => DB::table('fellowships')->where('status', 'active')->where('visibility', 'public')->select('id', 'name', 'group_type', 'description', 'meeting_day', 'meeting_location', 'language', 'capacity')->latest()->paginate(30)]);
    }

    public function joinRequest(Request $request, int $fellowship)
    {
        $memberId = $request->user()->member_id ?: DB::table('user_member_links')->where('user_id', $request->user()->id)->value('member_id');
        $data = $request->validate(['preferred_language' => 'nullable|string|max:20', 'availability' => 'nullable|string|max:180', 'message' => 'nullable|string|max:1000', 'contact_permission' => 'nullable|boolean']);
        abort_if(DB::table('fellowship_join_requests')->where('fellowship_id', $fellowship)->where('user_id', $request->user()->id)->whereIn('status', ['submitted', 'under_review', 'approved', 'waitlisted'])->exists(), 422, 'You already have an active request for this group.');
        $id = DB::table('fellowship_join_requests')->insertGetId([...$data, 'reference' => 'JOIN-'.strtoupper(Str::random(8)), 'fellowship_id' => $fellowship, 'member_id' => $memberId, 'user_id' => $request->user()->id, 'status' => 'submitted', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('fellowship_join_requests')->find($id)], 201);
    }

    public function joinRequests(Request $request)
    {
        $this->allow($request, 'fellowship.join_requests.review');
        return response()->json(['data' => DB::table('fellowship_join_requests')->select('id', 'reference', 'fellowship_id', 'member_id', 'user_id', 'preferred_language', 'status', 'created_at')->latest()->paginate($this->perPage($request))]);
    }

    public function reviewJoinRequest(Request $request, int $joinRequest)
    {
        $this->allow($request, 'fellowship.join_requests.review');
        $data = $request->validate(['decision' => 'required|in:approved,waitlisted,alternative_group_proposed,declined']);
        DB::transaction(function () use ($request, $joinRequest, $data) {
            $row = DB::table('fellowship_join_requests')->where('id', $joinRequest)->lockForUpdate()->firstOrFail();
            abort_unless($row->status === 'submitted' || $row->status === 'under_review', 422, 'This join request is no longer reviewable.');
            $group = DB::table('fellowships')->where('id', $row->fellowship_id)->lockForUpdate()->firstOrFail();
            $status = $data['decision'];
            if ($status === 'approved' && $group->capacity && DB::table('member_fellowship_memberships')->where('fellowship_id', $group->id)->where('status', 'active')->count() >= $group->capacity) $status = 'waitlisted';
            DB::table('fellowship_join_requests')->where('id', $row->id)->update(['status' => $status, 'reviewer_id' => $request->user()->id, 'updated_at' => now()]);
            if ($status === 'approved' && $row->member_id) {
                $year = DB::table('fellowship_years')->where('status', 'open')->orWhere('status', 'active')->latest('starts_on')->first();
                abort_unless($year, 422, 'An open fellowship year is required before membership approval.');
                abort_if(DB::table('member_fellowship_memberships')->where('fellowship_id', $row->fellowship_id)->where('member_id', $row->member_id)->where('status', 'active')->exists(), 422, 'Participant already has an active membership.');
                DB::table('member_fellowship_memberships')->insert(['member_id' => $row->member_id, 'fellowship_id' => $row->fellowship_id, 'year' => now()->year, 'role' => 'member', 'starts_on' => today(), 'status' => 'active', 'assigned_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            }
        });
        return response()->json(['message' => 'Fellowship join request reviewed.']);
    }

    public function meetings(Request $request)
    {
        $this->allow($request, 'fellowship.meetings.manage');
        return response()->json(['data' => DB::table('fellowship_meetings')->latest('meeting_date')->paginate($this->perPage($request))]);
    }

    public function storeMeeting(Request $request)
    {
        $this->allow($request, 'fellowship.meetings.manage');
        $data = $request->validate(['fellowship_id' => 'required|exists:fellowships,id', 'title' => 'required|string|max:180', 'meeting_date' => 'required|date', 'starts_at' => 'nullable|date_format:H:i', 'ends_at' => 'nullable|date_format:H:i', 'location' => 'nullable|string|max:180', 'meeting_leader_id' => 'nullable|exists:members,id', 'status' => 'nullable|in:draft,scheduled,confirmed,cancelled,completed']);
        $id = DB::table('fellowship_meetings')->insertGetId([...$data, 'status' => $data['status'] ?? 'scheduled', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('fellowship_meetings')->find($id)], 201);
    }

    public function rsvp(Request $request, int $meeting)
    {
        $data = $request->validate(['status' => 'required|in:going,maybe,not_attending,cancelled']);
        DB::table('fellowship_meeting_rsvps')->updateOrInsert(['meeting_id' => $meeting, 'user_id' => $request->user()->id], ['member_id' => $request->user()->member_id, 'status' => $data['status'], 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['message' => 'Fellowship RSVP updated.']);
    }

    public function attendance(Request $request, int $meeting)
    {
        $this->allow($request, 'fellowship.attendance.record');
        $data = $request->validate(['member_id' => 'required|exists:members,id', 'status' => 'required|in:present,late,absent,excused,not_recorded']);
        DB::table('fellowship_attendance')->updateOrInsert(['meeting_id' => $meeting, 'member_id' => $data['member_id']], ['reference' => 'ATT-'.strtoupper(Str::random(8)), 'recorded_by' => $request->user()->id, 'status' => $data['status'], 'checked_in_at' => in_array($data['status'], ['present', 'late'], true) ? now() : null, 'updated_at' => now(), 'created_at' => now()]);
        return response()->json(['message' => 'Fellowship attendance recorded.']);
    }

    public function studyGuides(Request $request)
    {
        $this->allow($request, 'fellowship.guides.manage');
        return response()->json(['data' => DB::table('fellowship_study_guides')->latest()->paginate($this->perPage($request))]);
    }

    public function storeStudyGuide(Request $request)
    {
        $this->allow($request, 'fellowship.guides.manage');
        $data = $request->validate(['title' => 'required|string|max:180', 'description' => 'nullable|string|max:3000', 'scripture_references' => 'nullable|array', 'participant_content' => 'nullable|string|max:10000', 'leader_guidance' => 'nullable|string|max:10000', 'language' => 'nullable|string|max:20']);
        $id = DB::table('fellowship_study_guides')->insertGetId([...$data, 'reference' => 'GUIDE-'.strtoupper(Str::random(8)), 'scripture_references' => isset($data['scripture_references']) ? json_encode($data['scripture_references']) : null, 'author_id' => $request->user()->id, 'publication_status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('fellowship_study_guides')->find($id)], 201);
    }

    public function announcements(Request $request)
    {
        $this->allow($request, 'fellowship.groups.manage');
        return response()->json(['data' => DB::table('fellowship_announcements')->latest()->paginate($this->perPage($request))]);
    }

    public function storeAnnouncement(Request $request)
    {
        $this->allow($request, 'fellowship.groups.manage');
        $data = $request->validate(['fellowship_id' => 'required|exists:fellowships,id', 'title' => 'required|string|max:180', 'body' => 'required|string|max:5000', 'expires_at' => 'nullable|date']);
        $id = DB::table('fellowship_announcements')->insertGetId([...$data, 'reference' => 'ANN-'.strtoupper(Str::random(8)), 'author_id' => $request->user()->id, 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('fellowship_announcements')->find($id)], 201);
    }

    public function formation(Request $request)
    {
        $this->allow($request, 'fellowship.formation.review');
        return response()->json(['data' => DB::table('fellowship_formation_proposals')->latest()->paginate($this->perPage($request))]);
    }

    public function storeFormation(Request $request)
    {
        $this->allow($request, 'fellowship.formation.review');
        $data = $request->validate(['proposed_name' => 'required|string|max:180', 'group_type' => 'required|string|max:60', 'proposed_leader_id' => 'nullable|exists:users,id', 'language' => 'nullable|string|max:20', 'schedule' => 'nullable|string|max:180', 'venue' => 'nullable|string|max:180', 'formation_plan' => 'nullable|string|max:5000']);
        $id = DB::table('fellowship_formation_proposals')->insertGetId([...$data, 'reference' => 'FORM-'.strtoupper(Str::random(8)), 'status' => 'submitted', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('fellowship_formation_proposals')->find($id)], 201);
    }

    public function reports(Request $request)
    {
        $this->allow($request, 'fellowship.reports.view');
        return response()->json(['data' => ['active_groups' => DB::table('fellowships')->where('status', 'active')->count(), 'active_memberships' => DB::table('member_fellowship_memberships')->where('status', 'active')->count(), 'unique_participants' => DB::table('member_fellowship_memberships')->where('status', 'active')->distinct('member_id')->count('member_id'), 'meetings_scheduled' => DB::table('fellowship_meetings')->where('meeting_date', '>=', $request->date('from') ?? now()->subMonths(12))->where('meeting_date', '<=', $request->date('to') ?? now())->count(), 'attendance_records' => DB::table('fellowship_attendance')->whereIn('status', ['present', 'late'])->count(), 'join_requests' => DB::table('fellowship_join_requests')->count(), 'privacy_note' => 'Reports do not rank groups or members by spiritual worth or commitment.']]);
    }

    private function memberId(Request $request): ?int { return $request->user()->member_id ?: DB::table('user_member_links')->where('user_id', $request->user()->id)->value('member_id'); }
    private function allow(Request $request, string $permission): void { abort_unless($request->user()?->hasPermission($permission), 403, 'You do not have permission for this ministry operation.'); }
    private function perPage(Request $request): int { return min(max($request->integer('per_page', 30), 1), 100); }
    private function auditFamily(Request $request, string $action, string $scope, int $recordId): void { DB::table('family_ministry_audits')->insert(['actor_id' => $request->user()->id, 'action' => $action, 'scope' => $scope, 'record_id' => $recordId, 'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now()]); }
    private function auditFellowship(Request $request, string $action, int $fellowshipId): void { DB::table('fellowship_audits')->insert(['actor_id' => $request->user()->id, 'fellowship_id' => $fellowshipId, 'action' => $action, 'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now()]); }
}
