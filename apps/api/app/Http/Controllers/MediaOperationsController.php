<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MediaOperationsController extends Controller
{
    public function dashboard(Request $r)
    {
        $this->allow($r, 'media.dashboard.view');
        $month = now()->startOfMonth();
        return response()->json(['data' => [
            'sermon_videos' => DB::table('sermon_media')->where('media_type', 'video')->count(),
            'sermon_audio' => DB::table('sermon_media')->where('media_type', 'audio')->count(),
            'published_sermons' => DB::table('sermons')->where('status', 'published')->count(),
            'media_files' => DB::table('media_assets')->count(),
            'active_livestreams' => DB::table('media_livestreams')->where('status', 'live')->count(),
            'podcast_episodes' => DB::table('podcast_episodes')->where('status', 'published')->count(),
            'video_views' => DB::table('media_analytics_events')->whereIn('event_type', ['video_play', 'video_view'])->count(),
            'audio_plays' => DB::table('media_analytics_events')->where('event_type', 'audio_play')->count(),
            'pending_reviews' => DB::table('media_review_history')->where('decision', 'pending')->count(),
            'failed_jobs' => DB::table('media_assets')->where('processing_status', 'failed')->count(),
            'media_projects_this_month' => DB::table('media_projects')->where('created_at', '>=', $month)->count(),
            'upcoming_livestreams' => DB::table('media_livestreams')->where('scheduled_start', '>=', now())->whereIn('status', ['scheduled', 'ready'])->count(),
            'recordings_awaiting_review' => DB::table('media_recording_sessions')->whereIn('status', ['captured', 'uploaded', 'processing', 'ready'])->where('consent_status', '!=', 'approved')->count(),
            'videos_published' => DB::table('media_assets')->where('media_type', 'video')->where('publication_status', 'published')->count(),
            'audio_recordings' => DB::table('media_assets')->where('media_type', 'audio')->count(),
            'pending_content_approvals' => DB::table('media_approval_requests')->where('status', 'pending')->count(),
            'scheduled_social_posts' => DB::table('media_publication_jobs')->whereIn('status', ['pending', 'scheduled'])->count(),
            'digital_assets' => DB::table('media_assets')->count(),
            'processing_jobs' => DB::table('media_processing_jobs')->whereIn('status', ['queued', 'processing'])->count(),
            'failed_publishing_jobs' => DB::table('media_publication_jobs')->where('status', 'failed')->count(),
            'next_livestream' => DB::table('media_livestreams')->where('scheduled_start', '>=', now())->orderBy('scheduled_start')->first(),
            'current_projects' => DB::table('media_projects')->whereNotIn('status', ['published', 'archived', 'cancelled'])->latest()->limit(6)->get(),
            'recent_recordings' => DB::table('media_recording_sessions')->latest()->limit(6)->get(),
            'recent_assets' => DB::table('media_assets')->latest()->limit(10)->get(),
            'upcoming' => DB::table('media_livestreams')->where('scheduled_start', '>=', now())->orderBy('scheduled_start')->limit(10)->get(),
            'approval_queue' => DB::table('media_approval_requests')->where('status', 'pending')->latest()->limit(8)->get(),
            'storage_usage_bytes' => DB::table('media_assets')->sum('size_bytes'),
            'platform_metrics' => DB::table('media_metric_snapshots')->where('metric_source', 'first_party')->latest('captured_at')->limit(12)->get(),
            'unavailable_integrations' => ['youtube_oauth', 'meta_page_api', 'ffmpeg_processing', 'external_provider_analytics'],
        ]]);
    }

    public function projects(Request $r)
    {
        $this->allow($r, 'media.projects.manage');
        $q = DB::table('media_projects');
        foreach (['status', 'priority', 'project_type', 'ministry_id'] as $field) if ($r->filled($field)) $q->where($field, $r->input($field));
        if ($r->filled('search')) $q->where(fn ($x) => $x->where('title', 'ilike', '%'.$r->input('search').'%')->orWhere('reference', 'ilike', '%'.$r->input('search').'%'));
        return response()->json(['data' => $q->latest()->paginate($this->perPage($r))]);
    }

    public function storeProject(Request $r)
    {
        $this->allow($r, 'media.projects.manage');
        $d = $r->validate(['title' => 'required|string|max:200', 'description' => 'nullable|string', 'project_type' => 'required|string|max:80', 'ministry_id' => 'nullable|exists:ministries,id', 'event_id' => 'nullable|exists:events,id', 'worship_service_id' => 'nullable|exists:worship_services,id', 'coordinator_id' => 'nullable|exists:users,id', 'cover_asset_id' => 'nullable|exists:media_assets,id', 'recording_date' => 'nullable|date', 'target_publication_at' => 'nullable|date', 'priority' => 'nullable|in:low,normal,high,urgent', 'production_notes' => 'nullable|string']);
        $id = DB::table('media_projects')->insertGetId([...$d, 'reference' => 'YBC-MP-'.strtoupper(Str::random(8)), 'created_by' => $r->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($r, 'project.created', 'media_project', $id);
        return response()->json(['data' => DB::table('media_projects')->find($id)], 201);
    }

    public function showProject(Request $r, int $id)
    {
        $this->allow($r, 'media.projects.manage');
        $project = DB::table('media_projects')->findOrFail($id);
        return response()->json(['data' => ['project' => $project, 'assignments' => DB::table('media_project_assignments')->where('project_id', $id)->get(), 'tasks' => DB::table('media_production_tasks')->where('project_id', $id)->orderBy('sort_order')->get(), 'recordings' => DB::table('media_recording_sessions')->where('project_id', $id)->latest()->get(), 'reviews' => DB::table('media_approval_requests')->where('resource_type', 'media_project')->where('resource_id', $id)->latest()->get(), 'activity' => DB::table('media_audit_events')->where('resource_type', 'media_project')->where('resource_id', $id)->latest()->limit(50)->get()]]);
    }

    public function updateProject(Request $r, int $id)
    {
        $this->allow($r, 'media.projects.manage');
        $d = $r->validate(['title' => 'sometimes|string|max:200', 'description' => 'nullable|string', 'coordinator_id' => 'nullable|exists:users,id', 'target_publication_at' => 'nullable|date', 'priority' => 'nullable|in:low,normal,high,urgent', 'production_notes' => 'nullable|string']);
        DB::table('media_projects')->where('id', $id)->update([...$d, 'updated_at' => now()]);
        $this->audit($r, 'project.updated', 'media_project', $id);
        return response()->json(['data' => DB::table('media_projects')->findOrFail($id)]);
    }

    public function transitionProject(Request $r, int $id)
    {
        $this->allow($r, 'media.projects.manage');
        $d = $r->validate(['status' => 'required|in:planning,pre_production,recording_scheduled,recording_completed,editing,review,approved,scheduled,published,archived,cancelled']);
        $current = DB::table('media_projects')->where('id', $id)->value('status');
        $allowed = ['planning' => ['pre_production','cancelled'], 'pre_production' => ['recording_scheduled','cancelled'], 'recording_scheduled' => ['recording_completed','cancelled'], 'recording_completed' => ['editing','cancelled'], 'editing' => ['review','cancelled'], 'review' => ['approved','editing','cancelled'], 'approved' => ['scheduled','review'], 'scheduled' => ['published','cancelled'], 'published' => ['archived'], 'archived' => [], 'cancelled' => []];
        abort_unless(in_array($d['status'], $allowed[$current] ?? [], true) || $current === $d['status'], 422, 'Invalid media project status transition.');
        DB::table('media_projects')->where('id', $id)->update(['status' => $d['status'], 'updated_at' => now()]);
        $this->audit($r, 'project.status_changed', 'media_project', $id, ['from' => $current, 'to' => $d['status']]);
        return response()->json(['data' => DB::table('media_projects')->findOrFail($id)]);
    }

    public function assignProject(Request $r, int $id)
    {
        $this->allow($r, 'media.team.manage');
        $d = $r->validate(['user_id' => 'required|exists:users,id', 'role' => 'required|string|max:80', 'notes' => 'nullable|string']);
        $assignment = DB::table('media_project_assignments')->updateOrInsert(['project_id' => $id, 'user_id' => $d['user_id'], 'role' => $d['role']], ['status' => 'assigned', 'notes' => $d['notes'] ?? null, 'updated_at' => now(), 'created_at' => now()]);
        $this->audit($r, 'project.assignment_created', 'media_project', $id, ['user_id' => $d['user_id'], 'role' => $d['role']]);
        return response()->json(['message' => 'Production assignment saved.']);
    }

    public function storeTask(Request $r, int $id)
    {
        $this->allow($r, 'media.projects.manage');
        $d = $r->validate(['title' => 'required|string|max:200', 'task_type' => 'nullable|string|max:80', 'assigned_to' => 'nullable|exists:users,id', 'due_at' => 'nullable|date', 'instructions' => 'nullable|string']);
        $task = DB::table('media_production_tasks')->insertGetId([...$d, 'project_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('media_production_tasks')->find($task)], 201);
    }

    public function recordings(Request $r)
    {
        $this->allow($r, 'media.recordings.manage');
        $q = DB::table('media_recording_sessions'); if ($r->filled('status')) $q->where('status', $r->input('status')); if ($r->filled('recording_type')) $q->where('recording_type', $r->input('recording_type')); if ($r->filled('project_id')) $q->where('project_id', $r->input('project_id'));
        return response()->json(['data' => $q->latest()->paginate($this->perPage($r))]);
    }

    public function storeRecording(Request $r)
    {
        $this->allow($r, 'media.recordings.manage');
        $d = $r->validate(['project_id' => 'nullable|exists:media_projects,id', 'service_id' => 'nullable|exists:worship_services,id', 'sermon_id' => 'nullable|exists:sermons,id', 'title' => 'required|string|max:200', 'recording_type' => 'required|in:video,audio,sermon,choir,conference,interview', 'recording_date' => 'nullable|date', 'venue' => 'nullable|string|max:180', 'operator_id' => 'nullable|exists:users,id', 'camera_references' => 'nullable|array', 'audio_source_description' => 'nullable|string', 'consent_status' => 'nullable|in:approved,pending,review_required,not_required']);
        $id = DB::table('media_recording_sessions')->insertGetId([...$d, 'reference' => 'YBC-REC-'.strtoupper(Str::random(8)), 'created_by' => $r->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('media_recording_sessions')->find($id)], 201);
    }

    public function collections(Request $r)
    {
        $this->allow($r, 'media.assets.manage');
        return response()->json(['data' => DB::table('media_collections')->latest()->paginate($this->perPage($r))]);
    }

    public function storeCollection(Request $r)
    {
        $this->allow($r, 'media.assets.manage');
        $d = $r->validate(['title' => 'required|string|max:180', 'description' => 'nullable|string', 'cover_asset_id' => 'nullable|exists:media_assets,id', 'visibility' => 'nullable|in:public,members_only,private']);
        $id = DB::table('media_collections')->insertGetId([...$d, 'slug' => Str::slug($d['title']).'-'.Str::lower(Str::random(5)), 'created_by' => $r->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('media_collections')->find($id)], 201);
    }

    public function addCollectionItem(Request $r, int $id)
    {
        $this->allow($r, 'media.assets.manage');
        $d = $r->validate(['media_asset_id' => 'required|exists:media_assets,id', 'sort_order' => 'nullable|integer|min:0']);
        DB::table('media_collection_items')->updateOrInsert(['collection_id' => $id, 'media_asset_id' => $d['media_asset_id']], ['sort_order' => $d['sort_order'] ?? 0, 'updated_at' => now(), 'created_at' => now()]);
        return response()->json(['message' => 'Asset added to collection.']);
    }

    public function content(Request $r)
    {
        $this->allow($r, 'media.content.edit');
        $q = DB::table('media_content_items'); foreach (['status','approval_status','content_type','language'] as $field) if ($r->filled($field)) $q->where($field, $r->input($field));
        if ($r->filled('search')) $q->where('title', 'ilike', '%'.$r->input('search').'%');
        return response()->json(['data' => $q->latest()->paginate($this->perPage($r))]);
    }

    public function storeContent(Request $r)
    {
        $this->allow($r, 'media.content.edit');
        $d = $r->validate(['title' => 'required|string|max:220', 'body' => 'nullable|string', 'summary' => 'nullable|string', 'content_type' => 'required|in:sermon_article,church_announcement,event_promotion,ministry_update,mission_report,testimony,video_description,social_media_post,newsletter_content', 'language' => 'nullable|string|max:20', 'ministry_id' => 'nullable|exists:ministries,id', 'event_id' => 'nullable|exists:events,id', 'cover_asset_id' => 'nullable|exists:media_assets,id', 'tags' => 'nullable|array', 'seo_title' => 'nullable|string|max:220', 'seo_description' => 'nullable|string', 'visibility' => 'nullable|in:public,members_only,private']);
        $id = DB::table('media_content_items')->insertGetId([...$d, 'reference' => 'YBC-CNT-'.strtoupper(Str::random(8)), 'author_id' => $r->user()->id, 'created_by' => $r->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('media_content_items')->find($id)], 201);
    }

    public function submitContent(Request $r, int $id)
    {
        $this->allow($r, 'media.content.edit');
        $content = DB::table('media_content_items')->findOrFail($id);
        DB::table('media_content_items')->where('id', $id)->update(['status' => 'in_review', 'approval_status' => 'pending', 'updated_at' => now()]);
        DB::table('media_approval_requests')->insert(['resource_type' => 'media_content_item', 'resource_id' => $id, 'version_number' => $content->version_number, 'approval_type' => $content->content_type, 'submitted_by' => $r->user()->id, 'status' => 'pending', 'submitted_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['message' => 'Content submitted for versioned review.']);
    }

    public function reviewContent(Request $r, int $id)
    {
        $this->allow($r, 'media.content.review');
        $d = $r->validate(['decision' => 'required|in:approved,rejected,changes_requested', 'comments' => 'nullable|string']);
        $request = DB::table('media_approval_requests')->where('id', $id)->where('status', 'pending')->firstOrFail();
        abort_if($request->submitted_by === $r->user()->id, 422, 'The submitter cannot review the same content request.');
        $status = $d['decision'] === 'approved' ? 'approved' : ($d['decision'] === 'changes_requested' ? 'changes_requested' : 'draft');
        DB::transaction(function () use ($r, $d, $request, $status) {
            DB::table('media_approval_requests')->where('id', $request->id)->update(['status' => $d['decision'], 'reviewer_id' => $r->user()->id, 'comments' => $d['comments'] ?? null, 'reviewed_at' => now(), 'updated_at' => now()]);
            DB::table('media_content_items')->where('id', $request->resource_id)->update(['approval_status' => $status, 'status' => $d['decision'] === 'approved' ? 'approved' : 'changes_requested', 'updated_at' => now()]);
        });
        return response()->json(['message' => 'Content review recorded.']);
    }

    public function approvals(Request $r)
    {
        $this->allow($r, 'media.content.review');
        return response()->json(['data' => DB::table('media_approval_requests')->where('status', $r->input('status', 'pending'))->latest()->paginate($this->perPage($r))]);
    }

    public function publishing(Request $r)
    {
        $this->allow($r, 'media.publishing.manage');
        return response()->json(['data' => DB::table('media_publication_jobs')->latest()->paginate($this->perPage($r))]);
    }

    public function queuePublication(Request $r)
    {
        $this->allow($r, 'media.content.publish');
        $d = $r->validate(['content_item_id' => 'nullable|exists:media_content_items,id', 'media_asset_id' => 'nullable|exists:media_assets,id', 'channel_connection_id' => 'nullable|exists:media_channel_connections,id', 'publication_type' => 'required|string|max:60', 'scheduled_at' => 'nullable|date']);
        abort_unless($d['content_item_id'] || $d['media_asset_id'], 422, 'A content item or media asset is required.');
        if (!empty($d['content_item_id'])) abort_unless(DB::table('media_content_items')->where('id', $d['content_item_id'])->where('approval_status', 'approved')->exists(), 422, 'Only approved content can enter the publishing queue.');
        if (!empty($d['media_asset_id'])) abort_unless(DB::table('media_assets')->where('id', $d['media_asset_id'])->whereIn('publication_status', ['approved','published'])->exists(), 422, 'The media asset is not approved for publication.');
        $key = hash('sha256', implode('|', [$d['content_item_id'] ?? '', $d['media_asset_id'] ?? '', $d['channel_connection_id'] ?? '', $d['publication_type'], $d['scheduled_at'] ?? '']));
        $id = DB::table('media_publication_jobs')->insertGetId([...$d, 'status' => $d['scheduled_at'] ? 'scheduled' : 'pending', 'idempotency_key' => $key, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('media_publication_jobs')->find($id)], 201);
    }

    public function cancelPublication(Request $r, int $id)
    {
        $this->allow($r, 'media.publishing.manage');
        $job = DB::table('media_publication_jobs')->where('id', $id)->whereIn('status', ['pending','scheduled','needs_attention'])->firstOrFail();
        DB::table('media_publication_jobs')->where('id', $job->id)->update(['status' => 'cancelled', 'cancelled_at' => now(), 'updated_at' => now()]);
        return response()->json(['message' => 'Publishing job cancelled before dispatch.']);
    }

    public function retryPublication(Request $r, int $id)
    {
        $this->allow($r, 'media.publishing.manage');
        $job = DB::table('media_publication_jobs')->where('id', $id)->whereIn('status', ['failed','needs_attention'])->firstOrFail();
        DB::table('media_publication_jobs')->where('id', $job->id)->update(['status' => 'pending', 'last_error_category' => null, 'updated_at' => now()]);
        return response()->json(['message' => 'Publishing job queued for an authorized retry. Provider dispatch remains configuration-dependent.']);
    }

    public function channels(Request $r)
    {
        $this->allow($r, 'media.channels.manage');
        return response()->json(['data' => DB::table('media_channel_connections')->select(['id','provider','display_name','external_account_id','capabilities','status','connected_at','last_sync_at'])->orderBy('provider')->get(), 'setup_requirements' => ['youtube' => 'Configure OAuth client credentials and granted channel scopes.', 'facebook' => 'Configure an authorized Page token and supported Meta permissions.']]);
    }

    public function registerChannel(Request $r)
    {
        $this->allow($r, 'media.channels.manage');
        $d = $r->validate(['provider' => 'required|in:youtube,facebook,external', 'display_name' => 'nullable|string|max:180', 'external_account_id' => 'nullable|string|max:200', 'capabilities' => 'nullable|array']);
        $id = DB::table('media_channel_connections')->updateOrInsert(['provider' => $d['provider'], 'external_account_id' => $d['external_account_id'] ?? null], ['display_name' => $d['display_name'] ?? null, 'capabilities' => isset($d['capabilities']) ? json_encode($d['capabilities']) : null, 'status' => 'disconnected', 'updated_at' => now(), 'created_at' => now()]);
        return response()->json(['message' => 'Channel setup record saved. OAuth authorization is still required; no provider connection was simulated.']);
    }

    public function rights(Request $r)
    {
        $this->allow($r, 'media.rights.manage');
        return response()->json(['data' => DB::table('media_rights_records')->latest()->paginate($this->perPage($r))]);
    }

    public function storeRights(Request $r)
    {
        $this->allow($r, 'media.rights.manage');
        $d = $r->validate(['media_asset_id' => 'nullable|exists:media_assets,id', 'sermon_id' => 'nullable|exists:sermons,id', 'content_owner' => 'nullable|string|max:180', 'rights_holder' => 'nullable|string|max:180', 'permission_source' => 'nullable|string|max:180', 'license_reference' => 'nullable|string|max:180', 'allowed_platforms' => 'nullable|array', 'usage_scope' => 'nullable|array', 'publication_restrictions' => 'nullable|string', 'starts_on' => 'nullable|date', 'expires_on' => 'nullable|date', 'review_status' => 'required|in:pending,approved,rejected']);
        $id = DB::table('media_rights_records')->insertGetId([...$d, 'allowed_platforms' => isset($d['allowed_platforms']) ? json_encode($d['allowed_platforms']) : null, 'usage_scope' => isset($d['usage_scope']) ? json_encode($d['usage_scope']) : null, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('media_rights_records')->find($id)], 201);
    }

    public function captions(Request $r)
    {
        $this->allow($r, 'media.captions.manage');
        return response()->json(['data' => DB::table('media_caption_tracks')->latest()->paginate($this->perPage($r))]);
    }

    public function storeCaption(Request $r)
    {
        $this->allow($r, 'media.captions.manage');
        $d = $r->validate(['media_asset_id' => 'required|exists:media_assets,id', 'language' => 'required|string|max:20', 'format' => 'required|in:vtt,srt', 'file' => 'required|file|max:5120']);
        $path = $r->file('file')->store('private/media/captions'); $version = ((int) DB::table('media_caption_tracks')->where('media_asset_id', $d['media_asset_id'])->where('language', $d['language'])->max('version_number')) + 1;
        $id = DB::table('media_caption_tracks')->insertGetId(['media_asset_id' => $d['media_asset_id'], 'language' => $d['language'], 'format' => $d['format'], 'storage_key' => $path, 'version_number' => $version, 'uploaded_by' => $r->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('media_caption_tracks')->find($id), 'message' => 'Caption uploaded for validation and review.']);
    }

    public function processing(Request $r)
    {
        $this->allow($r, 'media.assets.manage');
        return response()->json(['data' => DB::table('media_processing_jobs')->latest()->paginate($this->perPage($r)), 'capabilities' => ['metadata_extraction' => false, 'thumbnail_generation' => false, 'transcoding' => false, 'reason' => 'No configured media worker or FFmpeg integration was detected.']]);
    }

    public function analytics(Request $r)
    {
        $this->allow($r, 'media.analytics.view');
        $from = $r->date('from')?->startOfDay() ?? now()->startOfMonth(); $to = $r->date('to')?->endOfDay() ?? now()->endOfDay();
        return response()->json(['data' => ['local' => ['published_content' => DB::table('media_content_items')->where('status','published')->whereBetween('publication_at', [$from, $to])->count(), 'video_views' => DB::table('media_analytics_events')->whereIn('event_type',['video_view','video_play'])->whereBetween('created_at', [$from, $to])->count(), 'audio_plays' => DB::table('media_analytics_events')->where('event_type','audio_play')->whereBetween('created_at', [$from, $to])->count(), 'livestream_sessions' => DB::table('media_livestreams')->whereBetween('created_at', [$from, $to])->count()], 'provider_reported' => DB::table('media_metric_snapshots')->where('metric_source','!=','first_party')->whereBetween('captured_at', [$from, $to])->get(), 'unavailable' => ['provider views', 'watch time', 'Facebook engagement', 'YouTube channel analytics'], 'last_sync_at' => DB::table('media_metric_snapshots')->max('synced_at')]]);
    }

    public function team(Request $r)
    {
        $this->allow($r, 'media.team.manage');
        return response()->json(['data' => DB::table('media_team_profiles')->latest()->paginate($this->perPage($r)), 'assignments' => DB::table('media_team_assignments')->where('starts_at', '>=', now()->startOfDay())->orderBy('starts_at')->limit(50)->get()]);
    }

    public function storeTeamProfile(Request $r)
    {
        $this->allow($r, 'media.team.manage');
        $d = $r->validate(['user_id' => 'required|exists:users,id', 'role' => 'required|string|max:100', 'skills' => 'nullable|array', 'availability' => 'nullable|array']);
        DB::table('media_team_profiles')->updateOrInsert(['user_id' => $d['user_id']], ['role' => $d['role'], 'skills' => isset($d['skills']) ? json_encode($d['skills']) : null, 'availability' => isset($d['availability']) ? json_encode($d['availability']) : null, 'status' => 'active', 'updated_at' => now(), 'created_at' => now()]);
        return response()->json(['message' => 'Media team profile saved.']);
    }

    public function assignTeamMember(Request $r)
    {
        $this->allow($r, 'media.team.manage');
        $d = $r->validate(['user_id' => 'required|exists:users,id', 'assignment_type' => 'required|string|max:80', 'resource_id' => 'required|integer', 'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at', 'notes' => 'nullable|string']);
        abort_if(DB::table('media_team_assignments')->where('user_id', $d['user_id'])->whereNotIn('status', ['declined','cancelled'])->where('starts_at', '<', $d['ends_at'])->where('ends_at', '>', $d['starts_at'])->exists(), 409, 'The media team member has an overlapping assignment.');
        $id = DB::table('media_team_assignments')->insertGetId([...$d, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('media_team_assignments')->find($id)], 201);
    }

    public function updateLivestreamStatus(Request $r, int $id)
    {
        $this->allow($r, 'media.livestreams.manage');
        $d = $r->validate(['status' => 'required|in:draft,scheduled,preparing,ready,live,ended,interrupted,failed,archived', 'operator_notes' => 'nullable|string', 'public_watch_url' => 'nullable|url|max:500', 'verification_source' => 'nullable|in:operator_record,provider_verified']);
        $current = DB::table('media_livestreams')->findOrFail($id); $allowed = ['draft' => ['scheduled'], 'scheduled' => ['preparing','cancelled'], 'preparing' => ['ready','failed','interrupted'], 'ready' => ['live','failed','interrupted'], 'live' => ['ended','interrupted','failed'], 'interrupted' => ['preparing','ended','failed'], 'ended' => ['archived'], 'failed' => ['preparing','archived'], 'archived' => []];
        abort_unless(in_array($d['status'], $allowed[$current->status] ?? [], true) || $d['status'] === $current->status, 422, 'Invalid livestream status transition.');
        if ($d['status'] === 'live') abort_unless(($d['verification_source'] ?? $current->verification_source) === 'provider_verified', 422, 'A stream cannot be marked live without provider verification.');
        DB::table('media_livestreams')->where('id', $id)->update([...$d, 'status_source' => $d['verification_source'] ?? 'operator_record', 'actual_start' => $d['status'] === 'live' ? now() : $current->actual_start, 'actual_end' => $d['status'] === 'ended' ? now() : $current->actual_end, 'updated_at' => now()]);
        $this->audit($r, 'livestream.status_changed', 'media_livestream', $id, ['from' => $current->status, 'to' => $d['status']]);
        return response()->json(['data' => DB::table('media_livestreams')->findOrFail($id)]);
    }

    public function publicMedia(Request $r)
    {
        $content = DB::table('media_content_items')->where('status','published')->where('approval_status','approved')->where('visibility','public')->where(fn ($q) => $q->whereNull('publication_at')->orWhere('publication_at','<=',now()))->latest('publication_at')->paginate($this->perPage($r));
        $assets = DB::table('media_assets')->where('publication_status','published')->where('visibility','public')->where('consent_status','approved')->where('copyright_status','approved')->latest()->limit(30)->get();
        $livestreams = DB::table('media_livestreams')->where('visibility','public')->where('verification_source','provider_verified')->whereNotNull('public_watch_url')->whereIn('status',['live','scheduled','ready'])->orderBy('scheduled_start')->limit(10)->get();
        return response()->json(['data' => ['content' => $content, 'assets' => $assets, 'livestreams' => $livestreams]]);
    }

    public function memberLibrary(Request $r)
    {
        abort_unless($r->user()?->hasPermission('member.portal.view'), 403, 'You do not have permission to view member media.');
        return response()->json(['data' => DB::table('media_assets')->where('publication_status','published')->whereIn('visibility',['public','members_only'])->where('consent_status','approved')->where('copyright_status','approved')->latest()->paginate($this->perPage($r))]);
    }

    private function allow(Request $r, string $permission): void { abort_unless($r->user()?->hasPermission($permission), 403, 'You do not have permission for media operations.'); }
    private function perPage(Request $r): int { return min(max((int) $r->input('per_page', 25), 1), 100); }
    private function audit(Request $r, string $action, string $type, ?int $id = null, array $metadata = []): void { DB::table('media_audit_events')->insert(['actor_id' => $r->user()?->id, 'action' => $action, 'resource_type' => $type, 'resource_id' => $id, 'metadata' => $metadata ? json_encode($metadata) : null, 'ip_address' => $r->ip(), 'created_at' => now(), 'updated_at' => now()]); }
}
