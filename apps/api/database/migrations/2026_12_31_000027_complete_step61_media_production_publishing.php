<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('media_assets')) Schema::table('media_assets', function (Blueprint $t) {
            if (!Schema::hasColumn('media_assets', 'tags')) $t->json('tags')->nullable();
            if (!Schema::hasColumn('media_assets', 'ministry_id')) $t->foreignId('ministry_id')->nullable()->constrained('ministries')->nullOnDelete();
            if (!Schema::hasColumn('media_assets', 'copyright_status')) $t->string('copyright_status')->default('review_required');
            if (!Schema::hasColumn('media_assets', 'consent_status')) $t->string('consent_status')->default('review_required');
            if (!Schema::hasColumn('media_assets', 'version_number')) $t->unsignedInteger('version_number')->default(1);
            if (!Schema::hasColumn('media_assets', 'approved_by')) $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            if (!Schema::hasColumn('media_assets', 'approved_at')) $t->timestamp('approved_at')->nullable();
        });
        if (Schema::hasTable('media_livestreams')) Schema::table('media_livestreams', function (Blueprint $t) {
            if (!Schema::hasColumn('media_livestreams', 'public_description')) $t->text('public_description')->nullable();
            if (!Schema::hasColumn('media_livestreams', 'timezone')) $t->string('timezone', 64)->default('Asia/Yangon');
            if (!Schema::hasColumn('media_livestreams', 'public_watch_url')) $t->string('public_watch_url')->nullable();
            if (!Schema::hasColumn('media_livestreams', 'verification_source')) $t->string('verification_source')->default('operator_record');
            if (!Schema::hasColumn('media_livestreams', 'operator_notes')) $t->text('operator_notes')->nullable();
        });
        if (Schema::hasTable('media_rights_records')) Schema::table('media_rights_records', function (Blueprint $t) {
            if (!Schema::hasColumn('media_rights_records', 'usage_scope')) $t->json('usage_scope')->nullable();
            if (!Schema::hasColumn('media_rights_records', 'publication_restrictions')) $t->text('publication_restrictions')->nullable();
            if (!Schema::hasColumn('media_rights_records', 'takedown_status')) $t->string('takedown_status')->default('not_requested');
        });
        if (Schema::hasTable('media_publication_jobs')) Schema::table('media_publication_jobs', function (Blueprint $t) {
            if (!Schema::hasColumn('media_publication_jobs', 'content_item_id')) $t->unsignedBigInteger('content_item_id')->nullable();
            if (!Schema::hasColumn('media_publication_jobs', 'channel_connection_id')) $t->unsignedBigInteger('channel_connection_id')->nullable();
            if (!Schema::hasColumn('media_publication_jobs', 'approved_version')) $t->unsignedInteger('approved_version')->nullable();
            if (!Schema::hasColumn('media_publication_jobs', 'attempt_count')) $t->unsignedInteger('attempt_count')->default(0);
            if (!Schema::hasColumn('media_publication_jobs', 'external_id')) $t->string('external_id')->nullable();
            if (!Schema::hasColumn('media_publication_jobs', 'external_url')) $t->string('external_url')->nullable();
            if (!Schema::hasColumn('media_publication_jobs', 'last_error_category')) $t->string('last_error_category')->nullable();
            if (!Schema::hasColumn('media_publication_jobs', 'idempotency_key')) $t->string('idempotency_key')->nullable()->unique();
            if (!Schema::hasColumn('media_publication_jobs', 'cancelled_at')) $t->timestamp('cancelled_at')->nullable();
        });

        if (!Schema::hasTable('media_projects')) Schema::create('media_projects', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('title'); $t->text('description')->nullable();
            $t->string('project_type')->default('custom'); $t->foreignId('ministry_id')->nullable()->constrained('ministries')->nullOnDelete();
            $t->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete(); $t->foreignId('worship_service_id')->nullable()->constrained('worship_services')->nullOnDelete();
            $t->foreignId('coordinator_id')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('cover_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $t->dateTime('recording_date')->nullable(); $t->dateTime('target_publication_at')->nullable(); $t->string('priority')->default('normal');
            $t->text('production_notes')->nullable(); $t->string('approval_status')->default('draft'); $t->string('status')->default('planning');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['status','target_publication_at']);
        });
        if (!Schema::hasTable('media_project_assignments')) Schema::create('media_project_assignments', function (Blueprint $t) {
            $t->id(); $t->foreignId('project_id')->constrained('media_projects')->cascadeOnDelete(); $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('role'); $t->string('status')->default('assigned'); $t->timestamp('confirmed_at')->nullable(); $t->text('notes')->nullable(); $t->timestamps(); $t->unique(['project_id','user_id','role']);
        });
        if (!Schema::hasTable('media_production_tasks')) Schema::create('media_production_tasks', function (Blueprint $t) {
            $t->id(); $t->foreignId('project_id')->constrained('media_projects')->cascadeOnDelete(); $t->string('task_type')->default('general'); $t->string('title');
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); $t->dateTime('due_at')->nullable(); $t->unsignedInteger('sort_order')->default(0);
            $t->string('status')->default('pending'); $t->text('instructions')->nullable(); $t->text('completion_notes')->nullable(); $t->timestamps(); $t->index(['project_id','status','due_at']);
        });
        if (!Schema::hasTable('media_recording_sessions')) Schema::create('media_recording_sessions', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->foreignId('project_id')->nullable()->constrained('media_projects')->nullOnDelete();
            $t->foreignId('service_id')->nullable()->constrained('worship_services')->nullOnDelete(); $t->foreignId('sermon_id')->nullable()->constrained('sermons')->nullOnDelete();
            $t->string('title'); $t->string('recording_type')->default('video'); $t->dateTime('recording_date')->nullable(); $t->string('venue')->nullable();
            $t->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete(); $t->json('camera_references')->nullable(); $t->text('audio_source_description')->nullable();
            $t->foreignId('original_asset_id')->nullable()->constrained('media_assets')->nullOnDelete(); $t->unsignedInteger('duration_seconds')->nullable(); $t->string('resolution')->nullable();
            $t->unsignedBigInteger('file_size_bytes')->nullable(); $t->string('processing_status')->default('not_started'); $t->string('consent_status')->default('review_required');
            $t->string('status')->default('planned'); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['status','recording_date']);
        });
        if (!Schema::hasTable('media_asset_versions')) Schema::create('media_asset_versions', function (Blueprint $t) {
            $t->id(); $t->foreignId('media_asset_id')->constrained('media_assets')->cascadeOnDelete(); $t->unsignedInteger('version_number'); $t->string('storage_disk')->default('local');
            $t->string('storage_key'); $t->string('mime_type')->nullable(); $t->unsignedBigInteger('size_bytes')->nullable(); $t->json('metadata')->nullable(); $t->text('change_notes')->nullable();
            $t->string('approval_status')->default('draft'); $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->unique(['media_asset_id','version_number']);
        });
        if (!Schema::hasTable('media_collections')) Schema::create('media_collections', function (Blueprint $t) {
            $t->id(); $t->string('slug')->unique(); $t->string('title'); $t->text('description')->nullable(); $t->foreignId('cover_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $t->string('visibility')->default('private'); $t->string('publication_status')->default('draft'); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        if (!Schema::hasTable('media_collection_items')) Schema::create('media_collection_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('collection_id')->constrained('media_collections')->cascadeOnDelete(); $t->foreignId('media_asset_id')->constrained('media_assets')->cascadeOnDelete(); $t->unsignedInteger('sort_order')->default(0); $t->timestamps(); $t->unique(['collection_id','media_asset_id']);
        });
        if (!Schema::hasTable('media_content_items')) Schema::create('media_content_items', function (Blueprint $t) {
            $t->id(); $t->string('reference')->unique(); $t->string('title'); $t->longText('body')->nullable(); $t->text('summary')->nullable(); $t->string('content_type')->default('video_description');
            $t->string('language',20)->default('en'); $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('ministry_id')->nullable()->constrained('ministries')->nullOnDelete();
            $t->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete(); $t->foreignId('cover_asset_id')->nullable()->constrained('media_assets')->nullOnDelete(); $t->json('tags')->nullable();
            $t->string('seo_title')->nullable(); $t->text('seo_description')->nullable(); $t->dateTime('publication_at')->nullable(); $t->string('visibility')->default('private');
            $t->string('approval_status')->default('draft'); $t->string('status')->default('draft'); $t->unsignedInteger('version_number')->default(1); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['status','publication_at']);
        });
        if (!Schema::hasTable('media_content_translations')) Schema::create('media_content_translations', function (Blueprint $t) {
            $t->id(); $t->foreignId('content_item_id')->constrained('media_content_items')->cascadeOnDelete(); $t->string('language',20); $t->string('title'); $t->longText('body')->nullable(); $t->text('summary')->nullable(); $t->string('status')->default('draft'); $t->timestamps(); $t->unique(['content_item_id','language']);
        });
        if (!Schema::hasTable('media_stream_destinations')) Schema::create('media_stream_destinations', function (Blueprint $t) {
            $t->id(); $t->foreignId('livestream_id')->constrained('media_livestreams')->cascadeOnDelete(); $t->string('provider'); $t->foreignId('channel_connection_id')->nullable()->constrained('media_provider_connections')->nullOnDelete();
            $t->string('external_broadcast_id')->nullable(); $t->string('public_watch_url')->nullable(); $t->string('status')->default('not_configured'); $t->string('verification_source')->default('operator_record'); $t->timestamp('verified_at')->nullable(); $t->timestamps(); $t->unique(['livestream_id','provider']);
        });
        if (!Schema::hasTable('media_channel_connections')) Schema::create('media_channel_connections', function (Blueprint $t) {
            $t->id(); $t->string('provider'); $t->string('display_name')->nullable(); $t->string('external_account_id')->nullable(); $t->text('encrypted_credentials')->nullable(); $t->json('capabilities')->nullable(); $t->string('status')->default('disconnected'); $t->timestamp('connected_at')->nullable(); $t->timestamp('last_sync_at')->nullable(); $t->foreignId('connected_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->unique(['provider','external_account_id']);
        });
        if (!Schema::hasTable('media_publication_attempts')) Schema::create('media_publication_attempts', function (Blueprint $t) {
            $t->id(); $t->foreignId('publication_job_id')->constrained('media_publication_jobs')->cascadeOnDelete(); $t->unsignedInteger('attempt_number'); $t->string('status'); $t->string('error_category')->nullable(); $t->text('error_message')->nullable(); $t->string('external_id')->nullable(); $t->timestamp('started_at')->nullable(); $t->timestamp('finished_at')->nullable(); $t->timestamps(); $t->unique(['publication_job_id','attempt_number']);
        });
        if (!Schema::hasTable('media_approval_requests')) Schema::create('media_approval_requests', function (Blueprint $t) {
            $t->id(); $t->string('resource_type'); $t->unsignedBigInteger('resource_id'); $t->unsignedInteger('version_number')->nullable(); $t->string('approval_type'); $t->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete(); $t->string('status')->default('pending'); $t->text('comments')->nullable(); $t->timestamp('submitted_at')->nullable(); $t->timestamp('reviewed_at')->nullable(); $t->timestamps(); $t->index(['resource_type','resource_id','status']);
        });
        if (!Schema::hasTable('media_caption_tracks')) Schema::create('media_caption_tracks', function (Blueprint $t) {
            $t->id(); $t->foreignId('media_asset_id')->constrained('media_assets')->cascadeOnDelete(); $t->string('language',20); $t->string('format')->default('vtt'); $t->string('storage_key'); $t->string('validation_status')->default('not_validated'); $t->string('approval_status')->default('draft'); $t->unsignedInteger('version_number')->default(1); $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->unique(['media_asset_id','language','version_number']);
        });
        if (!Schema::hasTable('media_consent_links')) Schema::create('media_consent_links', function (Blueprint $t) {
            $t->id(); $t->foreignId('media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete(); $t->foreignId('project_id')->nullable()->constrained('media_projects')->nullOnDelete(); $t->string('consent_type'); $t->string('subject_reference')->nullable(); $t->string('status')->default('pending'); $t->json('allowed_destinations')->nullable(); $t->date('expires_on')->nullable(); $t->text('evidence_reference')->nullable(); $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('withdrawn_at')->nullable(); $t->timestamps(); $t->index(['status','expires_on']);
        });
        if (!Schema::hasTable('media_processing_jobs')) Schema::create('media_processing_jobs', function (Blueprint $t) {
            $t->id(); $t->foreignId('media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete(); $t->string('job_type'); $t->string('status')->default('queued'); $t->unsignedInteger('attempt_count')->default(0); $t->string('tool_name')->nullable(); $t->text('error_message')->nullable(); $t->timestamp('started_at')->nullable(); $t->timestamp('finished_at')->nullable(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->index(['status','job_type']);
        });
        if (!Schema::hasTable('media_metric_snapshots')) Schema::create('media_metric_snapshots', function (Blueprint $t) {
            $t->id(); $t->string('metric_source'); $t->string('metric_name'); $t->string('resource_type')->nullable(); $t->unsignedBigInteger('resource_id')->nullable(); $t->decimal('metric_value',18,4)->default(0); $t->timestamp('captured_at'); $t->timestamp('synced_at')->nullable(); $t->timestamps(); $t->index(['metric_source','metric_name','captured_at']);
        });
        if (!Schema::hasTable('media_team_profiles')) Schema::create('media_team_profiles', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete(); $t->string('role'); $t->json('skills')->nullable(); $t->json('availability')->nullable(); $t->string('status')->default('active'); $t->text('notes')->nullable(); $t->timestamps();
        });
        if (!Schema::hasTable('media_team_assignments')) Schema::create('media_team_assignments', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained('users')->cascadeOnDelete(); $t->string('assignment_type'); $t->unsignedBigInteger('resource_id'); $t->dateTime('starts_at'); $t->dateTime('ends_at'); $t->string('status')->default('assigned'); $t->text('notes')->nullable(); $t->timestamps(); $t->index(['user_id','starts_at','ends_at']);
        });
        if (!Schema::hasTable('media_audit_events')) Schema::create('media_audit_events', function (Blueprint $t) {
            $t->id(); $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); $t->string('action'); $t->string('resource_type'); $t->unsignedBigInteger('resource_id')->nullable(); $t->json('metadata')->nullable(); $t->ipAddress('ip_address')->nullable(); $t->timestamps(); $t->index(['resource_type','resource_id']);
        });

        $permissions = ['media.dashboard.view','media.projects.manage','media.recordings.manage','media.livestreams.manage','media.assets.upload','media.assets.download','media.assets.manage','media.content.edit','media.content.review','media.content.publish','media.channels.manage','media.rights.manage','media.analytics.view','media.captions.manage','media.team.manage','media.publishing.manage'];
        foreach ($permissions as $slug) DB::table('permissions')->updateOrInsert(['slug' => $slug], ['name' => ucwords(str_replace('.', ' ', $slug)), 'created_at' => now(), 'updated_at' => now()]);
        $roles = DB::table('roles')->whereIn('slug', ['super_admin','church_admin','church_secretary','pastor','worship_coordinator','worship_leader','media_coordinator','media_team','communications_manager'])->pluck('id');
        $permissionIds = DB::table('permissions')->whereIn('slug', $permissions)->pluck('id');
        foreach ($roles as $role) foreach ($permissionIds as $permission) DB::table('permission_role')->updateOrInsert(['role_id' => $role, 'permission_id' => $permission], []);
    }

    public function down(): void
    {
        foreach (['media_audit_events','media_team_assignments','media_team_profiles','media_metric_snapshots','media_processing_jobs','media_consent_links','media_caption_tracks','media_approval_requests','media_publication_attempts','media_channel_connections','media_stream_destinations','media_content_translations','media_content_items','media_collection_items','media_collections','media_asset_versions','media_recording_sessions','media_production_tasks','media_project_assignments','media_projects'] as $table) Schema::dropIfExists($table);
    }
};
