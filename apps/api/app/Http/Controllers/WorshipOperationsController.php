<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WorshipOperationsController extends Controller
{
    public function overview(Request $request)
    {
        $this->allow($request, 'worship.dashboard.view');
        $services = DB::table('worship_services');
        return response()->json(['data' => [
            'upcoming_services' => (clone $services)->where('service_date', '>=', today())->whereNotIn('status', ['cancelled', 'completed'])->count(),
            'services_this_month' => (clone $services)->whereBetween('service_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->count(),
            'sermons_in_preparation' => DB::table('sermons')->whereIn('status', ['draft', 'in_preparation', 'pending_review'])->count(),
            'published_sermons' => DB::table('sermons')->where('status', 'published')->count(),
            'active_worship_teams' => DB::table('worship_teams')->where('status', 'active')->count(),
            'upcoming_rehearsals' => DB::table('worship_rehearsals')->where('starts_at', '>=', now())->where('status', 'scheduled')->count(),
            'pending_volunteer_confirmations' => DB::table('worship_service_assignments')->where('status', 'pending_confirmation')->count(),
            'pending_service_approvals' => (clone $services)->where('approval_status', 'pending')->count(),
            'next_service' => (clone $services)->where('service_date', '>=', today())->whereNotIn('status', ['cancelled'])->orderBy('service_date')->orderBy('starts_at')->first(),
            'upcoming' => (clone $services)->where('service_date', '>=', today())->orderBy('service_date')->limit(8)->get(['id', 'title', 'service_date', 'starts_at', 'status', 'approval_status']),
        ]]);
    }

    public function services(Request $request)
    {
        $this->allow($request, 'worship.services.manage');
        $q = DB::table('worship_services')->select(['id', 'service_code', 'slug', 'title', 'service_type', 'service_date', 'starts_at', 'ends_at', 'timezone', 'location', 'service_leader_id', 'preacher_id', 'status', 'approval_status', 'visibility', 'created_at']);
        foreach (['status', 'service_type', 'approval_status'] as $filter) if ($request->filled($filter)) $q->where($filter, $request->input($filter));
        if ($request->filled('from')) $q->where('service_date', '>=', $request->date('from'));
        if ($request->filled('to')) $q->where('service_date', '<=', $request->date('to'));
        if ($request->filled('search')) $q->where('title', 'ilike', '%'.$request->string('search')->toString().'%');
        return response()->json(['data' => $q->orderBy('service_date')->orderBy('starts_at')->paginate($this->perPage($request))]);
    }

    public function storeService(Request $request)
    {
        $this->allow($request, 'worship.services.manage');
        $data = $request->validate(['title' => 'required|string|max:180', 'service_type' => 'required|string|max:80', 'service_date' => 'required|date', 'starts_at' => 'nullable|date_format:H:i', 'ends_at' => 'nullable|date_format:H:i|after:starts_at', 'timezone' => 'nullable|string|max:80', 'location' => 'nullable|string|max:180', 'service_leader_id' => 'nullable|exists:users,id', 'preacher_id' => 'nullable|exists:users,id', 'preacher_name' => 'nullable|string|max:180', 'theme' => 'nullable|string|max:220', 'description' => 'nullable|string|max:4000', 'visibility' => 'nullable|in:private,public', 'recurrence_rule' => 'nullable|in:weekly,monthly', 'recurrence_until' => 'nullable|date|after_or_equal:service_date']);
        $this->assertNoConflict($data);
        $slug = Str::slug($data['title'].'-'.$data['service_date'].'-'.Str::random(4));
        $id = DB::table('worship_services')->insertGetId([...$data, 'service_code' => 'YBC-WOR-'.now()->format('Ymd').'-'.Str::upper(Str::random(5)), 'slug' => $slug, 'status' => 'draft', 'approval_status' => 'not_submitted', 'timezone' => $data['timezone'] ?? 'Asia/Yangon', 'visibility' => $data['visibility'] ?? 'private', 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->createOccurrences($id, $data);
        $this->audit($request, 'service_created', 'worship_services', $id);
        return response()->json(['data' => DB::table('worship_services')->where('id', $id)->first()], 201);
    }

    public function updateService(Request $request, int $service)
    {
        $this->allow($request, 'worship.services.manage');
        $row = DB::table('worship_services')->where('id', $service)->firstOrFail();
        $data = $request->validate(['title' => 'sometimes|string|max:180', 'service_type' => 'sometimes|string|max:80', 'service_date' => 'sometimes|date', 'starts_at' => 'nullable|date_format:H:i', 'ends_at' => 'nullable|date_format:H:i|after:starts_at', 'timezone' => 'nullable|string|max:80', 'location' => 'nullable|string|max:180', 'service_leader_id' => 'nullable|exists:users,id', 'preacher_id' => 'nullable|exists:users,id', 'theme' => 'nullable|string|max:220', 'description' => 'nullable|string|max:4000', 'visibility' => 'nullable|in:private,public', 'status' => 'nullable|in:draft,planning,pending_approval,approved,published,completed,cancelled']);
        $candidate = array_merge((array) $row, $data);
        $this->assertNoConflict($candidate, $service);
        DB::table('worship_services')->where('id', $service)->update([...$data, 'updated_at' => now()]);
        $this->audit($request, 'service_updated', 'worship_services', $service, ['fields' => array_keys($data)]);
        return response()->json(['data' => DB::table('worship_services')->where('id', $service)->first()]);
    }

    public function calendar(Request $request)
    {
        $this->allow($request, 'worship.dashboard.view');
        $from = $request->date('from')?->startOfDay() ?? today()->startOfMonth(); $to = $request->date('to')?->endOfDay() ?? today()->endOfMonth();
        return response()->json(['data' => ['services' => DB::table('worship_services')->whereBetween('service_date', [$from->toDateString(), $to->toDateString()])->whereNotIn('status', ['cancelled'])->orderBy('service_date')->get(), 'occurrences' => DB::table('worship_service_occurrences')->whereBetween('service_date', [$from->toDateString(), $to->toDateString()])->orderBy('service_date')->get(), 'rehearsals' => DB::table('worship_rehearsals')->whereBetween('starts_at', [$from, $to])->orderBy('starts_at')->get(), 'sermon_deadlines' => DB::table('sermons')->whereNotNull('scheduled_at')->whereBetween('scheduled_at', [$from, $to])->select(['id', 'title', 'scheduled_at', 'status'])->get()]]);
    }

    public function submitApproval(Request $request, string $resourceType, int $resource)
    {
        $this->allow($request, 'worship.services.manage');
        $data = $request->validate(['approval_type' => 'required|in:service,sermon,setlist,media', 'comments' => 'nullable|string|max:2000']);
        $this->resourceExists($resourceType, $resource);
        $id = DB::table('worship_approval_requests')->insertGetId(['resource_type' => $resourceType, 'resource_id' => $resource, 'approval_type' => $data['approval_type'], 'submitted_by' => $request->user()->id, 'status' => 'pending', 'comments' => $data['comments'] ?? null, 'submitted_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        if ($resourceType === 'service') DB::table('worship_services')->where('id', $resource)->update(['approval_status' => 'pending', 'status' => 'pending_approval', 'updated_at' => now()]);
        return response()->json(['data' => DB::table('worship_approval_requests')->where('id', $id)->first()], 201);
    }

    public function reviewApproval(Request $request, int $approval)
    {
        $this->allow($request, 'worship.services.approve');
        $data = $request->validate(['decision' => 'required|in:approved,rejected,changes_requested', 'comments' => 'nullable|string|max:2000']);
        $row = DB::table('worship_approval_requests')->where('id', $approval)->firstOrFail();
        abort_if($row->submitted_by === $request->user()->id, 403, 'Independent review is required.');
        DB::table('worship_approval_requests')->where('id', $approval)->update(['status' => $data['decision'], 'reviewed_by' => $request->user()->id, 'comments' => $data['comments'] ?? $row->comments, 'reviewed_at' => now(), 'updated_at' => now()]);
        if ($row->resource_type === 'service') DB::table('worship_services')->where('id', $row->resource_id)->update(['approval_status' => $data['decision'] === 'approved' ? 'approved' : $data['decision'], 'status' => $data['decision'] === 'approved' ? 'approved' : 'planning', 'updated_at' => now()]);
        $this->audit($request, 'approval_reviewed', 'worship_approval_requests', $approval, ['decision' => $data['decision']]);
        return response()->json(['message' => 'Worship approval reviewed.']);
    }

    public function sermons(Request $request)
    {
        $this->allow($request, 'worship.sermons.edit');
        $q = DB::table('sermons')->select(['id', 'sermon_code', 'title', 'subtitle', 'speaker', 'preached_on', 'status', 'approval_status', 'visibility', 'is_public', 'series_id', 'scheduled_at', 'created_at']);
        foreach (['status', 'approval_status', 'series_id', 'language'] as $filter) if ($request->filled($filter)) $q->where($filter, $request->input($filter));
        if ($request->filled('search')) $q->where('title', 'ilike', '%'.$request->string('search')->toString().'%');
        return response()->json(['data' => $q->latest('preached_on')->paginate($this->perPage($request))]);
    }

    public function storeSermon(Request $request)
    {
        $this->allow($request, 'worship.sermons.edit');
        $data = $request->validate(['title' => 'required|string|max:220', 'subtitle' => 'nullable|string|max:220', 'speaker' => 'nullable|string|max:180', 'preached_on' => 'nullable|date', 'series_id' => 'nullable|exists:sermon_series,id', 'scripture_reference' => 'nullable|string|max:500', 'language' => 'nullable|in:en,my,bilingual', 'summary' => 'nullable|string|max:5000', 'outline' => 'nullable|string|max:10000', 'preparation_notes' => 'nullable|string|max:15000']);
        $notes = $data['preparation_notes'] ?? null; unset($data['preparation_notes']);
        $id = DB::table('sermons')->insertGetId([...$data, 'sermon_code' => 'YBC-SRM-'.now()->format('Ymd').'-'.Str::upper(Str::random(5)), 'slug' => Str::slug($data['title'].'-'.Str::random(4)), 'status' => 'in_preparation', 'approval_status' => 'not_submitted', 'language' => $data['language'] ?? 'en', 'visibility' => 'private', 'is_public' => false, 'preparation_notes_ciphertext' => $notes ? Crypt::encryptString($notes) : null, 'created_by' => $request->user()->id, 'updated_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($request, 'sermon_created', 'sermons', $id);
        return response()->json(['data' => DB::table('sermons')->where('id', $id)->select(['id', 'sermon_code', 'title', 'status', 'approval_status', 'created_at'])->first()], 201);
    }

    public function saveSermonRevision(Request $request, int $sermon)
    {
        $this->allow($request, 'worship.sermons.edit');
        $row = DB::table('sermons')->where('id', $sermon)->firstOrFail();
        $data = $request->validate(['title' => 'nullable|string|max:220', 'outline' => 'nullable|string|max:10000', 'preparation_notes' => 'nullable|string|max:15000', 'application_points' => 'nullable|string|max:5000']);
        $version = ((int) DB::table('worship_sermon_revisions')->where('sermon_id', $sermon)->max('version')) + 1;
        DB::table('worship_sermon_revisions')->insert(['sermon_id' => $sermon, 'version' => $version, 'title' => $data['title'] ?? $row->title, 'outline' => $data['outline'] ?? null, 'preparation_notes_ciphertext' => isset($data['preparation_notes']) ? Crypt::encryptString($data['preparation_notes']) : null, 'application_points' => $data['application_points'] ?? null, 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('sermons')->where('id', $sermon)->update(['title' => $data['title'] ?? $row->title, 'outline' => $data['outline'] ?? $row->outline, 'preparation_notes_ciphertext' => isset($data['preparation_notes']) ? Crypt::encryptString($data['preparation_notes']) : $row->preparation_notes_ciphertext, 'updated_by' => $request->user()->id, 'updated_at' => now()]);
        return response()->json(['data' => ['sermon_id' => $sermon, 'version' => $version]]);
    }

    public function songs(Request $request)
    {
        $this->allow($request, 'worship.songs.manage');
        $q = DB::table('worship_songs')->select(['id', 'reference', 'title', 'alternate_title', 'language', 'composer', 'category', 'preferred_key', 'duration_seconds', 'status', 'created_at']);
        if ($request->filled('search')) $q->where('title', 'ilike', '%'.$request->string('search')->toString().'%');
        if ($request->filled('category')) $q->where('category', $request->input('category'));
        return response()->json(['data' => $q->latest()->paginate($this->perPage($request))]);
    }

    public function storeSong(Request $request)
    {
        $this->allow($request, 'worship.songs.manage');
        $data = $request->validate(['title' => 'required|string|max:220', 'alternate_title' => 'nullable|string|max:220', 'language' => 'nullable|string|max:30', 'composer' => 'nullable|string|max:180', 'publisher' => 'nullable|string|max:180', 'copyright_attribution' => 'nullable|string|max:500', 'original_key' => 'nullable|string|max:20', 'preferred_key' => 'nullable|string|max:20', 'tempo_bpm' => 'nullable|integer|min:1|max:300', 'time_signature' => 'nullable|string|max:20', 'duration_seconds' => 'nullable|integer|min:1|max:3600', 'category' => 'nullable|string|max:80', 'tags' => 'nullable|array', 'status' => 'nullable|in:draft,approved,archived']);
        $id = DB::table('worship_songs')->insertGetId([...$data, 'reference' => 'YBC-SONG-'.Str::upper(Str::random(8)), 'language' => $data['language'] ?? 'en', 'status' => $data['status'] ?? 'draft', 'tags' => isset($data['tags']) ? json_encode($data['tags']) : null, 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('worship_songs')->where('id', $id)->first()], 201);
    }

    public function setlists(Request $request)
    {
        $this->allow($request, 'worship.setlists.manage');
        return response()->json(['data' => DB::table('worship_setlists')->latest()->paginate($this->perPage($request))]);
    }

    public function storeSetlist(Request $request)
    {
        $this->allow($request, 'worship.setlists.manage');
        $data = $request->validate(['service_id' => 'nullable|exists:worship_services,id', 'title' => 'required|string|max:220', 'worship_leader_id' => 'nullable|exists:users,id']);
        $id = DB::table('worship_setlists')->insertGetId([...$data, 'reference' => 'YBC-SET-'.Str::upper(Str::random(8)), 'status' => 'draft', 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('worship_setlists')->where('id', $id)->first()], 201);
    }

    public function addSetlistItem(Request $request, int $setlist)
    {
        $this->allow($request, 'worship.setlists.manage');
        abort_unless(DB::table('worship_setlists')->where('id', $setlist)->exists(), 404, 'Setlist not found.');
        $data = $request->validate(['song_id' => 'nullable|exists:worship_songs,id', 'item_type' => 'nullable|string|max:60', 'label' => 'nullable|string|max:220', 'display_order' => 'nullable|integer|min:0', 'key' => 'nullable|string|max:20', 'planned_duration_seconds' => 'nullable|integer|min:0', 'transition_notes' => 'nullable|string|max:2000', 'instrument_notes' => 'nullable|string|max:2000']);
        $id = DB::table('worship_setlist_items')->insertGetId([...$data, 'setlist_id' => $setlist, 'item_type' => $data['item_type'] ?? 'song', 'display_order' => $data['display_order'] ?? 0, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('worship_setlist_items')->where('id', $id)->first()], 201);
    }

    public function teams(Request $request)
    {
        $this->allow($request, 'worship.teams.manage');
        return response()->json(['data' => DB::table('worship_teams')->where('status', 'active')->latest()->paginate($this->perPage($request))]);
    }

    public function storeTeam(Request $request)
    {
        $this->allow($request, 'worship.teams.manage');
        $data = $request->validate(['name' => 'required|string|max:180', 'team_type' => 'nullable|string|max:80', 'description' => 'nullable|string|max:2000', 'coordinator_id' => 'nullable|exists:users,id']);
        $id = DB::table('worship_teams')->insertGetId([...$data, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('worship_teams')->where('id', $id)->first()], 201);
    }

    public function availability(Request $request)
    {
        $this->allow($request, 'worship.assignments.manage');
        $q = DB::table('worship_volunteer_availability')->where('user_id', $request->user()->id);
        if ($request->user()->hasPermission('worship.teams.manage') && $request->filled('user_id')) $q->where('user_id', $request->integer('user_id'));
        return response()->json(['data' => $q->orderBy('available_on')->paginate($this->perPage($request))]);
    }

    public function storeAvailability(Request $request)
    {
        $this->allow($request, 'worship.assignments.manage');
        $data = $request->validate(['available_on' => 'required|date', 'status' => 'required|in:available,unavailable,preferred', 'notes' => 'nullable|string|max:500']);
        DB::table('worship_volunteer_availability')->updateOrInsert(['user_id' => $request->user()->id, 'available_on' => $data['available_on']], [...$data, 'updated_at' => now(), 'created_at' => now()]);
        return response()->json(['message' => 'Availability saved.']);
    }

    public function assignments(Request $request)
    {
        $this->allow($request, 'worship.assignments.manage');
        $q = DB::table('worship_service_assignments')->join('worship_services', 'worship_services.id', '=', 'worship_service_assignments.service_id')->select('worship_service_assignments.*', 'worship_services.title as service_title', 'worship_services.service_date');
        if (!$request->user()->hasPermission('worship.teams.manage')) $q->where('worship_service_assignments.user_id', $request->user()->id);
        return response()->json(['data' => $q->orderBy('worship_services.service_date')->paginate($this->perPage($request))]);
    }

    public function assign(Request $request, int $service)
    {
        $this->allow($request, 'worship.assignments.manage');
        $data = $request->validate(['user_id' => 'nullable|exists:users,id', 'member_id' => 'nullable|exists:members,id', 'role' => 'required|string|max:100', 'notes' => 'nullable|string|max:1000']);
        abort_unless(!empty($data['user_id']) || !empty($data['member_id']), 422, 'Assign a user or member.');
        if (!empty($data['user_id'])) abort_if(DB::table('worship_service_assignments')->where('user_id', $data['user_id'])->where('service_id', '!=', $service)->whereIn('status', ['proposed', 'pending_confirmation', 'confirmed'])->whereIn('service_id', DB::table('worship_services')->where('service_date', DB::table('worship_services')->where('id', $service)->value('service_date'))->select('id'))->exists(), 422, 'This volunteer already has an assignment on that service date.');
        $id = DB::table('worship_service_assignments')->insertGetId([...$data, 'service_id' => $service, 'status' => 'pending_confirmation', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('worship_service_assignments')->where('id', $id)->first()], 201);
    }

    public function confirmAssignment(Request $request, int $assignment)
    {
        $row = DB::table('worship_service_assignments')->where('id', $assignment)->firstOrFail();
        abort_unless($row->user_id === $request->user()->id || $request->user()->hasPermission('worship.assignments.manage'), 403, 'You cannot update this assignment.');
        $data = $request->validate(['decision' => 'required|in:confirmed,declined,replacement_requested']);
        DB::table('worship_service_assignments')->where('id', $assignment)->update(['status' => $data['decision'], 'replacement_requested' => $data['decision'] === 'replacement_requested', 'confirmed_at' => $data['decision'] === 'confirmed' ? now() : null, 'updated_at' => now()]);
        return response()->json(['message' => 'Assignment response recorded.']);
    }

    public function rehearsals(Request $request)
    {
        $this->allow($request, 'worship.rehearsals.manage');
        return response()->json(['data' => DB::table('worship_rehearsals')->latest('starts_at')->paginate($this->perPage($request))]);
    }

    public function storeRehearsal(Request $request)
    {
        $this->allow($request, 'worship.rehearsals.manage');
        $data = $request->validate(['service_id' => 'required|exists:worship_services,id', 'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at', 'location' => 'nullable|string|max:180']);
        abort_if(DB::table('worship_rehearsals')->where('location', $data['location'] ?? '')->where('starts_at', '<', $data['ends_at'])->where('ends_at', '>', $data['starts_at'])->where('status', 'scheduled')->exists(), 422, 'The rehearsal venue is already booked.');
        $id = DB::table('worship_rehearsals')->insertGetId([...$data, 'coordinator_id' => $request->user()->id, 'status' => 'scheduled', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('worship_rehearsals')->where('id', $id)->first()], 201);
    }

    public function attendance(Request $request, int $rehearsal)
    {
        $this->allow($request, 'worship.rehearsals.manage');
        $data = $request->validate(['user_id' => 'nullable|exists:users,id', 'member_id' => 'nullable|exists:members,id', 'status' => 'required|in:present,absent,excused']);
        DB::table('worship_rehearsal_attendance')->updateOrInsert(['rehearsal_id' => $rehearsal, 'user_id' => $data['user_id'] ?? null, 'member_id' => $data['member_id'] ?? null], [...$data, 'updated_at' => now(), 'created_at' => now()]);
        return response()->json(['message' => 'Rehearsal attendance saved.']);
    }

    public function runSheet(Request $request, int $service)
    {
        $this->allow($request, 'worship.run_sheets.manage');
        return response()->json(['data' => DB::table('worship_run_sheet_items')->where('service_id', $service)->orderBy('sequence')->get()]);
    }

    public function storeRunSheetItem(Request $request, int $service)
    {
        $this->allow($request, 'worship.run_sheets.manage');
        $data = $request->validate(['sequence' => 'required|integer|min:0', 'activity' => 'required|string|max:220', 'responsible_user_id' => 'nullable|exists:users,id', 'planned_start' => 'nullable|date_format:H:i', 'planned_duration_seconds' => 'nullable|integer|min:0', 'operational_notes' => 'nullable|string|max:2000']);
        $id = DB::table('worship_run_sheet_items')->insertGetId([...$data, 'service_id' => $service, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('worship_run_sheet_items')->where('id', $id)->first()], 201);
    }

    public function updateRunSheetItem(Request $request, int $item)
    {
        $this->allow($request, 'worship.run_sheets.manage');
        $data = $request->validate(['status' => 'required|in:pending,ready,in_progress,completed,skipped', 'actual_start' => 'nullable|date', 'actual_end' => 'nullable|date', 'operational_notes' => 'nullable|string|max:2000']);
        DB::table('worship_run_sheet_items')->where('id', $item)->update([...$data, 'updated_at' => now()]);
        return response()->json(['message' => 'Run sheet updated.']);
    }

    public function media(Request $request)
    {
        $this->allow($request, 'worship.media.publish');
        return response()->json(['data' => DB::table('worship_media_assets')->latest()->paginate($this->perPage($request))]);
    }

    public function storeMedia(Request $request)
    {
        $this->allow($request, 'worship.media.publish');
        $data = $request->validate(['service_id' => 'nullable|exists:worship_services,id', 'sermon_id' => 'nullable|exists:sermons,id', 'asset_type' => 'required|in:stream,audio,video,thumbnail,transcript', 'platform' => 'nullable|in:youtube,facebook,internal', 'public_url' => 'nullable|url|max:500', 'storage_path' => 'nullable|string|max:500']);
        $id = DB::table('worship_media_assets')->insertGetId([...$data, 'status' => 'draft', 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('worship_media_assets')->where('id', $id)->first()], 201);
    }

    public function reports(Request $request)
    {
        $this->allow($request, 'worship.reports.view');
        return response()->json(['data' => ['services_by_status' => DB::table('worship_services')->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->get(), 'service_types' => DB::table('worship_services')->select('service_type')->selectRaw('COUNT(*) as total')->groupBy('service_type')->get(), 'sermon_status' => DB::table('sermons')->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->get(), 'song_usage' => DB::table('worship_setlist_items')->whereNotNull('song_id')->select('song_id')->selectRaw('COUNT(*) as total')->groupBy('song_id')->orderByDesc('total')->limit(20)->get(), 'volunteer_confirmation_rate' => DB::table('worship_service_assignments')->selectRaw("COALESCE(ROUND(100.0 * SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) / NULLIF(COUNT(*), 0), 1), 0) as percentage")->value('percentage')]]);
    }

    public function publicServices(Request $request)
    {
        return response()->json(['data' => DB::table('worship_services')->where('visibility', 'public')->whereIn('status', ['approved', 'published', 'completed'])->where('service_date', '>=', today()->subDays(30))->select(['slug', 'title', 'service_type', 'service_date', 'starts_at', 'ends_at', 'timezone', 'location', 'theme', 'description'])->orderBy('service_date')->paginate(min(max($request->integer('per_page', 20), 1), 50))]);
    }

    private function assertNoConflict(array $data, ?int $ignore = null): void
    {
        if (empty($data['location']) || empty($data['service_date']) || empty($data['starts_at']) || empty($data['ends_at'])) return;
        $q = DB::table('worship_services')->where('location', $data['location'])->where('service_date', $data['service_date'])->whereNotIn('status', ['cancelled', 'completed'])->where('starts_at', '<', $data['ends_at'])->where('ends_at', '>', $data['starts_at']);
        if ($ignore) $q->where('id', '!=', $ignore);
        abort_if($q->exists(), 422, 'The worship venue is already booked for that time.');
    }
    private function createOccurrences(int $service, array $data): void
    {
        DB::table('worship_service_occurrences')->insert(['service_id' => $service, 'service_date' => $data['service_date'], 'starts_at' => $data['starts_at'] ?? null, 'ends_at' => $data['ends_at'] ?? null, 'status' => 'scheduled', 'created_at' => now(), 'updated_at' => now()]);
        if (($data['recurrence_rule'] ?? null) === 'weekly' && !empty($data['recurrence_until'])) { $date = \Carbon\Carbon::parse($data['service_date'])->addWeek(); $end = \Carbon\Carbon::parse($data['recurrence_until']); while ($date->lte($end)) { DB::table('worship_service_occurrences')->insert(['service_id' => $service, 'service_date' => $date->toDateString(), 'starts_at' => $data['starts_at'] ?? null, 'ends_at' => $data['ends_at'] ?? null, 'status' => 'scheduled', 'created_at' => now(), 'updated_at' => now()]); $date->addWeek(); } }
    }
    private function resourceExists(string $type, int $id): void { $table = ['service' => 'worship_services', 'sermon' => 'sermons', 'setlist' => 'worship_setlists', 'media' => 'worship_media_assets'][$type] ?? null; abort_unless($table && DB::table($table)->where('id', $id)->exists(), 404, 'Worship resource not found.'); }
    private function allow(Request $request, string $permission): void { abort_unless($request->user()?->hasPermission($permission) || $request->user()?->hasPermission('worship.manage'), 403, 'You do not have permission to manage worship.'); }
    private function audit(Request $request, string $action, string $type, ?int $id = null, array $metadata = []): void { DB::table('worship_audit_logs')->insert(['actor_id' => $request->user()?->id, 'action' => $action, 'resource_type' => $type, 'resource_id' => $id, 'metadata' => $metadata ? json_encode($metadata) : null, 'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now()]); }
    private function perPage(Request $request): int { return min(max($request->integer('per_page', 25), 1), 100); }
}
