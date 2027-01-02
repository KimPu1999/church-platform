<?php

namespace App\Http\Controllers;

use App\Models\PrayerRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PrayerMinistryOperationsController extends Controller
{
    public function dashboard(Request $request)
    {
        $this->permission($request, 'prayer.dashboard.view');
        $week = now()->subDays(7);
        $requests = DB::table('prayer_requests')->whereNull('archived_at');
        return response()->json(['data' => [
            'kpis' => [
                'open_requests' => (clone $requests)->whereNotIn('status', ['completed', 'resolved', 'withdrawn', 'archived'])->count(),
                'new_this_week' => (clone $requests)->where('created_at', '>=', $week)->count(),
                'awaiting_review' => (clone $requests)->whereIn('status', ['submitted', 'under_review'])->count(),
                'assigned' => (clone $requests)->whereIn('status', ['assigned', 'active', 'in_prayer'])->count(),
                'active_groups' => DB::table('prayer_ministry_groups')->where('status', 'active')->count(),
                'active_leaders' => DB::table('prayer_ministry_leaders')->where('status', 'active')->where('approved', true)->count(),
                'upcoming_meetings' => DB::table('prayer_meetings')->where('starts_at', '>=', now())->where('status', 'scheduled')->count(),
                'open_chain_shifts' => DB::table('prayer_ministry_chain_shifts')->where('status', 'open')->where('starts_at', '>=', now())->count(),
                'followups_due' => DB::table('prayer_ministry_followups')->whereIn('status', ['pending', 'scheduled', 'in_progress'])->where('scheduled_at', '<=', now()->addDays(7))->count(),
                'completed' => (clone $requests)->whereIn('status', ['completed', 'resolved'])->count(),
                'testimonies_awaiting_approval' => DB::table('prayer_testimonies')->whereIn('status', ['submitted', 'under_review'])->count(),
            ],
            'queues' => [
                'review' => (clone $requests)->select('id', 'request_number', 'title', 'status', 'is_anonymous', 'created_at')->whereIn('status', ['submitted', 'under_review'])->latest()->limit(10)->get(),
                'followups' => DB::table('prayer_ministry_followups')->select('id', 'prayer_request_id', 'follow_up_type', 'scheduled_at', 'status')->whereIn('status', ['pending', 'scheduled', 'in_progress'])->orderBy('scheduled_at')->limit(10)->get(),
                'meetings' => DB::table('prayer_meetings')->select('id', 'title', 'starts_at', 'location', 'status')->where('starts_at', '>=', now())->orderBy('starts_at')->limit(8)->get(),
            ],
            'privacy' => 'Dashboard counts and queues exclude request text, requester contact details, restricted notes, and confidential categories.',
        ]]);
    }

    public function publicStore(Request $request)
    {
        $data = $request->validate([
            'preferred_name' => 'nullable|string|max:180', 'title' => 'nullable|string|max:180',
            'request' => 'required|string|max:10000', 'preferred_language' => 'nullable|in:en,my,bilingual',
            'category_id' => 'nullable|exists:prayer_request_categories,id', 'is_anonymous' => 'nullable|boolean',
            'sharing_scope' => 'required|in:requester_only,pastor_only,assigned_team',
            'follow_up_consent' => 'nullable|boolean', 'contact_method' => 'nullable|string|max:180',
        ]);
        $token = Str::random(48);
        $id = DB::transaction(function () use ($request, $data, $token) {
            $id = DB::table('prayer_requests')->insertGetId([
                'request_number' => 'PR-'.strtoupper(Str::random(8)), 'name' => $data['preferred_name'] ?? 'Anonymous',
                'title' => $data['title'] ?? null, 'request' => '', 'request_ciphertext' => Crypt::encryptString($data['request']),
                'preferred_language' => $data['preferred_language'] ?? 'en', 'category_id' => $data['category_id'] ?? null,
                'is_anonymous' => (bool) ($data['is_anonymous'] ?? true), 'sharing_scope' => $data['sharing_scope'],
                'privacy_preference' => $data['sharing_scope'], 'keep_private' => true,
                'follow_up_consent' => (bool) ($data['follow_up_consent'] ?? false), 'contact_permission' => false,
                'tracking_token_hash' => hash('sha256', $token), 'status' => 'submitted', 'ip_address' => $request->ip(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ([['purpose' => 'process_request', 'allowed_audience' => 'requester_only'], ['purpose' => 'share_with_ministry', 'allowed_audience' => $data['sharing_scope']]] as $consent) {
                DB::table('prayer_request_consents')->insert([...$consent, 'prayer_request_id' => $id, 'status' => 'granted', 'source' => 'public_web', 'granted_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            }
            $this->audit($id, null, 'request_submitted', 'public', $request);
            return $id;
        });
        return response()->json(['message' => 'Your prayer request was received privately.', 'reference' => DB::table('prayer_requests')->where('id', $id)->value('request_number'), 'tracking_token' => $token], 201);
    }

    public function requests(Request $request)
    {
        $this->permission($request, 'prayer.requests.review');
        $query = DB::table('prayer_requests')->whereNull('archived_at')->select('id', 'request_number', 'title', 'status', 'is_anonymous', 'sharing_scope', 'category_id', 'created_at', 'reviewed_at');
        foreach (['status', 'category_id', 'sharing_scope'] as $field) if ($request->filled($field)) $query->where($field, $request->input($field));
        return response()->json(['data' => $query->latest()->paginate(min(max($request->integer('per_page', 30), 1), 100))]);
    }

    public function showRequest(Request $request, int $prayerRequest)
    {
        $row = DB::table('prayer_requests')->where('id', $prayerRequest)->firstOrFail();
        $this->canAccess($request, $row);
        $payload = ['id' => $row->id, 'request_number' => $row->request_number, 'title' => $row->title, 'status' => $row->status, 'is_anonymous' => (bool) $row->is_anonymous, 'sharing_scope' => $row->sharing_scope, 'created_at' => $row->created_at];
        if ($request->user()->hasPermission('prayer.requests.confidential.view') || (int) $row->submitted_by === (int) $request->user()->id) $payload['request'] = $row->request_ciphertext ? Crypt::decryptString($row->request_ciphertext) : $row->request;
        return response()->json(['data' => $payload, 'assignments' => DB::table('prayer_request_assignments')->where('prayer_request_id', $row->id)->get(), 'consents' => DB::table('prayer_request_consents')->where('prayer_request_id', $row->id)->get(), 'reviews' => DB::table('prayer_request_reviews')->where('prayer_request_id', $row->id)->latest()->get(), 'history' => DB::table('prayer_request_status_histories')->where('prayer_request_id', $row->id)->latest()->get()]);
    }

    public function review(Request $request, int $prayerRequest)
    {
        $this->permission($request, 'prayer.requests.review');
        $row = DB::table('prayer_requests')->where('id', $prayerRequest)->firstOrFail();
        $data = $request->validate(['decision' => 'required|in:approve,clarification,restrict,refer,reject,archive', 'restricted_comments' => 'nullable|string|max:3000']);
        $status = ['approve' => 'approved', 'clarification' => 'under_review', 'restrict' => 'approved', 'refer' => 'approved', 'reject' => 'withdrawn', 'archive' => 'archived'][$data['decision']];
        DB::transaction(function () use ($request, $row, $data, $status) {
            DB::table('prayer_request_reviews')->insert(['prayer_request_id' => $row->id, 'reviewer_id' => $request->user()->id, 'decision' => $data['decision'], 'restricted_comments' => $data['restricted_comments'] ?? null, 'reviewed_version' => json_encode(['status' => $row->status, 'sharing_scope' => $row->sharing_scope]), 'created_at' => now(), 'updated_at' => now()]);
            DB::table('prayer_requests')->where('id', $row->id)->update(['status' => $status, 'reviewed_at' => now(), 'updated_at' => now()]);
            DB::table('prayer_request_status_histories')->insert(['prayer_request_id' => $row->id, 'changed_by' => $request->user()->id, 'previous_status' => $row->status, 'new_status' => $status, 'reason_code' => $data['decision'], 'created_at' => now(), 'updated_at' => now()]);
            $this->audit($row->id, $request->user()->id, 'request_reviewed', 'restricted', $request, ['decision' => $data['decision']]);
        });
        return response()->json(['message' => 'Prayer request review recorded.', 'status' => $status]);
    }

    public function consent(Request $request, int $prayerRequest)
    {
        $this->permission($request, 'prayer.consents.manage');
        $row = DB::table('prayer_requests')->where('id', $prayerRequest)->firstOrFail();
        $data = $request->validate(['purpose' => 'required|string|max:80', 'allowed_audience' => 'required|in:requester_only,pastor_only,assigned_team,approved_members,public', 'status' => 'required|in:granted,withdrawn']);
        DB::table('prayer_request_consents')->insert([...$data, 'prayer_request_id' => $row->id, 'recorded_by' => $request->user()->id, 'granted_at' => $data['status'] === 'granted' ? now() : null, 'withdrawn_at' => $data['status'] === 'withdrawn' ? now() : null, 'created_at' => now(), 'updated_at' => now()]);
        if ($data['status'] === 'withdrawn' && $data['purpose'] === 'public_wall') DB::table('prayer_wall_posts')->where('prayer_request_id', $row->id)->update(['moderation_status' => 'withdrawn', 'withdrawn_at' => now(), 'updated_at' => now()]);
        $this->audit($row->id, $request->user()->id, 'consent_'.$data['status'], $data['allowed_audience'], $request, ['purpose' => $data['purpose']]);
        return response()->json(['message' => 'Prayer consent updated.']);
    }

    public function assign(Request $request, int $prayerRequest)
    {
        $this->permission($request, 'prayer.requests.assign');
        $row = DB::table('prayer_requests')->where('id', $prayerRequest)->firstOrFail();
        $data = $request->validate(['user_id' => 'nullable|exists:users,id', 'team_id' => 'nullable|exists:prayer_teams,id', 'group_id' => 'nullable|exists:prayer_ministry_groups,id', 'access_scope' => 'required|in:pastor_only,assigned_team,assigned_user', 'due_date' => 'nullable|date']);
        abort_if($data['access_scope'] !== 'pastor_only' && !DB::table('prayer_request_consents')->where('prayer_request_id', $row->id)->where('purpose', 'share_with_ministry')->where('status', 'granted')->exists(), 422, 'Explicit sharing consent is required before assignment.');
        DB::transaction(function () use ($request, $row, $data) {
            DB::table('prayer_request_assignments')->where('prayer_request_id', $row->id)->where('status', 'active')->update(['status' => 'reassigned', 'updated_at' => now()]);
            DB::table('prayer_request_assignments')->insert(['prayer_request_id' => $row->id, 'team_id' => $data['team_id'] ?? ($data['group_id'] ? DB::table('prayer_ministry_groups')->where('id', $data['group_id'])->value('prayer_team_id') : null), 'user_id' => $data['user_id'] ?? null, 'assigned_by' => $request->user()->id, 'assigned_at' => now(), 'due_date' => $data['due_date'] ?? null, 'access_scope' => $data['access_scope'], 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('prayer_request_access_grants')->insert(['prayer_request_id' => $row->id, 'user_id' => $data['user_id'] ?? null, 'group_id' => $data['group_id'] ?? null, 'access_scope' => $data['access_scope'], 'granted_by' => $request->user()->id, 'granted_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            DB::table('prayer_requests')->where('id', $row->id)->update(['status' => 'assigned', 'assigned_coordinator_id' => $request->user()->id, 'updated_at' => now()]);
            $this->audit($row->id, $request->user()->id, 'request_assigned', $data['access_scope'], $request);
        });
        return response()->json(['message' => 'Prayer request assigned within its approved sharing scope.']);
    }

    public function groups(Request $request)
    {
        $this->permission($request, 'prayer.groups.manage');
        return response()->json(['data' => DB::table('prayer_ministry_groups')->leftJoin('prayer_teams', 'prayer_teams.id', '=', 'prayer_ministry_groups.prayer_team_id')->select('prayer_ministry_groups.*', 'prayer_teams.name')->latest('prayer_ministry_groups.created_at')->paginate(30)]);
    }

    public function storeGroup(Request $request)
    {
        $this->permission($request, 'prayer.groups.manage');
        $data = $request->validate(['name' => 'required|string|max:180', 'description' => 'nullable|string|max:3000', 'group_type' => 'required|in:intercession,small_group,mission,online,training', 'language' => 'nullable|string|max:20', 'capacity' => 'nullable|integer|min:1', 'visibility' => 'required|in:private,members,public', 'schedule' => 'nullable|string|max:180', 'venue' => 'nullable|string|max:180', 'leader_id' => 'nullable|exists:users,id']);
        $id = DB::transaction(function () use ($request, $data) {
            $team = DB::table('prayer_teams')->insertGetId(['name' => $data['name'], 'description' => $data['description'] ?? null, 'leader_id' => $data['leader_id'] ?? null, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
            $group = DB::table('prayer_ministry_groups')->insertGetId(['prayer_team_id' => $team, 'group_type' => $data['group_type'], 'reference' => 'PRG-'.strtoupper(Str::random(8)), 'visibility' => $data['visibility'], 'language' => $data['language'] ?? 'en', 'capacity' => $data['capacity'] ?? null, 'schedule' => $data['schedule'] ?? null, 'venue' => $data['venue'] ?? null, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
            return $group;
        });
        return response()->json(['data' => DB::table('prayer_ministry_groups')->find($id)], 201);
    }

    public function leaders(Request $request)
    {
        $this->permission($request, 'prayer.groups.manage');
        return response()->json(['data' => DB::table('prayer_ministry_leaders')->latest()->paginate(30)]);
    }

    public function storeLeader(Request $request)
    {
        $this->permission($request, 'prayer.groups.manage');
        $data = $request->validate(['user_id' => 'required|exists:users,id', 'display_name' => 'nullable|string|max:180', 'languages' => 'nullable|string|max:120', 'training_current' => 'nullable|boolean', 'approved' => 'nullable|boolean']);
        $id = DB::table('prayer_ministry_leaders')->insertGetId([...$data, 'status' => ($data['approved'] ?? false) && ($data['training_current'] ?? false) ? 'active' : 'pending', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('prayer_ministry_leaders')->find($id)], 201);
    }

    public function chains(Request $request)
    {
        $this->permission($request, 'prayer.chains.manage');
        return response()->json(['data' => DB::table('prayer_ministry_chains')->latest()->paginate(30)]);
    }

    public function storeChain(Request $request)
    {
        $this->permission($request, 'prayer.chains.manage');
        $data = $request->validate(['title' => 'required|string|max:180', 'description' => 'nullable|string|max:3000', 'chain_type' => 'required|in:daily,weekly,monthly,special_event,mission,time_based', 'starts_at' => 'required|date', 'ends_at' => 'nullable|date|after:starts_at', 'timezone' => 'nullable|string|max:60', 'slot_minutes' => 'required|integer|min:15|max:1440', 'group_id' => 'nullable|exists:prayer_ministry_groups,id']);
        $id = DB::table('prayer_ministry_chains')->insertGetId([...$data, 'reference' => 'PRC-'.strtoupper(Str::random(8)), 'coordinator_id' => $request->user()->id, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('prayer_ministry_chains')->find($id)], 201);
    }

    public function generateShifts(Request $request, int $chain)
    {
        $this->permission($request, 'prayer.chains.manage');
        $row = DB::table('prayer_ministry_chains')->where('id', $chain)->firstOrFail();
        $start = now()->parse($row->starts_at, $row->timezone);
        $end = $row->ends_at ? now()->parse($row->ends_at, $row->timezone) : (clone $start)->addDay();
        $created = 0;
        while ($start < $end) { $slotEnd = (clone $start)->addMinutes($row->slot_minutes); if ($slotEnd > $end) $slotEnd = $end; $created += DB::table('prayer_ministry_chain_shifts')->insertOrIgnore(['chain_id' => $chain, 'reference' => 'PRS-'.strtoupper(Str::random(8)), 'starts_at' => $start, 'ends_at' => $slotEnd, 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]); $start = $slotEnd; }
        return response()->json(['message' => 'Prayer chain shifts generated.', 'created' => $created]);
    }

    public function claimShift(Request $request, int $shift)
    {
        $this->permission($request, 'prayer.requests.create');
        DB::transaction(function () use ($request, $shift) {
            $row = DB::table('prayer_ministry_chain_shifts')->where('id', $shift)->lockForUpdate()->firstOrFail();
            abort_unless($row->status === 'open', 409, 'This prayer shift is no longer available.');
            abort_if(DB::table('prayer_ministry_chain_shifts')->where('participant_id', $request->user()->id)->whereIn('status', ['confirmed', 'active'])->where('starts_at', '<', $row->ends_at)->where('ends_at', '>', $row->starts_at)->exists(), 409, 'You already have an overlapping confirmed prayer shift.');
            DB::table('prayer_ministry_chain_shifts')->where('id', $shift)->update(['participant_id' => $request->user()->id, 'status' => 'confirmed', 'confirmed_at' => now(), 'updated_at' => now()]);
        });
        return response()->json(['message' => 'Prayer shift confirmed.']);
    }

    public function meetings(Request $request)
    {
        $this->permission($request, 'prayer.meetings.manage');
        return response()->json(['data' => DB::table('prayer_meetings')->where('starts_at', '>=', now()->subDay())->latest('starts_at')->paginate(30)]);
    }

    public function storeMeeting(Request $request)
    {
        $this->permission($request, 'prayer.meetings.manage');
        $data = $request->validate(['title' => 'required|string|max:180', 'description' => 'nullable|string|max:3000', 'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at', 'location' => 'nullable|string|max:180', 'visibility' => 'required|in:private,church_members,public', 'capacity' => 'nullable|integer|min:1']);
        $id = DB::table('prayer_meetings')->insertGetId([...$data, 'leader_id' => $request->user()->id, 'status' => 'scheduled', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('prayer_meetings')->find($id)], 201);
    }

    public function registerMeeting(Request $request, int $meeting)
    {
        $meetingRow = DB::table('prayer_meetings')->where('id', $meeting)->firstOrFail();
        abort_if(isset($meetingRow->capacity) && $meetingRow->capacity && DB::table('prayer_ministry_meeting_registrations')->where('meeting_id', $meeting)->where('status', 'registered')->count() >= $meetingRow->capacity, 409, 'This prayer meeting is at capacity.');
        DB::table('prayer_ministry_meeting_registrations')->updateOrInsert(['meeting_id' => $meeting, 'user_id' => $request->user()->id], ['status' => 'registered', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['message' => 'Prayer meeting registration confirmed.']);
    }

    public function attendance(Request $request, int $meeting)
    {
        $this->permission($request, 'prayer.attendance.record');
        $data = $request->validate(['user_id' => 'required|exists:users,id', 'action' => 'required|in:check_in,check_out']);
        $exists = DB::table('prayer_ministry_attendance')->where('meeting_id', $meeting)->where('user_id', $data['user_id'])->exists();
        if ($data['action'] === 'check_in') abort_if($exists, 409, 'Attendance has already been recorded for this participant.');
        if ($data['action'] === 'check_in') DB::table('prayer_ministry_attendance')->insert(['meeting_id' => $meeting, 'user_id' => $data['user_id'], 'checked_in_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        else DB::table('prayer_ministry_attendance')->where('meeting_id', $meeting)->where('user_id', $data['user_id'])->update(['checked_out_at' => now(), 'updated_at' => now()]);
        return response()->json(['message' => 'Prayer attendance updated.']);
    }

    public function followup(Request $request, int $prayerRequest)
    {
        $this->permission($request, 'prayer.followups.manage');
        $row = DB::table('prayer_requests')->where('id', $prayerRequest)->firstOrFail();
        abort_unless((bool) $row->follow_up_consent, 422, 'Follow-up consent is required before contact.');
        $data = $request->validate(['follow_up_type' => 'required|string|max:80', 'contact_method' => 'nullable|string|max:80', 'scheduled_at' => 'nullable|date', 'status' => 'nullable|in:pending,scheduled,in_progress,completed,no_response,contact_declined,cancelled', 'outcome' => 'nullable|string|max:3000', 'next_action' => 'nullable|string|max:2000', 'restricted_notes' => 'nullable|string|max:5000']);
        $id = DB::table('prayer_ministry_followups')->insertGetId([...$data, 'prayer_request_id' => $row->id, 'coordinator_id' => $request->user()->id, 'consent_checked' => true, 'status' => $data['status'] ?? 'scheduled', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('prayer_ministry_followups')->find($id)], 201);
    }

    public function wall(Request $request)
    {
        return response()->json(['data' => DB::table('prayer_wall_posts')->where('moderation_status', 'published')->whereNull('withdrawn_at')->whereIn('visibility', ['members', 'public'])->select('id', 'display_name', 'title', 'approved_text', 'visibility', 'published_at')->latest('published_at')->paginate(20)]);
    }

    public function createWallPost(Request $request)
    {
        $this->permission($request, 'prayer.wall.moderate');
        $data = $request->validate(['prayer_request_id' => 'required|exists:prayer_requests,id', 'title' => 'required|string|max:180', 'approved_text' => 'required|string|max:3000', 'visibility' => 'required|in:members,public']);
        $consent = DB::table('prayer_request_consents')->where('prayer_request_id', $data['prayer_request_id'])->where('purpose', 'public_wall')->where('status', 'granted')->latest()->first();
        abort_unless($consent, 422, 'Explicit prayer wall consent is required.');
        $id = DB::table('prayer_wall_posts')->insertGetId([...$data, 'author_id' => $request->user()->id, 'consent_id' => $consent->id, 'moderation_status' => 'published', 'published_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($data['prayer_request_id'], $request->user()->id, 'wall_post_published', $data['visibility'], $request);
        return response()->json(['data' => DB::table('prayer_wall_posts')->find($id)], 201);
    }

    public function testimonies(Request $request)
    {
        $this->permission($request, 'prayer.testimonies.approve');
        return response()->json(['data' => DB::table('prayer_testimonies')->select('id', 'title', 'submitted_by', 'prayer_request_id', 'attribution_preference', 'status', 'created_at')->latest()->paginate(30)]);
    }

    public function resources(Request $request)
    {
        return response()->json(['data' => DB::table('prayer_resources')->where('status', 'published')->select('id', 'title', 'description', 'resource_type', 'url', 'visibility')->latest()->paginate(30)]);
    }

    public function reports(Request $request)
    {
        $this->permission($request, 'prayer.reports.view');
        $from = $request->date('from') ?? now()->subMonths(12)->startOfMonth();
        $to = $request->date('to') ?? now();
        $base = DB::table('prayer_requests')->whereBetween('created_at', [$from, $to]);
        return response()->json(['data' => [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'requests_received' => (clone $base)->count(),
            'by_status' => (clone $base)->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status'),
            'by_category' => (clone $base)->select('category_id', DB::raw('count(*) as total'))->groupBy('category_id')->pluck('total', 'category_id'),
            'meeting_attendance' => DB::table('prayer_ministry_attendance')->whereBetween('created_at', [$from, $to])->count(),
            'shift_coverage' => DB::table('prayer_ministry_chain_shifts')->whereBetween('starts_at', [$from, $to])->whereIn('status', ['confirmed', 'active', 'completed'])->count(),
            'followups_completed' => DB::table('prayer_ministry_followups')->whereBetween('updated_at', [$from, $to])->where('status', 'completed')->count(),
            'privacy_note' => 'Reports are aggregate-only and do not rank people or expose prayer text.',
        ]]);
    }

    private function canAccess(Request $request, object $row): void
    {
        if ($request->user()->hasPermission('prayer.requests.confidential.view')) return;
        $userId = $request->user()->id;
        $allowed = (int) $row->submitted_by === (int) $userId
            || DB::table('prayer_request_assignments')->where('prayer_request_id', $row->id)->where('status', 'active')->where('user_id', $userId)->exists()
            || DB::table('prayer_request_access_grants')->where('prayer_request_id', $row->id)->where('status', 'active')->where('user_id', $userId)->exists();
        abort_unless($allowed, 403, 'You do not have access to this prayer request.');
    }

    private function audit(?int $requestId, ?int $actorId, string $action, ?string $scope, Request $request, array $metadata = []): void
    {
        DB::table('prayer_ministry_audits')->insert(['prayer_request_id' => $requestId, 'actor_id' => $actorId, 'action' => $action, 'scope' => $scope, 'metadata' => $metadata ? json_encode($metadata) : null, 'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now()]);
    }

    private function permission(Request $request, string $permission): void
    {
        abort_unless($request->user()?->hasPermission($permission), 403, 'You do not have permission to manage prayer ministry.');
    }
}
